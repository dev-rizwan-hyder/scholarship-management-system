<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\Document;
use App\Models\Scholarship;
use App\Models\StudentProfile;
use App\Models\University;
use App\Models\User;
use App\Services\ScholarshipEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase31MultiUniversityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdminA;
    private User $uniAdminB;
    private User $teacher;
    private User $student;
    private array $a;
    private array $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = $this->makeHierarchy('AUA', 'University A');
        $this->b = $this->makeHierarchy('BUB', 'University B');

        $this->admin = User::create([
            'name' => 'Central Admin', 'email' => 'admin@p31.test',
            'password' => Hash::make('password123'), 'role' => 'admin',
        ]);
        $this->uniAdminA = User::create([
            'name' => 'Admin A', 'email' => 'a@p31.test',
            'password' => Hash::make('password123'), 'role' => 'university_admin',
            'university_id' => $this->a['university']->id,
        ]);
        $this->uniAdminB = User::create([
            'name' => 'Admin B', 'email' => 'b@p31.test',
            'password' => Hash::make('password123'), 'role' => 'university_admin',
            'university_id' => $this->b['university']->id,
        ]);
        $this->teacher = User::create([
            'name' => 'Teacher', 'email' => 'teacher@p31.test',
            'password' => Hash::make('password123'), 'role' => 'teacher',
        ]);
        $this->student = User::create([
            'name' => 'Student', 'email' => 'student@p31.test',
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);
    }

    private function makeHierarchy(string $code, string $name): array
    {
        $university = University::create([
            'name' => $name, 'code' => $code, 'type' => 'public', 'status' => 'active',
        ]);
        $session = AcademicSession::create([
            'university_id' => $university->id, 'name' => 'Fall 2026',
            'academic_year' => '2026-27', 'application_status' => 'open', 'session_status' => 'active',
        ]);

        return compact('university', 'session');
    }

    private int $seq = 0;

    private function makeScholarship(array $overrides = []): Scholarship
    {
        $this->seq++;

        return Scholarship::create(array_merge([
            'name' => 'Scholarship ' . $this->seq,
            'scholarship_code' => 'P31-' . $this->seq,
            'status' => 'published',
            'eligibility_strict' => true,
        ], $overrides));
    }

    private function makeStudentWithProfile(array $hierarchy, string $email, array $profileOverrides = []): array
    {
        $user = User::create([
            'name' => 'Student ' . $email, 'email' => $email,
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);
        $profile = StudentProfile::create(array_merge(['verification_status' => 'approved', 
            'user_id' => $user->id,
            'father_income' => 500000,
            'cgpa' => 3.40,
            'semester' => 3,
            'age' => 20,
            'university_id' => $hierarchy['university']->id,
            'academic_session_id' => $hierarchy['session']->id,
            'academic_year' => '2026-27',
        ], $profileOverrides));

        return [$user, $profile];
    }

    // ------------------------------------------------------------------
    // 1. Onboarding workflow
    // ------------------------------------------------------------------

    public function test_onboarding_progress_and_preset_creation_links(): void
    {
        $this->actingAs($this->admin)->post('/admin/universities', [
            'name' => 'Fresh University', 'code' => 'FRESH', 'status' => 'inactive',
        ])->assertRedirect(route('admin.universities.index'));

        $university = University::where('code', 'FRESH')->firstOrFail();

        $response = $this->actingAs($this->admin)->get('/admin/universities/' . $university->id);
        $response->assertOk()->assertSee('Onboarding Progress')->assertSee('At least one academic session');
        $onboarding = $response->viewData('onboarding');
        $this->assertSame(0, $onboarding['completed']);
        $this->assertSame(2, $onboarding['total']);
        $this->assertContains('At least one academic session', $onboarding['missing']);

        // Preset deep link opens the session create form for the university
        $this->actingAs($this->admin)
            ->get('/admin/sessions/create?university_id=' . $university->id)
            ->assertOk();

        // Completing steps increases progress; activation warns about the rest
        AcademicSession::create(['university_id' => $university->id, 'name' => 'First Session', 'academic_year' => '2026-27']);
        $onboarding = $this->actingAs($this->admin)->get('/admin/universities/' . $university->id)->viewData('onboarding');
        $this->assertSame(1, $onboarding['completed']);

        $activation = $this->actingAs($this->admin)->post('/admin/universities/' . $university->id . '/activate');
        $activation->assertRedirect();
        $activation->assertSessionHas('success', fn($msg) => str_contains($msg, 'onboarding is incomplete'));
        $this->assertSame('active', $university->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 2-4. Administrator lifecycle + privilege restrictions
    // ------------------------------------------------------------------

    public function test_university_admin_reassignment_and_activation_lifecycle(): void
    {
        $this->actingAs($this->admin)->post('/admin/university-admins', [
            'name' => 'Movable Admin', 'email' => 'movable@p31.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'university_id' => $this->a['university']->id,
        ])->assertRedirect(route('admin.university-admins.index'));

        $movable = User::where('email', 'movable@p31.test')->firstOrFail();

        // Reassign to university B (central admin only)
        $this->actingAs($this->admin)->put('/admin/university-admins/' . $movable->id, [
            'name' => 'Movable Admin', 'email' => 'movable@p31.test',
            'university_id' => $this->b['university']->id,
        ])->assertRedirect(route('admin.university-admins.index'));
        $this->assertSame($this->b['university']->id, $movable->fresh()->university_id);

        // Deactivate: login blocked, API token revoked
        $token = $movable->createToken('test')->plainTextToken;
        $this->actingAs($this->admin)->post('/admin/university-admins/' . $movable->id . '/deactivate')
            ->assertRedirect();
        $this->assertFalse($movable->fresh()->isActive());
        $this->assertSame(0, $movable->tokens()->count());
        $this->assertNull(\Laravel\Sanctum\PersonalAccessToken::findToken($token));

        // Fresh guard resolution so the cached web-admin test user cannot mask token rejection
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/academic-sessions')->assertUnauthorized();

        $this->post('/login', ['email' => 'movable@p31.test', 'password' => 'password123'])
            ->assertSessionHasErrors(['email']);

        // Reactivate restores login
        $this->actingAs($this->admin)->post('/admin/university-admins/' . $movable->id . '/activate')
            ->assertRedirect();
        $this->post('/login', ['email' => 'movable@p31.test', 'password' => 'password123'])
            ->assertRedirect(route('university_admin.dashboard'));

        // View administrators by university filter
        $this->actingAs($this->admin)->get('/admin/university-admins?university_id=' . $this->b['university']->id)
            ->assertOk()->assertSee('movable@p31.test');
    }

    public function test_admin_password_reset_workflow(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/university-admins/' . $this->uniAdminA->id . '/reset-password')
            ->assertOk()->assertSee('Reset Password');

        $this->actingAs($this->admin)->post('/admin/university-admins/' . $this->uniAdminA->id . '/reset-password', [
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertRedirect(route('admin.university-admins.index'));

        // Old password rejected, new password works
        $this->post('/login', ['email' => 'a@p31.test', 'password' => 'password123'])
            ->assertSessionHasErrors(['email']);
        $this->post('/login', ['email' => 'a@p31.test', 'password' => 'new-secret-123'])
            ->assertRedirect(route('university_admin.dashboard'));

        // Too-short password rejected
        $this->actingAs($this->admin)->post('/admin/university-admins/' . $this->uniAdminA->id . '/reset-password', [
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['password']);
    }

    public function test_university_admin_privilege_restrictions(): void
    {
        // Cannot create central admins / university admins via web
        $this->actingAs($this->uniAdminA)->post('/admin/university-admins', [
            'name' => 'Escalation', 'email' => 'esc@p31.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'university_id' => $this->a['university']->id,
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'esc@p31.test']);

        // Cannot reset other admins' passwords or deactivate them
        $this->actingAs($this->uniAdminA)
            ->get('/admin/university-admins/' . $this->uniAdminB->id . '/reset-password')
            ->assertForbidden();
        $this->actingAs($this->uniAdminA)
            ->post('/admin/university-admins/' . $this->uniAdminB->id . '/deactivate')
            ->assertForbidden();

        // API equivalents also blocked
        Sanctum::actingAs($this->uniAdminA);
        $this->postJson('/api/university-administrators', [
            'name' => 'Escalation', 'email' => 'esc2@p31.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'university_id' => $this->b['university']->id,
        ])->assertForbidden();
        $this->postJson('/api/university-administrators/' . $this->uniAdminB->id . '/reset-password', [
            'password' => 'hijacked-123', 'password_confirmation' => 'hijacked-123',
        ])->assertForbidden();

        // Cannot change own university via the profile API (forced to own)
        $requester = User::create([
            'name' => 'Profile Student', 'email' => 'profstudent@p31.test',
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);
        $ownProfile = StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $requester->id, 'university_id' => $this->a['university']->id,
            'academic_session_id' => $this->a['session']->id, 'cgpa' => 3.0,
        ]);
        Sanctum::actingAs($this->uniAdminA);
        // Submitting another university is ignored (forced to own); a
        // consistent own-university session keeps the profile valid.
        $this->putJson('/api/student-profiles/' . $ownProfile->id, [
            'university_id' => $this->b['university']->id,
            'academic_session_id' => $this->a['session']->id,
        ])->assertOk();
        $this->assertSame($this->a['university']->id, $ownProfile->fresh()->university_id);
        $this->assertSame($this->a['session']->id, $ownProfile->fresh()->academic_session_id);

        // A cross-university session is still rejected outright.
        $this->putJson('/api/student-profiles/' . $ownProfile->id, [
            'university_id' => $this->b['university']->id,
            'academic_session_id' => $this->b['session']->id,
        ])->assertStatus(422);
        $this->assertSame($this->a['university']->id, $ownProfile->fresh()->university_id);
    }

    // ------------------------------------------------------------------
    // 5-6. Student affiliation management
    // ------------------------------------------------------------------

    public function test_student_affiliation_management_and_preservation(): void
    {
        [, $profileA] = $this->makeStudentWithProfile($this->a, 'studenta@p31.test');
        [$userB, $profileB] = $this->makeStudentWithProfile($this->b, 'studentb@p31.test');

        // Central admin sees both
        $this->actingAs($this->admin)->get('/admin/students')
            ->assertOk()
            ->assertSee('studenta@p31.test')
            ->assertSee('studentb@p31.test');

        // University admin A sees only own students
        $this->actingAs($this->uniAdminA)->get('/university-admin/students')
            ->assertOk()
            ->assertSee('studenta@p31.test')
            ->assertDontSee('studentb@p31.test');

        // University admin A cannot edit B's student (404)
        $this->actingAs($this->uniAdminA)
            ->get('/university-admin/students/' . $profileB->id . '/affiliation/edit')
            ->assertNotFound();
        $this->actingAs($this->uniAdminA)
            ->put('/university-admin/students/' . $profileB->id . '/affiliation', [
                'university_id' => $this->a['university']->id,
            ])->assertNotFound();
        $this->assertSame($this->b['university']->id, $profileB->fresh()->university_id);

        // Central admin corrects affiliation; CGPA/income preserved
        $this->actingAs($this->admin)
            ->put('/admin/students/' . $profileB->id . '/affiliation', [
                'university_id' => $this->b['university']->id,
                'academic_session_id' => $this->b['session']->id,
                'academic_year' => '2026-27',
                'semester' => 5,
            ])->assertRedirect(route('admin.students.index'));

        $fresh = $profileB->fresh();
        $this->assertSame(5, $fresh->semester);
        $this->assertSame('3.40', (string) $fresh->cgpa);
        $this->assertSame(500000, $fresh->father_income);

        // Cross-university mix rejected
        $this->actingAs($this->admin)
            ->put('/admin/students/' . $profileB->id . '/affiliation', [
                'university_id' => $this->a['university']->id,
                'academic_session_id' => $this->b['session']->id,
            ])->assertSessionHasErrors(['university_id']);
        $this->assertSame($this->b['university']->id, $profileB->fresh()->university_id);

        // University admin cannot move own student to another university:
        // submitted university is forced back to A
        [$userA2, $profileA2] = $this->makeStudentWithProfile($this->a, 'studenta2@p31.test');
        $this->actingAs($this->uniAdminA)
            ->put('/university-admin/students/' . $profileA2->id . '/affiliation', [
                'university_id' => $this->b['university']->id,
                'academic_session_id' => $this->a['session']->id,
            ])->assertRedirect(route('university_admin.students.index'));
        $this->assertSame($this->a['university']->id, $profileA2->fresh()->university_id);
    }

    // ------------------------------------------------------------------
    // 7-9. Unassigned scholarship assignment + safeguards
    // ------------------------------------------------------------------

    public function test_unassigned_scholarship_listing_and_assignment(): void
    {
        $unassigned = $this->makeScholarship(['name' => 'Legacy Unassigned Scholarship']);
        $assigned = $this->makeScholarship([
            'name' => 'Already Assigned Scholarship',
            'university_id' => $this->a['university']->id,
        ]);
        $draftUnassigned = $this->makeScholarship(['name' => 'Draft Unassigned Scholarship', 'status' => 'draft']);

        // Central "Assigned Scholarships" listing shows every scholarship
        // with its universities, filterable by assignment.
        $this->actingAs($this->admin)->get('/admin/unassigned-scholarships')
            ->assertOk()
            ->assertSee('Assigned Scholarships')
            ->assertSee('Legacy Unassigned Scholarship')
            ->assertSee('Already Assigned Scholarship')
            ->assertSee($this->a['university']->name);

        $this->actingAs($this->admin)->get('/admin/unassigned-scholarships?assignment=unassigned')
            ->assertOk()
            ->assertSee('Legacy Unassigned Scholarship')
            ->assertSee('Draft Unassigned Scholarship')
            ->assertDontSee('Already Assigned Scholarship');

        $this->actingAs($this->admin)->get('/admin/unassigned-scholarships?assignment=unassigned&status=published')
            ->assertOk()
            ->assertSee('Legacy Unassigned Scholarship')
            ->assertDontSee('Draft Unassigned Scholarship');

        // University admins cannot access the workflow at all
        $this->actingAs($this->uniAdminA)->get('/admin/unassigned-scholarships')->assertForbidden();
        $this->actingAs($this->uniAdminA)
            ->get('/admin/unassigned-scholarships/' . $unassigned->id . '/assign')
            ->assertForbidden();

        // Assign form + successful consistent assignment
        $this->actingAs($this->admin)
            ->get('/admin/unassigned-scholarships/' . $unassigned->id . '/assign')
            ->assertOk()->assertSee('Assign Scholarship to University');

        $this->actingAs($this->admin)
            ->post('/admin/unassigned-scholarships/' . $unassigned->id . '/assign', [
                'university_id' => $this->a['university']->id,
                'academic_session_id' => $this->a['session']->id,
            ])->assertRedirect(route('admin.unassigned-scholarships.assign-form', $unassigned->id));

        $fresh = $unassigned->fresh();
        $this->assertSame($this->a['university']->id, $fresh->university_id);
        $this->assertSame($this->a['session']->id, $fresh->academic_session_id);
    }

    public function test_assigned_scholarship_can_gain_and_lose_universities(): void
    {
        $uniA = $this->a['university'];
        $uniB = $this->b['university'];
        $sch = $this->makeScholarship(['name' => 'Multi Uni Scholarship', 'university_id' => $uniA->id]);
        $sch->update(['academic_session_id' => $this->a['session']->id]);

        // Assign page lists current universities with a remove option
        $this->actingAs($this->admin)->get('/admin/unassigned-scholarships/' . $sch->id . '/assign')
            ->assertOk()
            ->assertSee('Currently assigned universities')
            ->assertSee($uniA->name)
            ->assertSee(route('admin.unassigned-scholarships.unassign', [$sch->id, $uniA->id]), false);

        // Re-assigning the same university is rejected
        $this->actingAs($this->admin)->post('/admin/unassigned-scholarships/' . $sch->id . '/assign', [
            'university_id' => $uniA->id,
        ])->assertSessionHasErrors(['university_id']);

        // Adding a second university keeps the first; the single-university session is cleared
        $this->actingAs($this->admin)->post('/admin/unassigned-scholarships/' . $sch->id . '/assign', [
            'university_id' => $uniB->id, 'available_seats' => 4,
        ])->assertRedirect(route('admin.unassigned-scholarships.assign-form', $sch->id));
        $fresh = $sch->fresh();
        $this->assertEqualsCanonicalizing([$uniA->id, $uniB->id], $fresh->assignedUniversityIds());
        $this->assertSame(4, $fresh->seatsFor($uniB->id));
        $this->assertNull($fresh->academic_session_id);

        // Removing one leaves the other
        $this->actingAs($this->admin)->delete(route('admin.unassigned-scholarships.unassign', [$sch->id, $uniA->id]))
            ->assertRedirect(route('admin.unassigned-scholarships.assign-form', $sch->id));
        $this->assertSame([$uniB->id], $sch->fresh()->assignedUniversityIds());
        $this->assertSame($uniB->id, (int) $sch->fresh()->university_id);

        // Removing a university that is not assigned is a 404; university admins are forbidden
        $this->actingAs($this->admin)->delete(route('admin.unassigned-scholarships.unassign', [$sch->id, $uniA->id]))->assertNotFound();
        $this->actingAs($this->uniAdminA)->delete(route('admin.unassigned-scholarships.unassign', [$sch->id, $uniB->id]))->assertForbidden();

        // Removing the last one makes it unassigned again
        $this->actingAs($this->admin)->delete(route('admin.unassigned-scholarships.unassign', [$sch->id, $uniB->id]))->assertRedirect();
        $this->assertTrue($sch->fresh()->isUnassigned());
        $this->assertNull($sch->fresh()->university_id);
    }

    public function test_scholarship_assignment_safeguards_preserve_history(): void
    {
        $credentialStudent = $this->student;
        $unassigned = $this->makeScholarship(['name' => 'Applied Legacy Scholarship']);
        $application = Application::create([
            'student_id' => $credentialStudent->id,
            'scholarship_id' => $unassigned->id,
            'status' => 'Pending',
        ]);

        // Cross-university affiliation rejected even in assignment workflow
        $this->actingAs($this->admin)
            ->post('/admin/unassigned-scholarships/' . $unassigned->id . '/assign', [
                'university_id' => $this->a['university']->id,
                'academic_session_id' => $this->b['session']->id,
                'confirm_move' => '1',
            ])->assertSessionHasErrors(['academic_session_id']);
        $this->assertNull($unassigned->fresh()->university_id);

        // Without explicit confirmation, assignment is blocked (has applications)
        $this->actingAs($this->admin)
            ->post('/admin/unassigned-scholarships/' . $unassigned->id . '/assign', [
                'university_id' => $this->a['university']->id,
            ])->assertSessionHasErrors(['confirm_move']);
        $this->assertNull($unassigned->fresh()->university_id);

        // With confirmation it succeeds and the application is preserved untouched
        $this->actingAs($this->admin)
            ->post('/admin/unassigned-scholarships/' . $unassigned->id . '/assign', [
                'university_id' => $this->a['university']->id,
                'confirm_move' => '1',
            ])->assertRedirect();

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'student_id' => $credentialStudent->id,
            'scholarship_id' => $unassigned->id,
            'status' => 'Pending',
        ]);
        $this->assertSame($this->a['university']->id, $unassigned->fresh()->university_id);

        // Normal edit form reassignment also requires confirmation now
        $this->actingAs($this->admin)->put('/admin/scholarships/' . $unassigned->id, [
            'name' => 'Applied Legacy Scholarship',
            'university_id' => $this->b['university']->id,
        ])->assertSessionHasErrors(['confirm_move']);
        $this->assertSame($this->a['university']->id, $unassigned->fresh()->university_id);

        $this->actingAs($this->admin)->put('/admin/scholarships/' . $unassigned->id, [
            'name' => 'Applied Legacy Scholarship',
            'university_id' => $this->b['university']->id,
            'confirm_move' => '1',
        ])->assertRedirect(route('admin.scholarships.index'));
        $this->assertSame($this->b['university']->id, $unassigned->fresh()->university_id);
        $this->assertDatabaseHas('applications', ['id' => $application->id]);
    }

    // ------------------------------------------------------------------
    // 10-11. Academic session lifecycle + windows
    // ------------------------------------------------------------------

    public function test_academic_session_lifecycle_and_date_validation(): void
    {
        // Draft session can be created and never accepts applications
        $this->actingAs($this->admin)->post('/admin/sessions', [
            'university_id' => $this->a['university']->id,
            'name' => 'Draft Session',
            'session_status' => 'draft',
            'application_status' => 'open',
            'start_date' => '2027-01-01',
            'end_date' => '2027-05-01',
        ])->assertRedirect(route('admin.sessions.index'));

        $draft = AcademicSession::where('name', 'Draft Session')->firstOrFail();
        $this->assertFalse($draft->acceptsApplications());

        // Archived likewise; closed application status likewise
        $this->assertFalse(AcademicSession::create([
            'university_id' => $this->a['university']->id, 'name' => 'Archived Session',
            'session_status' => 'archived', 'application_status' => 'open',
        ])->acceptsApplications());

        $this->assertFalse(AcademicSession::create([
            'university_id' => $this->a['university']->id, 'name' => 'Closed Apps Session',
            'session_status' => 'active', 'application_status' => 'closed',
        ])->acceptsApplications());

        // Application window validation
        $this->actingAs($this->admin)->post('/admin/sessions', [
            'university_id' => $this->a['university']->id,
            'name' => 'Bad Application Window',
            'application_open_date' => '2026-06-01',
            'application_close_date' => '2026-01-01',
        ])->assertSessionHasErrors(['application_close_date']);

        $this->actingAs($this->admin)->post('/admin/sessions', [
            'university_id' => $this->a['university']->id,
            'name' => 'Bad Session Window',
            'start_date' => '2026-06-01',
            'end_date' => '2026-01-01',
        ])->assertSessionHasErrors(['end_date']);
    }

    public function test_session_window_blocks_public_listing_and_applications(): void
    {
        $service = app(ScholarshipEligibilityService::class);

        $closedSession = AcademicSession::create([
            'university_id' => $this->a['university']->id, 'name' => 'Window Closed Session',
            'session_status' => 'active', 'application_status' => 'open',
            'application_open_date' => now()->subDays(30)->toDateString(),
            'application_close_date' => now()->subDay()->toDateString(),
        ]);
        $scholarship = $this->makeScholarship([
            'name' => 'Session Window Scholarship',
            'university_id' => $this->a['university']->id,
            'academic_session_id' => $closedSession->id,
        ]);

        // Hidden from public listing, availability reports closed
        $this->get('/scholarships')
            ->assertOk()->assertDontSee('Session Window Scholarship');
        $this->assertFalse($service->availability($scholarship->fresh())['open']);

        // Opening the window makes it visible again
        $closedSession->update([
            'application_open_date' => now()->subDay()->toDateString(),
            'application_close_date' => now()->addDays(30)->toDateString(),
        ]);
        $this->assertTrue($closedSession->fresh()->acceptsApplications());
        $this->get('/scholarships')
            ->assertOk()->assertSee('Session Window Scholarship');

        // Historical sessions with scholarships cannot be deleted
        $this->actingAs($this->admin)->delete('/admin/sessions/' . $closedSession->id)
            ->assertSessionHasErrors(['session']);
        $this->assertDatabaseHas('academic_sessions', ['id' => $closedSession->id]);
    }

    // ------------------------------------------------------------------
    // 12. Dependent-select endpoints
    // ------------------------------------------------------------------


    public function test_dependent_select_endpoints_authorization_and_scope(): void
    {
        $sessionsUrl = '/api/universities/' . $this->a['university']->id . '/academic-sessions/options';

        // Unauthenticated -> JSON 401
        $this->getJson($sessionsUrl)->assertUnauthorized();

        // Student and teacher -> 403 (must not retrieve management dropdown data)
        Sanctum::actingAs($this->student);
        $this->getJson($sessionsUrl)->assertForbidden();
        Sanctum::actingAs($this->teacher);
        $this->getJson($sessionsUrl)->assertForbidden();

        // Central admin: any university, minimal fields only
        Sanctum::actingAs($this->admin);
        $this->getJson($sessionsUrl)->assertOk()
            ->assertJsonPath('data.0.name', $this->a['session']->name)
            ->assertJsonPath('data.0.university_id', $this->a['university']->id);
        $this->getJson('/api/universities/' . $this->b['university']->id . '/academic-sessions/options')
            ->assertOk()
            ->assertJsonPath('data.0.name', $this->b['session']->name);

        // University admin A: own university OK, B -> 404
        Sanctum::actingAs($this->uniAdminA);
        $this->getJson($sessionsUrl)->assertOk()->assertJsonPath('data.0.name', 'Fall 2026');
        $this->getJson('/api/universities/' . $this->b['university']->id . '/academic-sessions/options')
            ->assertNotFound();

        // Deactivated university admin loses endpoint access even with a live web session
        $this->uniAdminA->update(['is_active' => false]);
        $this->actingAs($this->uniAdminA->fresh())
            ->getJson($sessionsUrl)
            ->assertForbidden();
    }

    // ------------------------------------------------------------------
    // 8/13/14. API isolation + document downloads
    // ------------------------------------------------------------------

    public function test_document_download_authorization_and_scope(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('documents/b-secret.pdf', 'secret-bytes');

        $scholarshipB = $this->makeScholarship(['university_id' => $this->b['university']->id]);
        $application = Application::create([
            'student_id' => $this->student->id,
            'scholarship_id' => $scholarshipB->id,
            'status' => 'Pending',
        ]);
        $document = Document::create([
            'application_id' => $application->id,
            'doc_type' => 'payslip',
            'file_path' => 'documents/b-secret.pdf',
        ]);
        $url = '/documents/' . $document->id . '/download';

        // Owning student + central admin can download
        $this->actingAs($this->student)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertOk();

        // University admin of B can; university admin of A gets 404 (no existence leak)
        $this->actingAs($this->uniAdminB)->get($url)->assertOk();
        $this->actingAs($this->uniAdminA)->get($url)->assertNotFound();

        // Unrelated student -> 403
        $other = User::create([
            'name' => 'Other', 'email' => 'other@p31.test',
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);
        $this->actingAs($other)->get($url)->assertForbidden();

        // API document index is scoped for university admins
        Sanctum::actingAs($this->uniAdminA);
        $this->getJson('/api/documents')->assertOk()->assertJsonPath('data', []);
        Sanctum::actingAs($this->uniAdminB);
        $response = $this->getJson('/api/documents')->assertOk();
        $this->assertNotEmpty($response->json());
    }

    // ------------------------------------------------------------------
    // 15-18. Dashboard isolation + role restrictions
    // ------------------------------------------------------------------

    public function test_dashboard_reporting_and_isolation(): void
    {
        $this->makeScholarship(['university_id' => $this->a['university']->id]);
        $this->makeScholarship(['university_id' => $this->a['university']->id]);
        $this->makeScholarship(['university_id' => $this->b['university']->id]);
        $this->makeScholarship([]); // unassigned

        [, $profileA] = $this->makeStudentWithProfile($this->a, 'dash-a@p31.test');
        $applicationA = Application::create([
            'student_id' => $this->student->id,
            'scholarship_id' => Scholarship::where('university_id', $this->a['university']->id)->first()->id,
            'status' => 'Pending',
        ]);

        AcademicSession::create([
            'university_id' => $this->a['university']->id, 'name' => 'Stale Open Session',
            'session_status' => 'active', 'application_status' => 'open',
            'application_close_date' => now()->subDay()->toDateString(),
        ]);

        // Central dashboard: real breakdowns across universities
        $response = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
        $stats = $response->viewData('stats');
        $this->assertSame(2, $stats['universities']);
        $this->assertSame(2, $stats['universities_active']);
        $this->assertSame(1, $stats['unassigned_scholarships']);
        $this->assertSame(2, $stats['university_admins']);

        $breakdown = collect($response->viewData('universitiesBreakdown'));
        $rowA = $breakdown->firstWhere('code', 'AUA');
        $rowB = $breakdown->firstWhere('code', 'BUB');
        $this->assertSame(2, $rowA->scholarships_count);
        $this->assertSame(1, $rowA->student_profiles_count);
        $this->assertSame(1, $rowA->applications_count);
        $this->assertSame(1, $rowB->scholarships_count);
        $this->assertSame(0, $rowB->student_profiles_count);

        $this->assertTrue($response->viewData('attentionSessions')->contains('name', 'Stale Open Session'));

        // University admin dashboard: only own-university statistics
        $respA = $this->actingAs($this->uniAdminA)->get('/university-admin/dashboard')->assertOk();
        $statsA = $respA->viewData('stats');
        $this->assertSame(2, $statsA['scholarships']);
        $this->assertSame(1, $statsA['students']);
        $this->assertSame(1, $statsA['applications']);
        $this->assertSame(1, $statsA['sessions_attention']);

        $respB = $this->actingAs($this->uniAdminB)->get('/university-admin/dashboard')->assertOk();
        $statsB = $respB->viewData('stats');
        $this->assertSame(1, $statsB['scholarships']);
        $this->assertSame(0, $statsB['students']);
        $this->assertSame(0, $statsB['sessions_attention']);
    }

    public function test_teacher_and_student_role_restrictions(): void
    {
        // Teachers/students cannot use management APIs
        Sanctum::actingAs($this->teacher);
        $this->postJson('/api/academic-sessions', [
            'university_id' => $this->a['university']->id, 'name' => 'Teacher Session', 'academic_year' => '2026-27',
        ])->assertForbidden();
        $this->assertDatabaseMissing('academic_sessions', ['name' => 'Teacher Session']);

        Sanctum::actingAs($this->student);
        $this->postJson('/api/scholarships', ['name' => 'Student Scholarship'])->assertForbidden();
        $this->getJson('/api/universities')->assertForbidden();

        // Nor management web pages
        $this->actingAs($this->teacher)->get('/admin/students')->assertForbidden();
        $this->actingAs($this->teacher)->get('/university-admin/dashboard')->assertForbidden();
        $this->actingAs($this->student)->get('/admin/unassigned-scholarships')->assertForbidden();
        $this->actingAs($this->student)->get('/university-admin/students')->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Regression smoke for role pages touched by 3.1
    // ------------------------------------------------------------------

    public function test_hardened_pages_render_for_authorized_roles(): void
    {
        [, $profileA] = $this->makeStudentWithProfile($this->a, 'render-a@p31.test');
        $unassigned = $this->makeScholarship(['name' => 'Render Unassigned']);

        $this->actingAs($this->admin)->get('/admin/students/' . $profileA->id . '/affiliation/edit')->assertOk();
        $this->actingAs($this->uniAdminA)->get('/university-admin/students/' . $profileA->id . '/affiliation/edit')->assertOk();
        $this->actingAs($this->admin)->get('/admin/unassigned-scholarships/' . $unassigned->id . '/assign')->assertOk();
        $this->actingAs($this->admin)->get('/admin/universities/create')->assertOk();
        $this->actingAs($this->admin)->get('/admin/sessions/create?university_id=' . $this->a['university']->id)->assertOk();
        $this->actingAs($this->admin)->get('/admin/sessions')->assertOk()->assertSee('Fall 2026');
    }

    public function test_dependent_selects_work_over_web_session(): void
    {
        // Blade forms call this over the web session — must not require a bearer token.
        $this->actingAs($this->admin)
            ->getJson(route('dependent-selects.sessions', $this->a['university']->id))
            ->assertOk()
            ->assertJsonPath('data.0.id', $this->a['session']->id);

        $this->actingAs($this->uniAdminA)
            ->getJson(route('dependent-selects.sessions', $this->a['university']->id))
            ->assertOk()
            ->assertJsonPath('data.0.id', $this->a['session']->id);

        $this->actingAs($this->uniAdminA)
            ->getJson(route('dependent-selects.sessions', $this->b['university']->id))
            ->assertNotFound();

        $this->actingAs($this->student)
            ->getJson(route('dependent-selects.sessions', $this->a['university']->id))
            ->assertForbidden();
    }
}
