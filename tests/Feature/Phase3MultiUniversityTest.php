<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\Scholarship;
use App\Models\StudentProfile;
use App\Models\University;
use App\Models\User;
use App\Services\ScholarshipEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase3MultiUniversityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdminA;
    private User $uniAdminB;
    private User $student;
    private array $a; // hierarchy for university A
    private array $b; // hierarchy for university B

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = $this->makeHierarchy('AUA', 'University A');
        $this->b = $this->makeHierarchy('BUB', 'University B');

        $this->admin = User::create([
            'name' => 'Central Admin', 'email' => 'admin@p3.test',
            'password' => Hash::make('password123'), 'role' => 'admin',
        ]);
        $this->uniAdminA = User::create([
            'name' => 'Admin A', 'email' => 'a@p3.test',
            'password' => Hash::make('password123'), 'role' => 'university_admin',
            'university_id' => $this->a['university']->id,
        ]);
        $this->uniAdminB = User::create([
            'name' => 'Admin B', 'email' => 'b@p3.test',
            'password' => Hash::make('password123'), 'role' => 'university_admin',
            'university_id' => $this->b['university']->id,
        ]);
        $this->student = User::create([
            'name' => 'Student', 'email' => 'student@p3.test',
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

    private function makeScholarship(array $overrides = []): Scholarship
    {
        static $seq = 0;
        $seq++;

        return Scholarship::create(array_merge([
            'name' => 'Scholarship ' . $seq,
            'scholarship_code' => 'P3-' . $seq,
            'status' => 'published',
            'eligibility_strict' => true,
        ], $overrides));
    }

    private function fakeFile(string $name = 'file.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    // ------------------------------------------------------------------
    // Central university management
    // ------------------------------------------------------------------

    public function test_central_admin_creates_updates_and_toggles_university(): void
    {
        $this->actingAs($this->admin)->post('/admin/universities', [
            'name' => 'Central Created University',
            'code' => 'CCU',
            'type' => 'private',
            'city' => 'Islamabad',
            'status' => 'active',
        ])->assertRedirect(route('admin.universities.index'));

        $university = University::where('code', 'CCU')->firstOrFail();

        $this->actingAs($this->admin)->post('/admin/universities/' . $university->id . '/deactivate')
            ->assertRedirect();
        $this->assertSame('inactive', $university->fresh()->status);
        $this->assertFalse($university->fresh()->isActive());

        $this->actingAs($this->admin)->post('/admin/universities/' . $university->id . '/activate')
            ->assertRedirect();
        $this->assertSame('active', $university->fresh()->status);

        $this->actingAs($this->admin)->put('/admin/universities/' . $university->id, [
            'name' => 'Renamed University', 'code' => 'CCU',
        ])->assertRedirect(route('admin.universities.index'));
        $this->assertSame('Renamed University', $university->fresh()->name);

        // Duplicate code rejected
        $this->actingAs($this->admin)->post('/admin/universities', [
            'name' => 'Duplicate Code University', 'code' => 'CCU',
        ])->assertSessionHasErrors(['code']);
    }

    public function test_university_delete_unlinks_scholarships_deletes_its_users_and_unlinks_students(): void
    {
        $uniA = $this->a['university'];
        $uniB = $this->b['university'];
        $onlyA = $this->makeScholarship(['name' => 'Only A', 'university_id' => $uniA->id]);
        $shared = $this->makeScholarship(['name' => 'Shared', 'university_id' => $uniA->id]);
        $shared->syncUniversities([$uniA->id => 5, $uniB->id => 7]);
        \App\Models\StudentProfile::create([
            'user_id' => $this->student->id, 'university_id' => $uniA->id, 'cgpa' => 3.2,
            'verification_status' => 'approved', 'verified_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->delete('/admin/universities/' . $uniA->id)
            ->assertRedirect(route('admin.universities.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('universities', ['id' => $uniA->id]);

        // Scholarships are kept, only unassigned from the deleted university.
        $this->assertDatabaseHas('scholarships', ['id' => $onlyA->id, 'university_id' => null]);
        $this->assertSame([], $onlyA->fresh()->assignedUniversityIds());
        $this->assertSame([$uniB->id], $shared->fresh()->assignedUniversityIds());
        $this->assertSame($uniB->id, (int) $shared->fresh()->university_id);
        $this->assertDatabaseMissing('scholarship_university', ['university_id' => $uniA->id]);

        // The university's own users are deleted; other universities' and the Super Admin are not.
        $this->assertDatabaseMissing('users', ['id' => $this->uniAdminA->id]);
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
        $this->assertDatabaseHas('users', ['id' => $this->uniAdminB->id]);

        // Students keep their account; profile is unlinked and must be resubmitted.
        $this->assertDatabaseHas('users', ['id' => $this->student->id]);
        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $this->student->id, 'university_id' => null, 'verification_status' => null, 'verified_at' => null,
        ]);
    }

    public function test_university_admin_cannot_access_central_university_management(): void
    {
        $this->actingAs($this->uniAdminA)->get('/admin/universities')->assertForbidden();
        $this->actingAs($this->uniAdminA)->get('/admin/university-admins')->assertForbidden();
        $this->actingAs($this->uniAdminA)->post('/admin/universities', [
            'name' => 'Sneaky University', 'code' => 'SNK',
        ])->assertForbidden();
        $this->assertDatabaseMissing('universities', ['code' => 'SNK']);
    }

    // ------------------------------------------------------------------
    // Structure CRUD + hierarchy integrity
    // ------------------------------------------------------------------




    public function test_academic_session_date_validation(): void
    {
        $this->actingAs($this->admin)->post('/admin/sessions', [
            'university_id' => $this->a['university']->id,
            'name' => 'Bad Window Session',
            'start_date' => '2026-12-01',
            'end_date' => '2026-01-01',
        ])->assertSessionHasErrors(['end_date']);
    }


    // ------------------------------------------------------------------
    // University admin isolation
    // ------------------------------------------------------------------

    public function test_university_admin_creation_is_forced_to_own_university(): void
    {
        $this->actingAs($this->uniAdminA)->post('/university-admin/sessions', [
            'university_id' => $this->b['university']->id, // must be ignored
            'name' => 'Forced Session', 'academic_year' => '2026-27',
        ])->assertRedirect(route('university_admin.sessions.index'));

        $this->assertDatabaseHas('academic_sessions', [
            'name' => 'Forced Session', 'university_id' => $this->a['university']->id,
        ]);
    }

    public function test_university_admin_cannot_access_other_university_structure(): void
    {
        $sessionB = $this->b['session'];
        $sessionB->update(['name' => 'Beta Session']);

        // Edit pages 404
        $this->actingAs($this->uniAdminA)->get('/university-admin/sessions/' . $sessionB->id . '/edit')
            ->assertNotFound();

        // Updates 404 and record unchanged
        $this->actingAs($this->uniAdminA)->put('/university-admin/sessions/' . $sessionB->id, [
            'name' => 'Hijacked Session', 'academic_year' => '2026-27',
        ])->assertNotFound();
        $this->assertSame($sessionB->name, $sessionB->fresh()->name);

        // Deletes 404
        $this->actingAs($this->uniAdminA)->delete('/university-admin/sessions/' . $sessionB->id)
            ->assertNotFound();
        $this->assertDatabaseHas('academic_sessions', ['id' => $sessionB->id]);

        // Index only shows own university rows
        $response = $this->actingAs($this->uniAdminA)->get('/university-admin/sessions');
        $response->assertOk()->assertSee($this->a['session']->name)->assertDontSee($sessionB->name);
    }

    public function test_university_admin_scholarship_isolation(): void
    {
        $schA = $this->makeScholarship(['name' => 'Alpha University Scholarship', 'university_id' => $this->a['university']->id]);
        $schB = $this->makeScholarship(['name' => 'Beta University Scholarship', 'university_id' => $this->b['university']->id]);

        // Index scoped to own university
        $this->actingAs($this->uniAdminA)->get('/university-admin/scholarships')
            ->assertOk()->assertSee('Alpha University Scholarship')->assertDontSee('Beta University Scholarship');

        // Show / edit / publish / delete of B's scholarship -> 404
        $this->actingAs($this->uniAdminA)->get('/university-admin/scholarships/' . $schB->id)->assertNotFound();
        $this->actingAs($this->uniAdminA)->get('/university-admin/scholarships/' . $schB->id . '/edit')->assertNotFound();
        $this->actingAs($this->uniAdminA)->put('/university-admin/scholarships/' . $schB->id, [
            'name' => 'Hijacked', 'university_id' => $this->a['university']->id,
        ])->assertNotFound();
        $this->actingAs($this->uniAdminA)->post('/university-admin/scholarships/' . $schB->id . '/publish')->assertNotFound();
        $this->actingAs($this->uniAdminA)->delete('/university-admin/scholarships/' . $schB->id)->assertNotFound();
        $this->assertDatabaseHas('scholarships', ['id' => $schB->id, 'name' => 'Beta University Scholarship']);

        // Create is forced to own university even when B is supplied
        $this->actingAs($this->uniAdminA)->post('/university-admin/scholarships', [
            'name' => 'Forced Scholarship',
            'university_id' => $this->b['university']->id,
            'status' => 'draft',
        ])->assertRedirect(route('university_admin.scholarships.index'));

        $this->assertDatabaseHas('scholarships', [
            'name' => 'Forced Scholarship',
            'university_id' => $this->a['university']->id,
        ]);
    }

    public function test_scholarship_affiliation_must_be_cross_university_consistent(): void
    {
        // Session from B with university A
        $this->actingAs($this->admin)->post('/admin/scholarships', [
            'name' => 'Cross Affiliation Scholarship',
            'university_id' => $this->a['university']->id,
            'academic_session_id' => $this->b['session']->id,
        ])->assertSessionHasErrors(['academic_session_id']);

        $this->assertDatabaseMissing('scholarships', ['name' => 'Cross Affiliation Scholarship']);

        // Session without any university
        $this->actingAs($this->admin)->post('/admin/scholarships', [
            'name' => 'Orphan Session Scholarship',
            'academic_session_id' => $this->a['session']->id,
        ])->assertSessionHasErrors(['university_id']);

        // Fully consistent affiliation succeeds
        $this->actingAs($this->admin)->post('/admin/scholarships', [
            'name' => 'Consistent Scholarship',
            'university_id' => $this->a['university']->id,
            'academic_session_id' => $this->a['session']->id,
            'status' => 'draft',
        ])->assertRedirect(route('admin.scholarships.index'));

        $this->assertDatabaseHas('scholarships', [
            'name' => 'Consistent Scholarship',
            'university_id' => $this->a['university']->id,
            'academic_session_id' => $this->a['session']->id,
        ]);
    }

    public function test_university_admin_applications_are_scoped(): void
    {
        $schA = $this->makeScholarship(['university_id' => $this->a['university']->id]);
        $schB = $this->makeScholarship(['university_id' => $this->b['university']->id]);
        $appA = Application::create(['student_id' => $this->student->id, 'scholarship_id' => $schA->id, 'status' => 'Pending']);
        $appB = Application::create(['student_id' => $this->student->id, 'scholarship_id' => $schB->id, 'status' => 'Pending']);

        // A's admin sees A's application, not B's (both share the student, distinguish by links)
        $response = $this->actingAs($this->uniAdminA)->get('/university-admin/applications');
        $response->assertOk();
        $ids = $response->viewData('applications')->pluck('id')->all();
        $this->assertContains($appA->id, $ids);
        $this->assertNotContains($appB->id, $ids);

        // Show/update of B's application -> 404; A's works
        $this->actingAs($this->uniAdminA)->get('/university-admin/applications/' . $appB->id)->assertNotFound();
        $this->actingAs($this->uniAdminA)->put('/university-admin/applications/' . $appB->id, [
            'status' => 'Approved',
        ])->assertNotFound();
        $this->assertSame('Pending', $appB->fresh()->status);

        $this->actingAs($this->uniAdminA)->put('/university-admin/applications/' . $appA->id, [
            'status' => 'Approved',
        ])->assertRedirect(route('university_admin.applications.index'));
        $this->assertSame('Approved', $appA->fresh()->status);
    }

    // ------------------------------------------------------------------
    // University administrator accounts + login redirect
    // ------------------------------------------------------------------

    public function test_central_admin_manages_university_admins_and_login_redirects(): void
    {
        $this->actingAs($this->admin)->post('/admin/university-admins', [
            'name' => 'New Uni Admin',
            'email' => 'newadmin@p3.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'university_id' => $this->b['university']->id,
        ])->assertRedirect(route('admin.university-admins.index'));

        $created = User::where('email', 'newadmin@p3.test')->firstOrFail();
        $this->assertSame('university_admin', $created->role);
        $this->assertSame($this->b['university']->id, $created->university_id);
        $this->assertTrue($created->isUniversityAdmin());
        $this->assertTrue($created->canManageScholarships());

        // Login sends university admins to their scoped dashboard
        $this->post('/login', ['email' => 'newadmin@p3.test', 'password' => 'password123'])
            ->assertRedirect(route('university_admin.dashboard'));

        $this->actingAs($created)->get('/university-admin/dashboard')
            ->assertOk()->assertSee($this->b['university']->name);
    }

    // ------------------------------------------------------------------
    // Profiles, eligibility, public visibility
    // ------------------------------------------------------------------

    public function test_profile_affiliation_eligibility_and_public_visibility(): void
    {
        Storage::fake('local');
        $service = app(ScholarshipEligibilityService::class);

        $scholarship = $this->makeScholarship([
            'name' => 'Restricted Scholarship',
            'university_id' => $this->a['university']->id,
        ]);
        $unassigned = $this->makeScholarship(['name' => 'System Wide Scholarship']);

        // Student affiliated with B fails A's restricted scholarship
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student->id, 'father_income' => 500000,
            'cgpa' => 3.50, 'semester' => 4, 'age' => 21,
            'university_id' => $this->b['university']->id,
        ]);
        $result = $service->evaluate($this->student->fresh(), $scholarship);
        $this->assertFalse($result['eligible']);
        $this->assertNotEmpty($result['reasons']);

        // ...but passes the system-wide scholarship (no affiliation criteria)
        $this->assertTrue($service->evaluate($this->student->fresh(), $unassigned)['eligible']);

        // Re-affiliate to A: now eligible for the restricted scholarship
        $this->student->studentProfile->update([
            'university_id' => $this->a['university']->id,
        ]);
        $this->assertTrue($service->evaluate($this->student->fresh(), $scholarship)['eligible']);

        // Public listing shows both, filterable by university
        $this->get('/scholarships?university_id=' . $this->a['university']->id)
            ->assertOk()->assertSee('Restricted Scholarship')->assertDontSee('System Wide Scholarship');

        // Deactivating the university hides its scholarships publicly...
        $this->a['university']->update(['status' => 'inactive']);
        $this->get('/scholarships')
            ->assertOk()->assertDontSee('Restricted Scholarship')->assertSee('System Wide Scholarship');
        $this->get('/scholarships/' . $scholarship->id)->assertNotFound();

        // ...and blocks applications through the service
        $this->assertFalse($service->availability($scholarship)['open']);

        // Central admin still sees it in management
        $this->actingAs($this->admin)->get('/admin/scholarships')
            ->assertOk()->assertSee('Restricted Scholarship');
    }

    public function test_apply_persists_affiliation_and_rejects_cross_university_session_mix(): void
    {
        Storage::fake('local');
        $scholarship = $this->makeScholarship([
            'university_id' => $this->a['university']->id,
        ]);

        $payload = [
            'scholarship_id' => $scholarship->id,
            'payslip' => $this->fakeFile('payslip.pdf'),
            'marksheet' => $this->fakeFile('marksheet.pdf'),
            'cgpa' => 3.20, 'semester' => 4, 'age' => 21, 'income' => 600000,
        ];

        // The student belongs to university A (no session yet); the
        // cross-university session mix below must still be rejected.
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student->id, 'university_id' => $this->a['university']->id,
        ]);

        // Cross-university mix (university A + session B) rejected before profile save
        $this->actingAs($this->student)
            ->post('/student/apply', $payload + [
                'university_id' => $this->a['university']->id,
                'academic_session_id' => $this->b['session']->id,
            ])
            ->assertSessionHasErrors(['university_id']);
        $this->assertDatabaseMissing('applications', ['scholarship_id' => $scholarship->id]);

        // Consistent affiliation persists to the profile; because verified
        // academic details changed, the profile returns to Pending first.
        $consistent = $payload + [
            'university_id' => $this->a['university']->id,
            'academic_session_id' => $this->a['session']->id,
            'academic_year' => '2026-27',
        ];
        $this->actingAs($this->student)->post('/student/apply', $consistent)
            ->assertRedirect(route('student.dashboard'));

        $profile = $this->student->fresh()->studentProfile;
        $this->assertSame($this->a['university']->id, $profile->university_id);
        $this->assertSame($this->a['session']->id, $profile->academic_session_id);
        $this->assertSame('pending', $profile->verification_status);
        $this->assertDatabaseMissing('applications', ['scholarship_id' => $scholarship->id]);

        // Once re-verified, the application goes through.
        $profile->update(['verification_status' => 'approved']);
        $this->actingAs($this->student->fresh())->post('/student/apply', array_merge($payload, [
                'payslip' => $this->fakeFile('payslip2.pdf'),
                'marksheet' => $this->fakeFile('marksheet2.pdf'),
            ]) + [
            'university_id' => $this->a['university']->id,
            'academic_session_id' => $this->a['session']->id,
            'academic_year' => '2026-27',
        ])
            ->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseHas('applications', ['scholarship_id' => $scholarship->id, 'student_id' => $this->student->id]);
    }

    public function test_apply_blocked_for_wrong_university_student(): void
    {
        Storage::fake('local');
        $scholarship = $this->makeScholarship([
            'university_id' => $this->a['university']->id,
            'eligibility_strict' => true,
        ]);

        $this->actingAs($this->student)->postJson('/api/applications', [
            'scholarship_id' => $scholarship->id,
            'payslip' => $this->fakeFile('p.pdf'),
            'marksheet' => $this->fakeFile('m.pdf'),
            'cgpa' => 3.50, 'semester' => 4, 'age' => 21, 'income' => 500000,
            'university_id' => $this->b['university']->id,
        ])->assertStatus(403)
            // No verified university profile: the verification gate blocks
            // first, and a submitted university_id cannot bypass it.
            ->assertJsonPath('verification_status', 'not_submitted');

        $this->assertDatabaseMissing('applications', ['scholarship_id' => $scholarship->id]);
    }

    // ------------------------------------------------------------------
    // API scoping
    // ------------------------------------------------------------------

    public function test_api_session_endpoints_are_scoped_for_university_admin(): void
    {
        Sanctum::actingAs($this->uniAdminA);

        // Index returns only own university sessions
        $response = $this->getJson('/api/academic-sessions?per_page=15');
        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($this->a['session']->id, $ids);
        $this->assertNotContains($this->b['session']->id, $ids);

        // Create forced to own university
        $this->postJson('/api/academic-sessions', [
            'university_id' => $this->b['university']->id,
            'name' => 'API Forced Session', 'academic_year' => '2026-27',
        ])->assertCreated()
            ->assertJsonPath('university_id', $this->a['university']->id);

        // Other university's record -> 404
        $this->getJson('/api/academic-sessions/' . $this->b['session']->id)->assertNotFound();
        $this->putJson('/api/academic-sessions/' . $this->b['session']->id, ['name' => 'Hijacked'])
            ->assertNotFound();
    }

    public function test_api_university_endpoints_require_central_admin(): void
    {
        Sanctum::actingAs($this->uniAdminA);
        $this->getJson('/api/universities')->assertForbidden();
        $this->postJson('/api/universities', ['name' => 'Sneaky', 'code' => 'SNK2'])->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->getJson('/api/universities')->assertOk();
        $this->postJson('/api/universities', [
            'name' => 'API University', 'code' => 'APIU', 'status' => 'active',
        ])->assertCreated();
    }

    public function test_api_scholarship_visibility_for_university_admin(): void
    {
        $this->makeScholarship(['name' => 'API Alpha Scholarship', 'university_id' => $this->a['university']->id]);
        $this->makeScholarship(['name' => 'API Beta Scholarship', 'university_id' => $this->b['university']->id]);

        Sanctum::actingAs($this->uniAdminA);
        $response = $this->getJson('/api/scholarships');
        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();
        $this->assertContains('API Alpha Scholarship', $names);
        $this->assertNotContains('API Beta Scholarship', $names);
    }

    // ------------------------------------------------------------------
    // Smoke: main pages render for each role
    // ------------------------------------------------------------------

    public function test_role_pages_render(): void
    {
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->assertSee('Universities');
        $this->actingAs($this->admin)->get('/admin/universities')->assertOk()->assertSee($this->a['university']->name);
        $this->actingAs($this->admin)->get('/admin/universities/' . $this->a['university']->id)->assertOk();
        $this->actingAs($this->admin)->get('/admin/university-admins')->assertOk()->assertSee('Admin A');
        $this->actingAs($this->admin)->get('/admin/sessions')->assertOk();

        $this->actingAs($this->uniAdminA)->get('/university-admin/dashboard')->assertOk()->assertSee($this->a['university']->name);
        $this->actingAs($this->uniAdminA)->get('/university-admin/sessions')->assertOk();
        $this->actingAs($this->uniAdminA)->get('/university-admin/scholarships/create')->assertOk();
        $this->actingAs($this->uniAdminA)->get('/university-admin/applications')->assertOk();

        // Unverified student: apply page redirects to the onboarding dashboard.
        $this->actingAs($this->student)->get('/student/apply')->assertRedirect(route('student.dashboard'));
        StudentProfile::create(['verification_status' => 'approved', 'user_id' => $this->student->id, 'university_id' => $this->a['university']->id]);
        $this->actingAs($this->student->fresh())->get('/student/apply')->assertOk();
    }
}
