<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Document;
use App\Models\Notification;
use App\Models\Panel;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritEntry;
use App\Models\StudentProfile;
use App\Models\TeacherPanel;
use App\Models\TeacherStudent;
use App\Models\TeacherStudentMark;
use App\Models\University;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Phase 5.1: password reset, rejection reasons, CSV reports,
 * document checklist, withdrawal, account activation, closing-soon,
 * teacher dashboard counts, panel dates, error pages, token expiry.
 */
class Phase51CompletionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniA;
    private User $uniB;
    private User $teacher1;
    private User $student1;
    private User $student2;
    private University $univA;
    private University $univB;
    private Scholarship $scholarship;
    private Application $application;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->univA = University::create(['name' => 'Alpha University', 'code' => 'AUA51', 'type' => 'public', 'status' => 'active']);
        $this->univB = University::create(['name' => 'Beta University', 'code' => 'BUB51', 'type' => 'public', 'status' => 'active']);

        $this->admin = $this->makeUser('admin@p51.test', 'admin');
        $this->uniA = $this->makeUser('unia@p51.test', 'university_admin', $this->univA->id);
        $this->uniB = $this->makeUser('unib@p51.test', 'university_admin', $this->univB->id);
        $this->teacher1 = $this->makeUser('t1@p51.test', 'teacher');
        $this->student1 = $this->makeUser('s1@p51.test', 'student');
        $this->student2 = $this->makeUser('s2@p51.test', 'student');

        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student1->id, 'cgpa' => 3.50, 'semester' => 3,
            'age' => 20, 'father_income' => 400000, 'university_id' => $this->univA->id,
        ]);
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student2->id, 'cgpa' => 3.10, 'semester' => 2,
            'age' => 19, 'father_income' => 300000, 'university_id' => $this->univB->id,
        ]);

        TeacherStudent::create(['teacher_id' => $this->teacher1->id, 'student_id' => $this->student1->id]);

        $this->scholarship = $this->makeScholarship(['university_id' => $this->univA->id, 'required_documents' => ['payslip', 'transcript', 'domicile', 'cnic']]);
        $this->application = Application::create([
            'student_id' => $this->student1->id,
            'scholarship_id' => $this->scholarship->id,
            'status' => 'Pending',
        ]);
    }

    private function makeUser(string $email, string $role, ?int $universityId = null): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email,
            'password' => Hash::make('password123'), 'role' => $role,
            'university_id' => $universityId,
        ]);
    }

    private function makeScholarship(array $overrides = []): Scholarship
    {
        $this->seq++;
        return Scholarship::create(array_merge([
            'name' => 'P51 Scholarship ' . $this->seq,
            'scholarship_code' => 'P51-' . $this->seq,
            'status' => 'published',
            'eligibility_strict' => false,
            'available_seats' => 10,
        ], $overrides));
    }

    private function makeDocument(string $type, string $status, ?string $reason = null): Document
    {
        $path = 'documents/' . $type . '-' . uniqid() . '.pdf';
        Storage::disk('local')->put($path, 'bytes');
        return Document::create([
            'application_id' => $this->application->id,
            'doc_type' => $type,
            'file_path' => $path,
            'status' => $status,
            'rejection_reason' => $reason,
        ]);
    }

    /** Generate → decide selected → publish a merit list for $this->application. */
    private function publishMeritWithSelectedDecision(): int
    {
        $this->application->update(['status' => 'Approved']);
        TeacherStudentMark::firstOrCreate(
            ['teacher_id' => $this->teacher1->id, 'student_id' => $this->student1->id],
            ['q1' => 90, 'q2' => 90, 'q3' => 90, 'total' => 270]
        );
        Sanctum::actingAs($this->admin);
        $listId = $this->postJson('/api/scholarships/' . $this->scholarship->id . '/merit-lists/generate')
            ->assertCreated()->json('data.id');
        $entry = ScholarshipMeritEntry::where('merit_list_id', $listId)->first();
        $this->postJson('/api/merit-entries/' . $entry->id . '/decision', ['decision' => 'selected'])->assertCreated();
        $this->postJson("/api/merit-lists/{$listId}/submit-review")->assertOk();
        $this->postJson("/api/merit-lists/{$listId}/approve")->assertOk();
        $this->postJson("/api/merit-lists/{$listId}/publish")->assertOk();
        return $listId;
    }

    // ---------------------------------------------------------------
    // A1 Password reset
    // ---------------------------------------------------------------

    public function test_password_reset_flow_and_enumeration_safety(): void
    {
        NotificationFacade::fake();

        $this->get('/forgot-password')->assertOk()->assertSee('Forgot Password');

        $this->post('/forgot-password', ['email' => 's1@p51.test'])
            ->assertSessionHas('success');

        $capturedToken = null;
        NotificationFacade::assertSentTo($this->student1, ResetPassword::class, function ($notification) use (&$capturedToken) {
            $capturedToken = $notification->token;
            return true;
        });
        $this->assertNotNull($capturedToken);

        // Unknown email: identical generic message, no token row, no notification.
        $this->post('/forgot-password', ['email' => 'nobody@p51.test'])
            ->assertSessionHas('success', \App\Http\Controllers\PasswordResetController::GENERIC_MESSAGE);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nobody@p51.test']);
        NotificationFacade::assertNotSentTo(new User(['email' => 'nobody@p51.test']), ResetPassword::class);

        $this->get('/reset-password/' . $capturedToken . '?email=s1@p51.test')->assertOk()->assertSee('Reset Password');

        $this->post('/reset-password', [
            'token' => $capturedToken,
            'email' => 's1@p51.test',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newsecret123', $this->student1->fresh()->password));
        $this->assertTrue(Auth::attempt(['email' => 's1@p51.test', 'password' => 'newsecret123']));
    }

    public function test_password_reset_rejects_invalid_token(): void
    {
        $this->post('/reset-password', [
            'token' => 'not-a-real-token',
            'email' => 's1@p51.test',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password123', $this->student1->fresh()->password));
    }

    // ---------------------------------------------------------------
    // A2 Rejection reasons
    // ---------------------------------------------------------------

    public function test_rejection_reason_required_and_shown_to_student(): void
    {
        Sanctum::actingAs($this->admin);
        $this->putJson('/api/applications/' . $this->application->id, ['status' => 'Rejected'])
            ->assertStatus(422)->assertJsonValidationErrors('rejection_reason');

        $this->putJson('/api/applications/' . $this->application->id, [
            'status' => 'Rejected', 'rejection_reason' => 'Incomplete income proof',
        ])->assertOk()->assertJsonPath('rejection_reason', 'Incomplete income proof');

        $notification = Notification::where('notifiable_id', $this->student1->id)->first();
        $this->assertStringContainsString('Incomplete income proof', $notification->data['body']);

        $this->actingAs($this->student1)->get('/student/dashboard')
            ->assertOk()->assertSee('Incomplete income proof');

        // Approval needs no reason and clears the old one.
        Sanctum::actingAs($this->admin);
        $this->putJson('/api/applications/' . $this->application->id, ['status' => 'Approved'])
            ->assertOk()->assertJsonPath('rejection_reason', null);
    }

    public function test_rejection_reason_required_on_web(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/applications/' . $this->application->id, ['status' => 'Rejected'])
            ->assertSessionHasErrors('rejection_reason');
        $this->assertSame('Pending', $this->application->fresh()->status);
    }

    // ---------------------------------------------------------------
    // A3 CSV reports
    // ---------------------------------------------------------------

    public function test_csv_applications_authorization_scope_and_formula_guard(): void
    {
        $evil = $this->makeUser('evil@p51.test', 'student');
        $evil->update(['name' => '=2+2']);
        Application::create(['student_id' => $evil->id, 'scholarship_id' => $this->scholarship->id, 'status' => 'Pending']);

        Sanctum::actingAs($this->teacher1);
        $this->get('/api/reports/applications.csv')->assertForbidden();
        Sanctum::actingAs($this->student1);
        $this->get('/api/reports/applications.csv')->assertForbidden();

        Sanctum::actingAs($this->admin);
        $response = $this->get('/api/reports/applications.csv')->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('Application ID', $content);
        $this->assertStringContainsString('Student Name', $content);
        $this->assertStringContainsString("'=2+2", $content);

        Sanctum::actingAs($this->uniB);
        $contentB = $this->get('/api/reports/applications.csv')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('s1@p51.test', $contentB);

        Sanctum::actingAs($this->uniA);
        $contentA = $this->get('/api/reports/applications.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('s1@p51.test', $contentA);

        $this->actingAs($this->admin)->get('/admin/reports')->assertOk()->assertSee('CSV Reports');
        $this->actingAs($this->teacher1)->get('/reports/applications.csv')->assertForbidden();
    }

    public function test_csv_merit_and_selections(): void
    {
        $listId = $this->publishMeritWithSelectedDecision();

        Sanctum::actingAs($this->admin);
        $meritCsv = $this->get("/api/reports/merit-lists/{$listId}/entries.csv")->assertOk()->streamedContent();
        $this->assertStringContainsString('s1@p51.test', $meritCsv);
        $this->assertStringContainsString('selected', $meritCsv);

        $selectionsCsv = $this->get('/api/reports/selections.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('s1@p51.test', $selectionsCsv);
        $this->assertStringContainsString('selected', $selectionsCsv);

        Sanctum::actingAs($this->uniB);
        $this->get("/api/reports/merit-lists/{$listId}/entries.csv")->assertNotFound();
        $this->assertStringNotContainsString('s1@p51.test', $this->get('/api/reports/selections.csv')->assertOk()->streamedContent());

        // Unpublished lists are not exportable.
        Sanctum::actingAs($this->admin);
        $draftId = $this->postJson('/api/scholarships/' . $this->scholarship->id . '/merit-lists/generate')
            ->assertCreated()->json('data.id');
        $this->get("/api/reports/merit-lists/{$draftId}/entries.csv")->assertNotFound();
    }

    // ---------------------------------------------------------------
    // B4 Checklist / B5 withdrawal
    // ---------------------------------------------------------------

    public function test_student_document_checklist_states(): void
    {
        $this->makeDocument('payslip', 'verified');
        $this->makeDocument('transcript', 'pending');
        $this->makeDocument('domicile', 'rejected', 'Blurry scan');

        $this->actingAs($this->student2)
            ->get('/student/applications/' . $this->application->id)->assertForbidden();

        $this->actingAs($this->student1)
            ->get('/student/applications/' . $this->application->id)
            ->assertOk()
            ->assertSee('Verified')
            ->assertSee('Uploaded — pending verification')
            ->assertSee('Rejected')
            ->assertSee('Missing')
            ->assertSee('Blurry scan');
    }

    public function test_application_withdrawal_preserves_history_and_respects_selection(): void
    {
        Sanctum::actingAs($this->student2);
        $this->postJson('/api/applications/' . $this->application->id . '/withdraw')->assertForbidden();

        Sanctum::actingAs($this->student1);
        $this->postJson('/api/applications/' . $this->application->id . '/withdraw')
            ->assertOk()->assertJsonPath('status', 'Withdrawn');
        $this->assertDatabaseHas('applications', ['id' => $this->application->id, 'status' => 'Withdrawn']);

        // Second withdrawal is not allowed; managers cannot review a withdrawn application.
        $this->postJson('/api/applications/' . $this->application->id . '/withdraw')->assertStatus(422);
        Sanctum::actingAs($this->admin);
        $this->putJson('/api/applications/' . $this->application->id, ['status' => 'Approved'])->assertStatus(422);

        // Final-selection block on a fresh application.
        $this->application->update(['status' => 'Pending']);
        $this->publishMeritWithSelectedDecision();
        Sanctum::actingAs($this->student1);
        $this->postJson('/api/applications/' . $this->application->id . '/withdraw')->assertStatus(422);
    }

    public function test_withdrawal_web_flow(): void
    {
        $this->actingAs($this->student1)
            ->post('/student/applications/' . $this->application->id . '/withdraw')
            ->assertRedirect(route('student.dashboard'));
        $this->assertSame('Withdrawn', $this->application->fresh()->status);
    }

    // ---------------------------------------------------------------
    // B6 Activation
    // ---------------------------------------------------------------

    public function test_account_deactivation_revokes_tokens_and_blocks_login(): void
    {
        $teacherToken = $this->teacher1->createToken('p51')->plainTextToken;
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/users/' . $this->teacher1->id . '/deactivate')
            ->assertOk()->assertJsonPath('is_active', false);
        $this->assertSame(0, $this->teacher1->tokens()->count());

        // Drop the actingAs() admin guard so only the (revoked) bearer token remains.
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $teacherToken)
            ->getJson('/api/notifications')->assertStatus(401);

        // Web login is blocked with a clear message.
        \Illuminate\Support\Facades\Auth::setDefaultDriver('web');
        $this->post('/login', ['email' => 't1@p51.test', 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertFalse(Auth::check());

        // Records are preserved; reactivation restores login.
        $this->assertDatabaseHas('users', ['id' => $this->teacher1->id, 'email' => 't1@p51.test']);
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/users/' . $this->teacher1->id . '/activate')
            ->assertOk()->assertJsonPath('is_active', true);
        \Illuminate\Support\Facades\Auth::setDefaultDriver('web');
        $this->post('/login', ['email' => 't1@p51.test', 'password' => 'password123'])
            ->assertRedirect(route('teacher.dashboard'));
    }

    public function test_account_activation_scoping(): void
    {
        // University admin of B cannot manage a student of university A.
        Sanctum::actingAs($this->uniB);
        $this->postJson('/api/users/' . $this->student1->id . '/deactivate')->assertNotFound();

        // University admin of A can manage own student.
        Sanctum::actingAs($this->uniA);
        $this->postJson('/api/users/' . $this->student1->id . '/deactivate')
            ->assertOk()->assertJsonPath('is_active', false);
        $this->postJson('/api/users/' . $this->student1->id . '/activate')->assertOk();

        // Admin accounts are not managed through this endpoint.
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/users/' . $this->admin->id . '/deactivate')->assertForbidden();
    }

    // ---------------------------------------------------------------
    // B7 Closing soon / B8 teacher dashboard
    // ---------------------------------------------------------------

    public function test_closing_soon_on_dashboards(): void
    {
        $this->makeScholarship(['name' => 'Closing Soon One', 'university_id' => $this->univA->id, 'application_closing_date' => now()->addDays(7)->toDateString()]);
        $this->makeScholarship(['name' => 'Closing Later One', 'university_id' => $this->univA->id, 'application_closing_date' => now()->addDays(30)->toDateString()]);
        $this->makeScholarship(['name' => 'Draft Closing Soon', 'university_id' => $this->univA->id, 'status' => 'draft', 'application_closing_date' => now()->addDays(3)->toDateString()]);

        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()->assertSee('Closing Soon One')->assertDontSee('Closing Later One')->assertDontSee('Draft Closing Soon');

        $this->actingAs($this->uniB)->get('/university-admin/dashboard')
            ->assertOk()->assertDontSee('Closing Soon One');

        $this->actingAs($this->uniA)->get('/university-admin/dashboard')
            ->assertOk()->assertSee('Closing Soon One');
    }

    public function test_teacher_dashboard_counts(): void
    {
        TeacherStudentMark::create([
            'teacher_id' => $this->teacher1->id, 'student_id' => $this->student1->id,
            'q1' => 80, 'q2' => null, 'q3' => null, 'total' => 80,
        ]);
        $futurePanel = Panel::create(['panel_name' => 'Future Panel', 'panel_date' => now()->addDays(5)->toDateString(), 'panel_start' => '09:00:00', 'panel_end' => '10:00:00']);
        TeacherPanel::create(['teacher_id' => $this->teacher1->id, 'panel_id' => $futurePanel->id]);
        $pastPanel = Panel::create(['panel_name' => 'Past Panel', 'panel_date' => now()->subDays(5)->toDateString(), 'panel_start' => '09:00:00', 'panel_end' => '10:00:00']);
        TeacherPanel::create(['teacher_id' => $this->teacher1->id, 'panel_id' => $pastPanel->id]);

        $this->actingAs($this->teacher1)->get('/teacher/dashboard')
            ->assertOk()
            ->assertSee('Assigned Students')
            ->assertSee('Assessments Pending')
            ->assertSee('My Upcoming Panels');
    }

    // ---------------------------------------------------------------
    // B9 Panel date / B10 errors / B11 token expiry
    // ---------------------------------------------------------------

    public function test_panel_date_displayed_and_in_assignment_notification(): void
    {
        $panel = Panel::create(['panel_name' => 'Dated Panel', 'panel_date' => '2026-12-20', 'panel_start' => '09:00:00', 'panel_end' => '10:00:00']);
        TeacherPanel::create(['teacher_id' => $this->teacher1->id, 'panel_id' => $panel->id]);

        $this->actingAs($this->teacher1)->get('/teacher/upcoming-interviews')
            ->assertOk()->assertSee('20 Dec 2026');

        // Assign student2 to teacher1 via the admin web flow (notifies the student).
        $this->actingAs($this->admin)->post('/admin/teachers/' . $this->teacher1->id . '/assign-student', [
            'teacher_id' => $this->teacher1->id,
            'student_id' => $this->student2->id,
        ])->assertRedirect();
        $this->assertDatabaseHas('teacher_student', [
            'teacher_id' => $this->teacher1->id, 'student_id' => $this->student2->id,
        ]);
        $notification = \App\Models\Notification::where('notifiable_id', $this->student2->id)
            ->where('dedupe_key', 'like', 'panel_assigned:%')->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('20 Dec 2026', $notification->data['body'] ?? '');
    }

    public function test_custom_error_pages_render(): void
    {
        $this->actingAs($this->admin)->get('/no-such-page')
            ->assertNotFound()->assertSee('Page Not Found');

        $this->actingAs($this->teacher1)->get('/admin/dashboard')
            ->assertForbidden()->assertSee('Access Denied');
    }

    public function test_sanctum_tokens_expire_after_30_days(): void
    {
        // Sanctum measures config expiration in minutes: 30 days = 43200.
        $this->assertSame(43200, config('sanctum.expiration'));

        $issued = $this->student1->createToken('p51-expiry');
        $this->withHeader('Authorization', 'Bearer ' . $issued->plainTextToken)
            ->getJson('/api/notifications')->assertOk();

        // A token older than the 30-day window is rejected by the guard.
        $issued->accessToken->forceFill(['created_at' => now()->subDays(31)])->save();
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $issued->plainTextToken)
            ->getJson('/api/notifications')->assertStatus(401);
    }
}
