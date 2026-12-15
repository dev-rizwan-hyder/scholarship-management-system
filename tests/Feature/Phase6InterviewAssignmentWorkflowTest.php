<?php

namespace Tests\Feature;

use App\Mail\PortalNotificationMail;
use App\Models\Application;
use App\Models\ApprovedStudent;
use App\Models\InterviewMark;
use App\Models\Panel;
use App\Models\Scholarship;
use App\Models\StudentProfile;
use App\Models\TeacherPanel;
use App\Models\TeacherStudent;
use App\Models\TeacherStudentMark;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Interview assignment workflow repair (/admin/assign-teacher):
 * approved students -> existing panel -> panelist of that panel,
 * panel-level schedule, transactional assignment, sync email +
 * portal notifications, teacher/student dashboard visibility.
 */
class Phase6InterviewAssignmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdmin;
    private User $teacher1;
    private User $teacher2;
    private User $approvedStudent;
    private User $pendingStudent;
    private User $rejectedStudent;
    private User $withdrawnStudent;
    private Scholarship $scholarship;
    private Application $approvedApplication;
    private Panel $panel;
    private Panel $panel2;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $univ = University::create(['name' => 'Workflow University', 'code' => 'WFU6', 'type' => 'public', 'status' => 'active']);
        $this->admin = $this->makeUser('admin@p6.test', 'admin');
        $this->uniAdmin = $this->makeUser('uni@p6.test', 'university_admin', $univ->id);
        $this->teacher1 = $this->makeUser('t1@p6.test', 'teacher');
        $this->teacher2 = $this->makeUser('t2@p6.test', 'teacher');

        $this->approvedStudent = $this->makeUser('approved@p6.test', 'student');
        $this->pendingStudent = $this->makeUser('pending@p6.test', 'student');
        $this->rejectedStudent = $this->makeUser('rejected@p6.test', 'student');
        $this->withdrawnStudent = $this->makeUser('withdrawn@p6.test', 'student');

        foreach ([$this->approvedStudent, $this->pendingStudent] as $student) {
            StudentProfile::create(['verification_status' => 'approved', 
                'user_id' => $student->id, 'cgpa' => 3.40, 'semester' => 3,
                'age' => 20, 'father_income' => 350000, 'university_id' => $univ->id,
            ]);
        }

        $this->scholarship = Scholarship::create([
            'name' => 'Workflow Scholarship', 'scholarship_code' => 'WF6',
            'status' => 'published', 'eligibility_strict' => false,
            'available_seats' => 10, 'university_id' => $univ->id,
        ]);

        $this->approvedApplication = Application::create([
            'student_id' => $this->approvedStudent->id,
            'scholarship_id' => $this->scholarship->id,
            'status' => 'Approved',
        ]);
        ApprovedStudent::create([
            'application_id' => $this->approvedApplication->id,
            'student_id' => $this->approvedStudent->id,
            'scholarship_id' => $this->scholarship->id,
        ]);
        Application::create(['student_id' => $this->pendingStudent->id, 'scholarship_id' => $this->scholarship->id, 'status' => 'Pending']);
        Application::create(['student_id' => $this->rejectedStudent->id, 'scholarship_id' => $this->scholarship->id, 'status' => 'Rejected', 'rejection_reason' => 'Not eligible']);
        Application::create(['student_id' => $this->withdrawnStudent->id, 'scholarship_id' => $this->scholarship->id, 'status' => 'Withdrawn']);

        $this->panel = Panel::create([
            'panel_name' => 'Unique Alpha Panel', 'panel_date' => '2026-12-20',
            'panel_start' => '09:00:00', 'panel_end' => '10:00:00',
        ]);
        $this->panel2 = Panel::create([
            'panel_name' => 'Unique Beta Panel', 'panel_date' => '2026-12-22',
            'panel_start' => '13:00:00', 'panel_end' => '14:00:00',
        ]);
        TeacherPanel::create(['teacher_id' => $this->teacher1->id, 'panel_id' => $this->panel->id]);
        TeacherPanel::create(['teacher_id' => $this->teacher2->id, 'panel_id' => $this->panel2->id]);
    }

    private function makeUser(string $email, string $role, ?int $universityId = null): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email,
            'password' => Hash::make('password123'), 'role' => $role,
            'university_id' => $universityId,
        ]);
    }

    private function assignViaPage(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin)->post(route('admin.interview-assignments.store'), array_merge([
            'application_id' => $this->approvedApplication->id,
            'panel_id' => $this->panel->id,
            'teacher_id' => $this->teacher1->id,
            'panel_date' => '2026-12-20',
            'panel_start' => '09:00',
            'panel_end' => '10:00',
        ], $overrides));
    }

    /** @return PortalNotificationMail[] */
    private function mailsTo(string $email, ?string $template = null): array
    {
        return Mail::sent(
            PortalNotificationMail::class,
            fn ($mail) => $mail->hasTo($email) && ($template === null || $mail->template === $template)
        )->values()->all();
    }

    // ---------------------------------------------------------------
    // 1-4: awaiting list contents
    // ---------------------------------------------------------------

    public function test_approved_students_appear_in_awaiting_assignment_list(): void
    {
        // Approval through the real application workflow creates the
        // approved_students record and makes the student appear.
        $httpStudent = $this->makeUser('httpapproved@p6.test', 'student');
        $httpApplication = Application::create([
            'student_id' => $httpStudent->id,
            'scholarship_id' => $this->scholarship->id,
            'status' => 'Pending',
        ]);
        Sanctum::actingAs($this->admin);
        $this->putJson('/api/applications/' . $httpApplication->id, ['status' => 'Approved'])->assertOk();
        $this->assertDatabaseHas('approved_students', ['application_id' => $httpApplication->id]);

        $this->actingAs($this->admin)->get(route('admin.teacher-panels.create'))
            ->assertOk()
            ->assertSee('Interview Assignments')
            ->assertSee('Approved Students Awaiting Interview Assignment')
            ->assertSee('approved@p6.test')
            ->assertSee('httpapproved@p6.test')
            ->assertSee('Workflow Scholarship')
            ->assertSee('Awaiting Assignment')
            ->assertSee('Select / Assign for Interview');
    }

    public function test_pending_applications_do_not_appear(): void
    {
        $this->actingAs($this->admin)->get(route('admin.teacher-panels.create'))
            ->assertOk()->assertDontSee('pending@p6.test');
    }

    public function test_rejected_applications_do_not_appear(): void
    {
        $this->actingAs($this->admin)->get(route('admin.teacher-panels.create'))
            ->assertOk()->assertDontSee('rejected@p6.test');
    }

    public function test_withdrawn_applications_do_not_appear(): void
    {
        $this->actingAs($this->admin)->get(route('admin.teacher-panels.create'))
            ->assertOk()->assertDontSee('withdrawn@p6.test');
    }

    // ---------------------------------------------------------------
    // 5-9: assignment creation validation
    // ---------------------------------------------------------------

    public function test_super_admin_can_assign_approved_student_to_panel(): void
    {
        $this->assignViaPage()->assertRedirect(route('admin.teacher-panels.create'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_student', [
            'teacher_id' => $this->teacher1->id,
            'student_id' => $this->approvedStudent->id,
            'panel_id' => $this->panel->id,
        ]);

        // Move off the awaiting list onto the assigned list.
        $this->actingAs($this->admin)->get(route('admin.teacher-panels.create'))
            ->assertOk()
            ->assertSee('Assigned Students')
            ->assertSee('Unique Alpha Panel')
            ->assertSee('Scheduled')
            ->assertDontSee('Select / Assign for Interview');

        // Synchronous invitation email (with schedule) + teacher email.
        $invites = $this->mailsTo($this->approvedStudent->email, 'emails.interview-invitation');
        $this->assertCount(1, $invites);
        $this->assertStringContainsString('20 Dec 2026', $invites[0]->render());
        $this->assertStringContainsString('Workflow Scholarship', $invites[0]->render());
        $this->assertCount(1, $this->mailsTo($this->teacher1->email, 'emails.interview-assignment'));
    }

    public function test_teacher_must_belong_to_selected_panel(): void
    {
        // teacher2 belongs only to panel2, not to panel1.
        $this->assignViaPage(['teacher_id' => $this->teacher2->id])
            ->assertSessionHasErrors('teacher_id');

        $this->assertDatabaseMissing('teacher_student', ['student_id' => $this->approvedStudent->id]);
    }

    public function test_invalid_panel_and_teacher_combinations_are_rejected(): void
    {
        $this->assignViaPage(['panel_id' => 999999])
            ->assertSessionHasErrors('panel_id');

        $this->assignViaPage(['teacher_id' => $this->approvedStudent->id])
            ->assertSessionHasErrors('teacher_id');

        $this->assertDatabaseMissing('teacher_student', ['student_id' => $this->approvedStudent->id]);
    }

    public function test_duplicate_assignments_are_prevented(): void
    {
        $this->assignViaPage()->assertSessionHas('success');
        $this->assertCount(1, $this->mailsTo($this->approvedStudent->email, 'emails.interview-invitation'));

        $this->assignViaPage()->assertSessionHasErrors('application_id');

        $this->assertSame(1, TeacherStudent::where('student_id', $this->approvedStudent->id)->count());
        $this->assertCount(1, $this->mailsTo($this->approvedStudent->email, 'emails.interview-invitation'));
    }

    public function test_interview_date_time_validation_works(): void
    {
        $this->assignViaPage(['panel_start' => '10:00', 'panel_end' => '09:00'])
            ->assertSessionHasErrors('panel_end');

        $this->assignViaPage(['panel_date' => 'not-a-date'])
            ->assertSessionHasErrors('panel_date');

        $this->assertDatabaseMissing('teacher_student', ['student_id' => $this->approvedStudent->id]);
    }

    // ---------------------------------------------------------------
    // 10-13: dashboard visibility and scoping
    // ---------------------------------------------------------------

    public function test_panel_location_and_university_are_saved_and_shown_everywhere(): void
    {
        $univ = University::where('code', 'WFU6')->firstOrFail();

        // Super Admin sets both fields on the panel form
        $this->actingAs($this->admin)->get(route('admin.panels.edit', $this->panel->id))
            ->assertOk()->assertSee('Interview Location')->assertSee('name="university_id"', false);
        $this->actingAs($this->admin)->put(route('admin.panels.update', $this->panel->id), [
            'panel_name' => 'Unique Alpha Panel', 'panel_date' => '2026-12-20',
            'panel_start' => '09:00', 'panel_end' => '10:00',
            'interview_location' => 'Admin Block Room 204', 'university_id' => $univ->id,
        ])->assertRedirect(route('admin.panels.index'));
        $this->assertDatabaseHas('panels', ['id' => $this->panel->id, 'interview_location' => 'Admin Block Room 204', 'university_id' => $univ->id]);

        $this->actingAs($this->admin)->get(route('admin.panels.index'))
            ->assertOk()->assertSee('Admin Block Room 204')->assertSee('Workflow University');

        $this->assignViaPage()->assertSessionHas('success');

        $this->actingAs($this->admin)->get(route('admin.teacher-panels.create'))->assertOk()->assertSee('Admin Block Room 204');
        $this->actingAs($this->teacher1)->get(route('teacher.dashboard'))->assertOk()->assertSee('Admin Block Room 204')->assertSee('Workflow University');
        $this->actingAs($this->teacher1)->get(route('teacher.panels.index'))->assertOk()->assertSee('Admin Block Room 204');
        $this->actingAs($this->teacher1)->get(route('teacher.upcoming-interviews'))->assertOk()->assertSee('Admin Block Room 204');
        $this->actingAs($this->approvedStudent)->get(route('student.dashboard'))->assertOk()->assertSee('Admin Block Room 204')->assertSee('Workflow University');
        $this->actingAs($this->uniAdmin)->get(route('university_admin.interviews.index'))->assertOk()->assertSee('Admin Block Room 204');

        // The invitation email carries the venue and university
        $invite = $this->mailsTo($this->approvedStudent->email, 'emails.interview-invitation')[0]->render();
        $this->assertStringContainsString('Admin Block Room 204', $invite);
        $this->assertStringContainsString('Workflow University', $invite);
    }

    public function test_changing_panel_location_notifies_assigned_people(): void
    {
        $this->assignViaPage()->assertSessionHas('success');

        $this->actingAs($this->admin)->put(route('admin.panels.update', $this->panel->id), [
            'panel_name' => 'Unique Alpha Panel', 'panel_date' => '2026-12-20',
            'panel_start' => '09:00', 'panel_end' => '10:00',
            'interview_location' => 'Main Hall',
        ])->assertRedirect(route('admin.panels.index'));

        $changed = $this->mailsTo($this->approvedStudent->email, 'emails.interview-schedule-changed');
        $this->assertCount(1, $changed);
        $this->assertStringContainsString('Main Hall', $changed[0]->render());
    }

    public function test_assigned_student_appears_in_teacher_dashboard(): void
    {
        $this->assignViaPage()->assertSessionHas('success');

        $this->actingAs($this->teacher1)->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('Assigned Interview Students')
            ->assertSee($this->approvedStudent->name)
            ->assertSee('Unique Alpha Panel')
            ->assertSee('20 Dec 2026')
            ->assertSee('09:00 AM');
    }

    public function test_student_can_view_own_interview_schedule(): void
    {
        $this->assignViaPage()->assertSessionHas('success');

        $this->actingAs($this->approvedStudent)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('My Interview')
            ->assertSee('Unique Alpha Panel')
            ->assertSee('20 Dec 2026')
            ->assertSee('09:00 AM')
            ->assertSee('Scheduled');
    }

    public function test_student_cannot_view_another_students_interview_details(): void
    {
        $this->assignViaPage()->assertSessionHas('success');

        $this->actingAs($this->pendingStudent)->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('Unique Alpha Panel');
    }

    public function test_teacher_cannot_access_unrelated_students(): void
    {
        $this->assignViaPage()->assertSessionHas('success');

        $this->actingAs($this->teacher2)->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertDontSee('Unique Alpha Panel')
            ->assertDontSee('approved@p6.test');

        $this->actingAs($this->teacher2)
            ->get(route('teacher.marks.create', $this->approvedStudent))
            ->assertForbidden();
    }

    // ---------------------------------------------------------------
    // 14-16: authorization, schedule notifications, reassignment
    // ---------------------------------------------------------------

    public function test_university_admin_cannot_manage_panel_assignments(): void
    {
        $this->actingAs($this->uniAdmin)->get(route('admin.teacher-panels.create'))->assertForbidden();

        $this->actingAs($this->uniAdmin)->post(route('admin.interview-assignments.store'), [
            'application_id' => $this->approvedApplication->id,
            'panel_id' => $this->panel->id,
            'teacher_id' => $this->teacher1->id,
        ])->assertForbidden();

        $this->actingAs($this->teacher1)->get(route('admin.teacher-panels.create'))->assertForbidden();

        $this->assertDatabaseMissing('teacher_student', ['student_id' => $this->approvedStudent->id]);
    }

    public function test_schedule_update_triggers_existing_notification_workflow(): void
    {
        $this->assignViaPage()->assertSessionHas('success');
        $assignment = TeacherStudent::where('student_id', $this->approvedStudent->id)->firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.interview-assignments.update', $assignment), [
            'panel_date' => '2026-12-21',
            'panel_start' => '11:00',
            'panel_end' => '12:00',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('2026-12-21', \Carbon\Carbon::parse($this->panel->fresh()->panel_date)->format('Y-m-d'));

        $studentMails = $this->mailsTo($this->approvedStudent->email, 'emails.interview-schedule-changed');
        $teacherMails = $this->mailsTo($this->teacher1->email, 'emails.interview-schedule-changed');
        $this->assertCount(1, $studentMails);
        $this->assertCount(1, $teacherMails);
        $this->assertStringContainsString('21 Dec 2026', $studentMails[0]->render());
        $this->assertStringContainsString('11:00 AM', $studentMails[0]->render());

        // Unchanged schedule re-save sends nothing new.
        $this->actingAs($this->admin)->put(route('admin.interview-assignments.update', $assignment), [
            'panel_date' => '2026-12-21',
            'panel_start' => '11:00:00',
            'panel_end' => '12:00:00',
        ])->assertRedirect();
        $this->assertCount(1, $this->mailsTo($this->approvedStudent->email, 'emails.interview-schedule-changed'));
    }

    public function test_existing_interview_marks_are_preserved_during_reassignment(): void
    {
        $this->assignViaPage()->assertSessionHas('success');
        $assignment = TeacherStudent::where('student_id', $this->approvedStudent->id)->firstOrFail();

        TeacherStudentMark::create([
            'teacher_id' => $this->teacher1->id, 'student_id' => $this->approvedStudent->id,
            'q1' => 25, 'q2' => 25, 'q3' => 25, 'total' => 75,
        ]);
        InterviewMark::create([
            'student_id' => $this->approvedStudent->id,
            'panel_id' => $this->panel->id,
            'marks' => 80,
        ]);

        $this->actingAs($this->admin)->put(route('admin.interview-assignments.update', $assignment), [
            'panel_id' => $this->panel2->id,
            'teacher_id' => $this->teacher2->id,
        ])->assertRedirect()->assertSessionHas('success');

        $assignment->refresh();
        $this->assertSame($this->teacher2->id, (int) $assignment->teacher_id);
        $this->assertSame($this->panel2->id, (int) $assignment->panel_id);

        // Historical assessments untouched.
        $this->assertDatabaseHas('teacher_student_marks', [
            'teacher_id' => $this->teacher1->id,
            'student_id' => $this->approvedStudent->id,
            'total' => 75,
        ]);
        $this->assertDatabaseHas('interview_marks', [
            'student_id' => $this->approvedStudent->id,
            'panel_id' => $this->panel->id,
            'marks' => 80,
        ]);

        // New teacher + student notified of reassignment.
        $this->assertCount(1, $this->mailsTo($this->teacher2->email, 'emails.interview-invitation') + $this->mailsTo($this->teacher2->email, 'emails.interview-assignment'));
    }

    // ---------------------------------------------------------------
    // Extra: search/filters, panelist form, cancellation safety
    // ---------------------------------------------------------------

    public function test_search_filters_and_panelist_assignment_still_work(): void
    {
        $this->actingAs($this->admin)->get(route('admin.teacher-panels.create', ['q' => 'approved@p6.test']))
            ->assertOk()->assertSee('approved@p6.test');

        $this->actingAs($this->admin)->get(route('admin.teacher-panels.create', ['q' => 'no-such-student-zzz']))
            ->assertOk()
            ->assertSee('No approved students are awaiting interview assignment.');

        // Existing panelist-linking form on the same page still works.
        $this->actingAs($this->admin)->post(route('admin.teacher-panels.store'), [
            'panel_id' => $this->panel->id,
            'teacher_id' => $this->teacher2->id,
        ])->assertRedirect(route('admin.panels.index'));

        $this->assertDatabaseHas('teacher_panel', [
            'teacher_id' => $this->teacher2->id,
            'panel_id' => $this->panel->id,
        ]);
    }

    public function test_cancel_assignment_preserves_marks_and_notifies(): void
    {
        $this->assignViaPage()->assertSessionHas('success');
        $assignment = TeacherStudent::where('student_id', $this->approvedStudent->id)->firstOrFail();
        TeacherStudentMark::create([
            'teacher_id' => $this->teacher1->id, 'student_id' => $this->approvedStudent->id,
            'q1' => 10, 'q2' => 10, 'q3' => 10, 'total' => 30,
        ]);

        $this->actingAs($this->admin)->delete(route('admin.interview-assignments.destroy', $assignment))
            ->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseMissing('teacher_student', ['id' => $assignment->id]);
        $this->assertDatabaseHas('teacher_student_marks', [
            'teacher_id' => $this->teacher1->id,
            'student_id' => $this->approvedStudent->id,
            'total' => 30,
        ]);

        $studentMails = $this->mailsTo($this->approvedStudent->email, 'emails.interview-assignment');
        $this->assertNotEmpty($studentMails);
        $this->assertStringContainsString('cancelled', $studentMails[count($studentMails) - 1]->title);
    }
}
