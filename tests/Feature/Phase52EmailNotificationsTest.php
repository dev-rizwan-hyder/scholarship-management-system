<?php

namespace Tests\Feature;

use App\Mail\PortalNotificationMail;
use App\Models\Application;
use App\Models\Document;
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
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Phase 5.2: direct synchronous email alongside portal notifications
 * (no queue worker). All assertions use Mail::fake() and therefore
 * verify that the mailable was sent synchronously to the correct
 * recipient with the correct template/content — NOT real SMTP delivery.
 */
class Phase52EmailNotificationsTest extends TestCase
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
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');

        $this->univA = University::create(['name' => 'Alpha University', 'code' => 'AUA52', 'type' => 'public', 'status' => 'active']);
        $this->univB = University::create(['name' => 'Beta University', 'code' => 'BUB52', 'type' => 'public', 'status' => 'active']);

        $this->admin = $this->makeUser('admin@p52.test', 'admin');
        $this->uniA = $this->makeUser('unia@p52.test', 'university_admin', $this->univA->id);
        $this->uniB = $this->makeUser('unib@p52.test', 'university_admin', $this->univB->id);
        $this->teacher1 = $this->makeUser('t1@p52.test', 'teacher');
        $this->teacher2 = $this->makeUser('t2@p52.test', 'teacher');
        $this->student1 = $this->makeUser('s1@p52.test', 'student');
        $this->student2 = $this->makeUser('s2@p52.test', 'student');

        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student1->id, 'cgpa' => 3.50, 'semester' => 3,
            'age' => 20, 'father_income' => 400000, 'university_id' => $this->univA->id,
        ]);
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student2->id, 'cgpa' => 3.10, 'semester' => 2,
            'age' => 19, 'father_income' => 300000, 'university_id' => $this->univB->id,
        ]);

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
            'name' => 'P52 Scholarship ' . $this->seq,
            'scholarship_code' => 'P52-' . $this->seq,
            'status' => 'published',
            'eligibility_strict' => false,
            'available_seats' => 10,
        ], $overrides));
    }

    /** @return PortalNotificationMail[] synchronously sent mails to an email, optionally for one template */
    private function mailsTo(string $email, ?string $template = null): array
    {
        return Mail::sent(
            PortalNotificationMail::class,
            fn ($mail) => $mail->hasTo($email) && ($template === null || $mail->template === $template)
        )->values()->all();
    }

    private function portalCount(User $user, ?string $dedupePrefix = null): int
    {
        return Notification::where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->when($dedupePrefix, fn ($q) => $q->where('dedupe_key', 'like', $dedupePrefix . '%'))
            ->count();
    }

    // ---------------------------------------------------------------
    // Registration + application submission / status
    // ---------------------------------------------------------------

    public function test_registration_sends_portal_notification_and_email(): void
    {
        $this->post('/signup', [
            'name' => 'New Student',
            'email' => 'newbie@p52.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'university_id' => $this->univA->id,
            'cgpa' => 3.2,
            'semester' => 3,
        ])->assertRedirect(route('student.dashboard'));

        $user = User::where('email', 'newbie@p52.test')->firstOrFail();
        $this->assertSame(1, $this->portalCount($user, 'registration:'));

        $mails = $this->mailsTo('newbie@p52.test', 'emails.registration-confirmation');
        $this->assertCount(1, $mails);
        $this->assertStringContainsString('New Student', $mails[0]->render());
        $this->assertStringContainsString('Welcome', $mails[0]->subject ?? $mails[0]->render());
    }

    public function test_application_submission_emails_student_and_scoped_managers(): void
    {
        // student2 belongs to University B, so they apply to a University B
        // scholarship (scholarship-to-university authorization).
        $scholarshipB = $this->makeScholarship(['university_id' => $this->univB->id]);
        Sanctum::actingAs($this->student2);
        $this->postJson('/api/applications', ['scholarship_id' => $scholarshipB->id])->assertCreated();

        $application = Application::where('student_id', $this->student2->id)->latest('id')->firstOrFail();

        // Student confirmation + portal row.
        $this->assertSame(1, $this->portalCount($this->student2, 'application_submitted_student:'));
        $studentMails = $this->mailsTo($this->student2->email, 'emails.application-submitted');
        $this->assertCount(1, $studentMails);
        $this->assertStringContainsString($scholarshipB->name, $studentMails[0]->render());
        $this->assertStringContainsString('#' . $application->id, $studentMails[0]->render());

        // Super Admin + own-university admin emailed; other-university admin not.
        $this->assertCount(1, $this->mailsTo($this->admin->email, 'emails.application-submitted'));
        $this->assertCount(1, $this->mailsTo($this->uniB->email, 'emails.application-submitted'));
        $this->assertCount(0, $this->mailsTo($this->uniA->email));
        $this->assertSame(1, $this->portalCount($this->admin, 'application_submitted:'));
        $this->assertSame(1, $this->portalCount($this->uniB, 'application_submitted:'));
        $this->assertSame(0, $this->portalCount($this->uniA, 'application_submitted:'));
    }

    public function test_application_rejection_email_includes_reason_once(): void
    {
        Sanctum::actingAs($this->admin);
        $this->putJson('/api/applications/' . $this->application->id, [
            'status' => 'Rejected',
            'rejection_reason' => 'Incomplete income proof',
        ])->assertOk();

        $mails = $this->mailsTo($this->student1->email, 'emails.application-status-changed');
        $this->assertCount(1, $mails);
        $this->assertSame('Incomplete income proof', $mails[0]->details['Reason'] ?? null);
        $this->assertStringContainsString('Incomplete income proof', $mails[0]->render());
        $this->assertStringContainsString($this->scholarship->name, $mails[0]->render());

        $notification = Notification::where('notifiable_id', $this->student1->id)
            ->where('dedupe_key', 'like', 'application_status:%')->firstOrFail();
        $this->assertStringContainsString('Incomplete income proof', $notification->data['body']);

        // Repeating the unchanged status sends nothing again.
        $this->putJson('/api/applications/' . $this->application->id, [
            'status' => 'Rejected',
            'rejection_reason' => 'Incomplete income proof',
        ])->assertOk();
        $this->assertCount(1, $this->mailsTo($this->student1->email, 'emails.application-status-changed'));
        $this->assertSame(1, $this->portalCount($this->student1, 'application_status:'));
    }

    public function test_application_approval_email_sent(): void
    {
        Sanctum::actingAs($this->admin);
        $this->putJson('/api/applications/' . $this->application->id, ['status' => 'Approved'])->assertOk();

        $mails = $this->mailsTo($this->student1->email, 'emails.application-status-changed');
        $this->assertCount(1, $mails);
        $this->assertSame('Approved', $mails[0]->details['Status'] ?? null);
        $this->assertStringContainsString('Approved', $mails[0]->render());
    }

    // ---------------------------------------------------------------
    // Documents
    // ---------------------------------------------------------------

    public function test_document_rejection_email_includes_reason_and_unchanged_resend_sends_nothing(): void
    {
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/documents/' . $this->document->id . '/reject', ['reason' => 'Illegible scan'])
            ->assertOk();

        $mails = $this->mailsTo($this->student1->email, 'emails.document-rejected');
        $this->assertCount(1, $mails);
        $this->assertSame('Illegible scan', $mails[0]->details['Reason'] ?? null);
        $this->assertStringContainsString('Illegible scan', $mails[0]->render());
        $this->assertStringContainsString('Payslip', $mails[0]->render());
        // No private storage path ever reaches the email.
        $this->assertStringNotContainsString('documents/payslip.pdf', $mails[0]->render());

        // Same rejection again: no duplicate portal/email.
        $this->postJson('/api/documents/' . $this->document->id . '/reject', ['reason' => 'Illegible scan'])
            ->assertOk();
        $this->assertCount(1, $this->mailsTo($this->student1->email, 'emails.document-rejected'));
        $this->assertSame(1, $this->portalCount($this->student1, 'document_rejected:'));
    }

    public function test_document_verification_email_sent_once(): void
    {
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/documents/' . $this->document->id . '/verify')->assertOk();

        $this->assertCount(1, $this->mailsTo($this->student1->email, 'emails.document-verified'));
        $this->assertSame(1, $this->portalCount($this->student1, 'document_verified:'));

        $this->postJson('/api/documents/' . $this->document->id . '/verify')->assertOk();
        $this->assertCount(1, $this->mailsTo($this->student1->email, 'emails.document-verified'));
        $this->assertSame(1, $this->portalCount($this->student1, 'document_verified:'));
    }

    // ---------------------------------------------------------------
    // Teacher / panel / interview assignment + schedule changes
    // ---------------------------------------------------------------

    public function test_teacher_assignment_emails_correct_teacher_and_student_invitation(): void
    {
        $panel = Panel::create(['panel_name' => 'Dated Panel', 'panel_date' => '2026-12-20', 'panel_start' => '09:00:00', 'panel_end' => '10:00:00']);
        TeacherPanel::create(['teacher_id' => $this->teacher1->id, 'panel_id' => $panel->id]);

        $this->actingAs($this->admin)->post('/admin/teachers/' . $this->teacher1->id . '/assign-student', [
            'teacher_id' => $this->teacher1->id,
            'student_id' => $this->student1->id,
        ])->assertRedirect();

        // Student: invitation with schedule + scholarship details.
        $invites = $this->mailsTo($this->student1->email, 'emails.interview-invitation');
        $this->assertCount(1, $invites);
        $html = $invites[0]->render();
        $this->assertStringContainsString('20 Dec 2026', $html);
        $this->assertStringContainsString('09:00 AM', $html);
        $this->assertStringContainsString($this->scholarship->name, $html);
        $this->assertStringContainsString('Dated Panel', $html);

        // Correct teacher only.
        $this->assertCount(1, $this->mailsTo($this->teacher1->email, 'emails.interview-assignment'));
        $this->assertCount(0, $this->mailsTo($this->teacher2->email));
        $this->assertSame(1, $this->portalCount($this->student1, 'panel_assigned:'));
        $this->assertSame(1, $this->portalCount($this->teacher1, 'teacher_student_assigned:'));

        // Duplicate assignment save sends nothing again.
        $this->actingAs($this->admin)->post('/admin/teachers/' . $this->teacher1->id . '/assign-student', [
            'teacher_id' => $this->teacher1->id,
            'student_id' => $this->student1->id,
        ])->assertRedirect();
        $this->assertCount(1, $this->mailsTo($this->student1->email, 'emails.interview-invitation'));
        $this->assertCount(1, $this->mailsTo($this->teacher1->email, 'emails.interview-assignment'));
    }

    public function test_assignment_without_schedule_is_not_an_invitation(): void
    {
        // teacher2 has no panel at all: assignment, but no invitation.
        $this->actingAs($this->admin)->post('/admin/teachers/' . $this->teacher2->id . '/assign-student', [
            'teacher_id' => $this->teacher2->id,
            'student_id' => $this->student2->id,
        ])->assertRedirect();

        $this->assertCount(0, $this->mailsTo($this->student2->email, 'emails.interview-invitation'));
        $assignments = $this->mailsTo($this->student2->email, 'emails.interview-assignment');
        $this->assertCount(1, $assignments);
        $this->assertStringContainsString('will be confirmed', $assignments[0]->render());
        $this->assertCount(1, $this->mailsTo($this->teacher2->email, 'emails.interview-assignment'));
    }

    public function test_teacher_panel_assignment_and_cancellation_emails(): void
    {
        $panel = Panel::create(['panel_name' => 'Panel X', 'panel_date' => '2026-12-20', 'panel_start' => '09:00:00', 'panel_end' => '10:00:00']);

        Sanctum::actingAs($this->admin);
        $response = $this->postJson('/api/teacher-panels', [
            'teacher_id' => $this->teacher2->id,
            'panel_id' => $panel->id,
        ])->assertCreated();
        $teacherPanelId = $response->json('id');

        $mails = $this->mailsTo($this->teacher2->email, 'emails.interview-assignment');
        $this->assertCount(1, $mails);
        $this->assertStringContainsString('Panel X', $mails[0]->render());
        $this->assertStringContainsString('20 Dec 2026', $mails[0]->render());
        $this->assertCount(0, $this->mailsTo($this->teacher1->email));

        // Duplicate assignment: nothing new.
        $this->postJson('/api/teacher-panels', [
            'teacher_id' => $this->teacher2->id,
            'panel_id' => $panel->id,
        ])->assertCreated();
        $this->assertCount(1, $this->mailsTo($this->teacher2->email, 'emails.interview-assignment'));

        // Cancellation.
        $this->deleteJson('/api/teacher-panels/' . $teacherPanelId)->assertNoContent();
        $mails = $this->mailsTo($this->teacher2->email, 'emails.interview-assignment');
        $this->assertCount(2, $mails);
        $this->assertStringContainsString('cancelled', $mails[1]->title);
    }

    public function test_interview_schedule_change_notifies_teacher_and_assigned_student_once(): void
    {
        $panel = Panel::create(['panel_name' => 'Moving Panel', 'panel_date' => '2026-12-20', 'panel_start' => '09:00:00', 'panel_end' => '10:00:00']);
        TeacherPanel::create(['teacher_id' => $this->teacher1->id, 'panel_id' => $panel->id]);
        TeacherStudent::create(['teacher_id' => $this->teacher1->id, 'student_id' => $this->student1->id]);

        Sanctum::actingAs($this->admin);
        $this->putJson('/api/panels/' . $panel->id, [
            'panel_date' => '2026-12-21',
            'panel_start' => '11:00:00',
            'panel_end' => '12:00:00',
        ])->assertOk();

        $teacherMails = $this->mailsTo($this->teacher1->email, 'emails.interview-schedule-changed');
        $studentMails = $this->mailsTo($this->student1->email, 'emails.interview-schedule-changed');
        $this->assertCount(1, $teacherMails);
        $this->assertCount(1, $studentMails);
        $html = $studentMails[0]->render();
        $this->assertStringContainsString('21 Dec 2026', $html);
        $this->assertStringContainsString('11:00 AM', $html);
        $this->assertStringContainsString('20 Dec 2026', $html); // previous schedule shown
        $this->assertCount(0, $this->mailsTo($this->student2->email));
        $this->assertCount(0, $this->mailsTo($this->teacher2->email));

        // Unchanged re-save and name-only change send nothing.
        $this->putJson('/api/panels/' . $panel->id, [
            'panel_date' => '2026-12-21',
            'panel_start' => '11:00:00',
            'panel_end' => '12:00:00',
        ])->assertOk();
        $this->putJson('/api/panels/' . $panel->id, ['panel_name' => 'Renamed Panel'])->assertOk();
        $this->assertCount(1, $this->mailsTo($this->teacher1->email, 'emails.interview-schedule-changed'));
        $this->assertCount(1, $this->mailsTo($this->student1->email, 'emails.interview-schedule-changed'));
    }

    // ---------------------------------------------------------------
    // Merit / selection
    // ---------------------------------------------------------------

    public function test_merit_review_publication_and_final_outcomes_email_students(): void
    {
        $this->application->update(['status' => 'Approved']);

        $student3 = $this->makeUser('s3@p52.test', 'student');
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $student3->id, 'cgpa' => 2.50, 'semester' => 2,
            'age' => 19, 'father_income' => 300000, 'university_id' => $this->univA->id,
        ]);
        $application2 = Application::create(['student_id' => $this->student2->id, 'scholarship_id' => $this->scholarship->id, 'status' => 'Approved']);
        $application3 = Application::create(['student_id' => $student3->id, 'scholarship_id' => $this->scholarship->id, 'status' => 'Approved']);
        $this->assertNotNull($application2);
        $this->assertNotNull($application3);

        foreach ([$this->student1, $this->student2, $student3] as $student) {
            TeacherStudent::firstOrCreate(['teacher_id' => $this->teacher1->id, 'student_id' => $student->id]);
        }
        TeacherStudentMark::create(['teacher_id' => $this->teacher1->id, 'student_id' => $this->student1->id, 'q1' => 90, 'q2' => 90, 'q3' => 90, 'total' => 270]);
        TeacherStudentMark::create(['teacher_id' => $this->teacher1->id, 'student_id' => $this->student2->id, 'q1' => 80, 'q2' => 80, 'q3' => 80, 'total' => 240]);
        TeacherStudentMark::create(['teacher_id' => $this->teacher1->id, 'student_id' => $student3->id, 'q1' => 60, 'q2' => 60, 'q3' => 60, 'total' => 180]);

        Sanctum::actingAs($this->admin);
        $listId = $this->postJson('/api/scholarships/' . $this->scholarship->id . '/merit-lists/generate')->assertCreated()->json('data.id');

        $entries = \App\Models\ScholarshipMeritEntry::where('merit_list_id', $listId)->orderBy('merit_rank')->get();
        $entryByStudent = $entries->keyBy('student_id');
        $this->postJson('/api/merit-entries/' . $entryByStudent[$this->student1->id]->id . '/decision', ['decision' => 'selected'])->assertCreated();
        $this->postJson('/api/merit-entries/' . $entryByStudent[$this->student2->id]->id . '/decision', ['decision' => 'waiting_list'])->assertCreated();
        $this->postJson('/api/merit-entries/' . $entryByStudent[$student3->id]->id . '/decision', ['decision' => 'not_selected', 'reason' => 'Lower merit score'])->assertCreated();

        // Nothing student-facing before publication.
        $this->assertCount(0, $this->mailsTo($this->student1->email));

        $this->postJson("/api/merit-lists/{$listId}/submit-review")->assertOk();
        // Super Admin (and own-university admin) get the merit-review email; other-university admin does not.
        $this->assertCount(1, $this->mailsTo($this->admin->email, 'emails.merit-review-submitted'));
        $this->assertCount(1, $this->mailsTo($this->uniA->email, 'emails.merit-review-submitted'));
        $this->assertCount(0, $this->mailsTo($this->uniB->email));

        $this->postJson("/api/merit-lists/{$listId}/approve")->assertOk();
        $this->postJson("/api/merit-lists/{$listId}/publish")->assertOk();

        $selected = $this->mailsTo($this->student1->email, 'emails.final-selection');
        $this->assertCount(1, $selected);
        $this->assertStringContainsString($this->scholarship->name, $selected[0]->render());

        $waiting = $this->mailsTo($this->student2->email, 'emails.waiting-list');
        $this->assertCount(1, $waiting);

        $rejected = $this->mailsTo($student3->email, 'emails.final-rejection');
        $this->assertCount(1, $rejected);
        $this->assertStringContainsString('Lower merit score', $rejected[0]->render());

        $this->assertCount(1, $this->mailsTo($this->admin->email, 'emails.merit-list-published'));
        $this->assertCount(0, $this->mailsTo($this->uniB->email));
        foreach ([$this->student1, $this->student2, $student3] as $student) {
            $this->assertSame(1, $this->portalCount($student, 'selection_decision:'));
        }
    }

    // ---------------------------------------------------------------
    // Student queries
    // ---------------------------------------------------------------

    public function test_student_query_emails_super_admin_only_and_response_to_student(): void
    {
        $this->actingAs($this->student1)->post(route('student.queries.store'), [
            'subject' => 'How do I upload documents?',
            'message' => 'I cannot find the upload button.',
        ])->assertRedirect();

        $query = \App\Models\StudentQuery::where('student_id', $this->student1->id)->firstOrFail();

        $adminMails = $this->mailsTo($this->admin->email, 'emails.student-query-response');
        $this->assertCount(1, $adminMails);
        $this->assertStringContainsString('How do I upload documents?', $adminMails[0]->render());
        $this->assertCount(0, $this->mailsTo($this->uniA->email));
        $this->assertCount(0, $this->mailsTo($this->teacher1->email));
        $this->assertCount(0, $this->mailsTo($this->student1->email));

        $this->actingAs($this->admin)->post(route('admin.queries.reply', $query), [
            'message' => 'Use the Documents page after signing in.',
        ])->assertRedirect(route('admin.queries.show', $query));

        $studentMails = $this->mailsTo($this->student1->email, 'emails.student-query-response');
        $this->assertCount(1, $studentMails);
        $this->assertStringContainsString('Use the Documents page', $studentMails[0]->render());
        $this->assertStringContainsString('How do I upload documents?', $studentMails[0]->render());
        $this->assertSame(1, $this->portalCount($this->student1, 'student_query_replied:'));
    }

    // ---------------------------------------------------------------
    // Dedupe, failure isolation, password reset
    // ---------------------------------------------------------------

    public function test_duplicate_event_sends_no_duplicate_portal_or_email(): void
    {
        $service = app(NotificationService::class);
        $metadata = ['email_template' => 'emails.registration-confirmation', 'student_name' => $this->student1->name];

        $first = $service->sendOnce($this->student1, 'emaildup:1', 'Welcome', 'Body', 'registration', null, $metadata);
        $second = $service->sendOnce($this->student1, 'emaildup:1', 'Welcome', 'Body', 'registration', null, $metadata);

        $this->assertNotNull($first);
        $this->assertNull($second);
        $this->assertSame(1, $this->portalCount($this->student1, 'emaildup:'));
        $this->assertCount(1, $this->mailsTo($this->student1->email, 'emails.registration-confirmation'));
    }

    public function test_email_failure_does_not_break_application_submission(): void
    {
        // Simulate a synchronous SMTP failure: swap the Mail facade
        // (otherwise intercepted by Mail::fake()) for a mock whose to()
        // throws, exactly as a transport error surfaces from send().
        // NotificationService must catch, log and audit it while the
        // application submission still succeeds.
        $mailMock = \Mockery::mock();
        $mailMock->shouldReceive('to')->andThrow(new \RuntimeException('SMTP unavailable'));
        Mail::swap($mailMock);

        // Create a scholarship for student2's university
        $scholarshipForStudent2 = $this->makeScholarship(['university_id' => $this->univB->id]);

        Sanctum::actingAs($this->student2);
        $this->postJson('/api/applications', ['scholarship_id' => $scholarshipForStudent2->id])->assertCreated();

        $this->assertDatabaseHas('applications', [
            'student_id' => $this->student2->id,
            'scholarship_id' => $scholarshipForStudent2->id,
        ]);
        // Portal notifications still recorded despite SMTP failure.
        $this->assertSame(1, $this->portalCount($this->student2, 'application_submitted_student:'));
        $this->assertSame(1, $this->portalCount($this->admin, 'application_submitted:'));
        $this->assertDatabaseHas('communication_audits', ['action' => 'notification_email_failed']);
    }

    public function test_password_reset_remains_functional(): void
    {
        NotificationFacade::fake();

        $this->post('/forgot-password', ['email' => 's1@p52.test'])
            ->assertSessionHas('success', \App\Http\Controllers\PasswordResetController::GENERIC_MESSAGE);

        $capturedToken = null;
        NotificationFacade::assertSentTo($this->student1, ResetPassword::class, function ($notification) use (&$capturedToken) {
            $capturedToken = $notification->token;

            return true;
        });
        $this->assertNotNull($capturedToken);

        $this->post('/reset-password', [
            'token' => $capturedToken,
            'email' => 's1@p52.test',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newsecret123', $this->student1->fresh()->password));
        $this->assertTrue(Auth::attempt(['email' => 's1@p52.test', 'password' => 'newsecret123']));
    }

    public function test_templates_render_html_and_plain_text(): void
    {
        $mail = new PortalNotificationMail(
            template: 'emails.interview-invitation',
            title: 'Interview invitation',
            bodyText: 'You are invited.',
            url: 'http://localhost/student/dashboard',
            details: ['Scholarship' => 'Test Scholarship', 'Interview Date' => '20 Dec 2026'],
            recipientName: 'Test Student',
        );

        $html = $mail->render();
        $this->assertStringContainsString('Scholarship Portal', $html);
        $this->assertStringContainsString('Test Student', $html);
        $this->assertStringContainsString('20 Dec 2026', $html);

        $text = view('emails.text', [
            'title' => 'Interview invitation',
            'bodyText' => 'You are invited.',
            'url' => 'http://localhost/student/dashboard',
            'details' => ['Scholarship' => 'Test Scholarship'],
            'recipientName' => 'Test Student',
        ])->render();
        $this->assertStringContainsString('Test Scholarship', $text);
        $this->assertStringContainsString('http://localhost/student/dashboard', $text);
    }

    public function test_mailable_is_sent_synchronously_not_queued(): void
    {
        $mail = new PortalNotificationMail('emails.registration-confirmation', 'T', 'B', null, [], 'Recipient');
        $this->assertNotInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $mail);

        // Direct synchronous send is recorded by Mail::fake() as sent.
        Mail::to($this->student1->email)->send($mail);
        Mail::assertSent(PortalNotificationMail::class, fn ($m) => $m->hasTo($this->student1->email));
        Mail::assertNotQueued(PortalNotificationMail::class);
        $this->assertCount(1, $this->mailsTo($this->student1->email, 'emails.registration-confirmation'));
    }
}
