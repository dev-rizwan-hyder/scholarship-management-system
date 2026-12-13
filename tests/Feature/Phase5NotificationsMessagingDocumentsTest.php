<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CommunicationAudit;
use App\Models\Document;
use App\Models\InterviewMark;
use App\Models\Notification;
use App\Models\Panel;
use App\Models\Scholarship;
use App\Models\StudentProfile;
use App\Models\TeacherPanel;
use App\Models\TeacherStudent;
use App\Models\TeacherStudentMark;
use App\Models\University;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Phase 5: notifications (deduped), participant messaging incl. legacy
 * rows, document verification/history/replacement, teacher
 * least-privilege scoping, API pagination, communication audits.
 */
class Phase5NotificationsMessagingDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniA;
    private User $uniB;
    private User $teacher1;
    private User $teacher2;
    private User $student1;
    private User $student2;
    private University $univA;
    private University $univB;
    private Scholarship $scholarship;
    private Application $application;
    private Document $document;
    private StudentProfile $profile1;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->univA = University::create(['name' => 'Alpha University', 'code' => 'AUA5', 'type' => 'public', 'status' => 'active']);
        $this->univB = University::create(['name' => 'Beta University', 'code' => 'BUB5', 'type' => 'public', 'status' => 'active']);

        $this->admin = $this->makeUser('admin@p5.test', 'admin');
        $this->uniA = $this->makeUser('unia@p5.test', 'university_admin', $this->univA->id);
        $this->uniB = $this->makeUser('unib@p5.test', 'university_admin', $this->univB->id);
        $this->teacher1 = $this->makeUser('t1@p5.test', 'teacher');
        $this->teacher2 = $this->makeUser('t2@p5.test', 'teacher');
        $this->student1 = $this->makeUser('s1@p5.test', 'student');
        $this->student2 = $this->makeUser('s2@p5.test', 'student');

        $this->profile1 = StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student1->id, 'cgpa' => 3.50, 'semester' => 3,
            'age' => 20, 'father_income' => 400000, 'university_id' => $this->univA->id,
        ]);
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student2->id, 'cgpa' => 3.10, 'semester' => 2,
            'age' => 19, 'father_income' => 300000, 'university_id' => $this->univB->id,
        ]);

        TeacherStudent::create(['teacher_id' => $this->teacher1->id, 'student_id' => $this->student1->id]);

        $this->scholarship = $this->makeScholarship(['university_id' => $this->univA->id]);
        $this->application = Application::create([
            'student_id' => $this->student1->id,
            'scholarship_id' => $this->scholarship->id,
            'status' => 'Pending',
        ]);
        Storage::disk('local')->put('documents/payslip.pdf', 'bytes');
        $this->document = Document::create([
            'application_id' => $this->application->id,
            'doc_type' => 'payslip',
            'file_path' => 'documents/payslip.pdf',
            'status' => 'pending',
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
            'name' => 'P5 Scholarship ' . $this->seq,
            'scholarship_code' => 'P5-' . $this->seq,
            'status' => 'published',
            'eligibility_strict' => false,
            'available_seats' => 10,
        ], $overrides));
    }

    private function notificationsFor(User $user): int
    {
        return Notification::where('notifiable_type', User::class)->where('notifiable_id', $user->id)->count();
    }

    // ---------------------------------------------------------------
    // Notifications
    // ---------------------------------------------------------------

    public function test_notification_service_dedupes_and_skips_inactive(): void
    {
        $service = app(NotificationService::class);
        $first = $service->sendOnce($this->student1, 'test:key:1', 'Title', 'Body', 'test');
        $this->assertNotNull($first);
        $second = $service->sendOnce($this->student1, 'test:key:1', 'Title', 'Body', 'test');
        $this->assertNull($second);
        $this->assertSame(1, $this->notificationsFor($this->student1));

        $inactive = $this->makeUser('inactive@p5.test', 'student');
        $inactive->update(['is_active' => false]);
        $this->assertNull($service->sendOnce($inactive, 'test:key:2', 'T', 'B', 'test'));
        $this->assertSame(0, $this->notificationsFor($inactive));

        $this->assertDatabaseHas('communication_audits', ['action' => 'notification_sent', 'recipient_id' => $this->student1->id]);
    }

    public function test_application_submission_notifies_managers_once(): void
    {
        $scholarship = $this->makeScholarship(['university_id' => $this->univB->id]);
        Sanctum::actingAs($this->student2);
        $this->postJson('/api/applications', ['scholarship_id' => $scholarship->id])->assertCreated();

        $this->assertSame(1, Notification::where('dedupe_key', 'like', 'application_submitted:%')->where('notifiable_id', $this->admin->id)->count());
        $this->assertSame(0, Notification::where('dedupe_key', 'like', 'application_submitted:%')->where('notifiable_id', $this->uniA->id)->count());
        $this->assertSame(1, Notification::where('dedupe_key', 'like', 'application_submitted:%')->where('notifiable_id', $this->uniB->id)->count());
    }

    public function test_application_status_change_notifies_student_once(): void
    {
        Sanctum::actingAs($this->admin);
        $this->putJson('/api/applications/' . $this->application->id, ['status' => 'Approved'])->assertOk();
        $this->assertSame(1, $this->notificationsFor($this->student1));

        // Repeating the same status is not a new event.
        $this->putJson('/api/applications/' . $this->application->id, ['status' => 'Approved'])->assertOk();
        $this->assertSame(1, $this->notificationsFor($this->student1));
    }

    public function test_notifications_api_is_scoped_and_markable(): void
    {
        app(NotificationService::class)->sendOnce($this->student1, 'api:key:1', 'Hello', 'Body', 'test');
        $notification = Notification::where('notifiable_id', $this->student1->id)->first();

        Sanctum::actingAs($this->student2);
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('data', []);
        $this->postJson('/api/notifications/' . $notification->id . '/read')->assertNotFound();

        Sanctum::actingAs($this->student1);
        $this->getJson('/api/notifications/unread-count')->assertOk()->assertJsonPath('unread', 1);
        $this->postJson('/api/notifications/' . $notification->id . '/read')->assertOk();
        $this->getJson('/api/notifications/unread-count')->assertOk()->assertJsonPath('unread', 0);
    }

    // ---------------------------------------------------------------
    // Messaging
    // ---------------------------------------------------------------





    // ---------------------------------------------------------------
    // Documents
    // ---------------------------------------------------------------

    public function test_document_verify_and_reject_workflow(): void
    {
        Sanctum::actingAs($this->uniB);
        $this->postJson('/api/documents/' . $this->document->id . '/verify')->assertNotFound();

        Sanctum::actingAs($this->teacher1);
        $this->postJson('/api/documents/' . $this->document->id . '/verify')->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->postJson('/api/documents/' . $this->document->id . '/reject', [])->assertStatus(422);
        $this->postJson('/api/documents/' . $this->document->id . '/reject', ['reason' => 'Illegible scan'])
            ->assertOk()->assertJsonPath('status', 'rejected');
        $this->assertDatabaseHas('document_histories', ['document_id' => $this->document->id, 'action' => 'rejected', 'reason' => 'Illegible scan']);
        $this->assertSame(1, Notification::where('notifiable_id', $this->student1->id)->where('dedupe_key', 'like', 'document_rejected:%')->count());

        $this->postJson('/api/documents/' . $this->document->id . '/verify')
            ->assertOk()->assertJsonPath('status', 'verified')->assertJsonPath('reviewed_by', $this->admin->id);
        $this->getJson('/api/documents/' . $this->document->id . '/history')
            ->assertOk()->assertJsonPath('data.0.action', 'verified');
    }

    public function test_document_replace_preserves_old_file_and_history(): void
    {
        Sanctum::actingAs($this->student1);
        $this->post('/api/documents/' . $this->document->id . '/replace', [
            'file' => UploadedFile::fake()->create('new.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('status', 'pending');

        $this->document->refresh();
        Storage::disk('local')->assertExists('documents/payslip.pdf');
        Storage::disk('local')->assertExists($this->document->file_path);
        $this->assertNotSame('documents/payslip.pdf', $this->document->file_path);
        $this->assertDatabaseHas('document_histories', [
            'document_id' => $this->document->id, 'action' => 'replaced',
            'old_file_path' => 'documents/payslip.pdf', 'new_file_path' => $this->document->file_path,
        ]);
    }

    public function test_new_application_documents_start_pending_not_verified(): void
    {
        $scholarship = $this->makeScholarship(['university_id' => $this->univB->id, 'required_documents' => ['payslip']]);
        Sanctum::actingAs($this->student2);
        $this->post('/api/applications', [
            'scholarship_id' => $scholarship->id,
            'payslip' => UploadedFile::fake()->create('p.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $document = Document::whereHas('application', fn ($q) => $q->where('scholarship_id', $scholarship->id))->first();
        $this->assertNotNull($document);
        $this->assertSame('pending', $document->status);
    }

    // ---------------------------------------------------------------
    // Teacher least-privilege
    // ---------------------------------------------------------------

    public function test_teacher_scoping_for_profiles_applications_documents(): void
    {
        Sanctum::actingAs($this->teacher2);
        $this->getJson('/api/student-profiles/' . $this->profile1->id)->assertForbidden();
        $this->getJson('/api/applications/' . $this->application->id)->assertForbidden();
        $this->getJson('/api/documents/' . $this->document->id)->assertForbidden();
        $this->get('/api/documents/' . $this->document->id . '/download')->assertForbidden();
        $this->assertStringNotContainsString('payslip', json_encode($this->getJson('/api/documents')->json('data')));
        $this->assertStringNotContainsString('s1@p5.test', json_encode($this->getJson('/api/student-profiles')->json('data')));

        Sanctum::actingAs($this->teacher1);
        $this->getJson('/api/student-profiles/' . $this->profile1->id)->assertOk();
        $this->getJson('/api/applications/' . $this->application->id)->assertOk();
        $this->get('/api/documents/' . $this->document->id . '/download')->assertOk();
    }

    public function test_teacher_panel_and_interview_mark_scoping(): void
    {
        $panel = Panel::create(['panel_name' => 'P5 Panel', 'panel_start' => '09:00:00', 'panel_end' => '10:00:00']);
        $teacherPanel = TeacherPanel::create(['teacher_id' => $this->teacher1->id, 'panel_id' => $panel->id]);
        $mark = InterviewMark::create(['student_id' => $this->student1->id, 'panel_id' => $panel->id, 'marks' => 77]);

        Sanctum::actingAs($this->teacher2);
        $this->getJson('/api/teacher-panels/' . $teacherPanel->id)->assertForbidden();
        $this->getJson('/api/interview-marks/' . $mark->id)->assertForbidden();
        $response = $this->getJson('/api/teacher-panels')->assertOk();
        $this->assertSame([], collect($response->json('data'))->pluck('id')->all());

        Sanctum::actingAs($this->teacher1);
        $this->getJson('/api/teacher-panels/' . $teacherPanel->id)->assertOk();
        $this->getJson('/api/interview-marks/' . $mark->id)->assertOk();

        Sanctum::actingAs($this->student1);
        $this->getJson('/api/teacher-panels')->assertForbidden();
    }

    public function test_interview_completion_notifies_once(): void
    {
        Sanctum::actingAs($this->teacher1);
        $this->postJson('/api/teacher-student-marks', [
            'student_id' => $this->student1->id, 'q1' => 80,
        ])->assertCreated();
        $this->assertSame(0, Notification::where('notifiable_id', $this->student1->id)->where('dedupe_key', 'like', 'interview_assessed:%')->count());

        $row = TeacherStudentMark::where('teacher_id', $this->teacher1->id)->where('student_id', $this->student1->id)->first();
        $this->putJson('/api/teacher-student-marks/' . $row->id, ['q2' => 90, 'q3' => 100])->assertOk();
        $this->assertSame(1, Notification::where('notifiable_id', $this->student1->id)->where('dedupe_key', 'like', 'interview_assessed:%')->count());

        // Further edits while complete do not re-notify.
        $this->putJson('/api/teacher-student-marks/' . $row->id, ['q1' => 85])->assertOk();
        $this->assertSame(1, Notification::where('notifiable_id', $this->student1->id)->where('dedupe_key', 'like', 'interview_assessed:%')->count());
    }

    // ---------------------------------------------------------------
    // Merit publication notifications
    // ---------------------------------------------------------------

    public function test_merit_selection_notified_on_publish_not_before(): void
    {
        $this->application->update(['status' => 'Approved']);
        TeacherStudentMark::create([
            'teacher_id' => $this->teacher1->id, 'student_id' => $this->student1->id,
            'q1' => 90, 'q2' => 90, 'q3' => 90, 'total' => 270,
        ]);

        Sanctum::actingAs($this->admin);
        $response = $this->postJson('/api/scholarships/' . $this->scholarship->id . '/merit-lists/generate')->assertCreated();
        $listId = $response->json('data.id');

        $entry = \App\Models\ScholarshipMeritEntry::where('merit_list_id', $listId)->first();
        $this->postJson('/api/merit-entries/' . $entry->id . '/decision', ['decision' => 'selected'])->assertCreated();

        // Internal decision recorded, but student is not notified pre-publish.
        $this->assertSame(0, Notification::where('notifiable_id', $this->student1->id)->where('dedupe_key', 'like', 'selection_decision:%')->count());

        $this->postJson("/api/merit-lists/{$listId}/submit-review")->assertOk();
        $this->postJson("/api/merit-lists/{$listId}/approve")->assertOk();
        $this->postJson("/api/merit-lists/{$listId}/publish")->assertOk();

        $this->assertSame(1, Notification::where('notifiable_id', $this->student1->id)->where('dedupe_key', 'like', 'selection_decision:%')->count());
        $this->assertSame(1, Notification::where('notifiable_id', $this->admin->id)->where('dedupe_key', 'merit_generated:' . $listId)->count());
    }

    // ---------------------------------------------------------------
    // Pagination & audits
    // ---------------------------------------------------------------

    public function test_api_pagination_defaults_limits_and_validation(): void
    {
        foreach (range(1, 3) as $i) {
            $other = $this->makeUser("extra{$i}@p5.test", 'student');
            Application::create(['student_id' => $other->id, 'scholarship_id' => $this->scholarship->id, 'status' => 'Pending']);
        }

        Sanctum::actingAs($this->admin);
        $response = $this->getJson('/api/applications?per_page=2')->assertOk()
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('total', 4)
            ->assertJsonCount(2, 'data');
        $this->getJson('/api/applications?per_page=2&page=2')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/applications')->assertOk()->assertJsonPath('per_page', 15);
        $this->getJson('/api/applications?per_page=101')->assertStatus(422)->assertJsonValidationErrors('per_page');
        $this->getJson('/api/applications?per_page=0')->assertStatus(422);
        $this->getJson('/api/documents?per_page=abc')->assertStatus(422);
    }

    public function test_communication_audits_admin_only(): void
    {
        app(NotificationService::class)->sendOnce($this->student1, 'audit:key:1', 'T', 'B', 'test');

        Sanctum::actingAs($this->uniA);
        $this->getJson('/api/communication-audits')->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->getJson('/api/communication-audits?action=notification_sent')->assertOk()
            ->assertJsonPath('data.0.action', 'notification_sent');
        $this->actingAs($this->admin)->get('/admin/communication-audits')->assertOk()->assertSee('Communication Audits');
        $this->assertGreaterThan(0, CommunicationAudit::where('action', 'notification_sent')->count());
    }

    public function test_phase5_web_pages_render(): void
    {
        $this->actingAs($this->student1)->get('/notifications')->assertOk()->assertSee('Notifications');
        $this->actingAs($this->student1)->get('/student/queries')->assertOk()->assertSee('My Queries');
        $this->actingAs($this->student1)->get('/documents')->assertOk()->assertSee('Pending');
        $this->actingAs($this->teacher1)->get('/admin/queries')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/queries')->assertOk();
        $this->actingAs($this->admin)->get('/admin/applications/' . $this->application->id)->assertOk()->assertSee('Payslip');
        $this->actingAs($this->uniB)->get('/documents')->assertOk()->assertDontSee('s1@p5.test');
    }
}
