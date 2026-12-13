<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\ApprovedStudent;
use App\Models\Document;
use App\Models\Panel;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritEntry;
use App\Models\ScholarshipMeritList;
use App\Models\ScholarshipSelectionDecision;
use App\Models\StudentProfile;
use App\Models\TeacherPanel;
use App\Models\TeacherStudent;
use App\Models\TeacherStudentMark;
use App\Models\University;
use App\Models\User;
use App\Services\ScholarshipMeritService;
use App\Services\ScholarshipWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * End-to-end workflow consistency (full project audit):
 * - "selected" is only ever shown from a PUBLISHED final decision
 * - interview score uses the scholarship's configured maximum and real panel
 * - progress stages reflect real records only
 * - University Admin recommendations stage, scoped and non-overriding
 * - teacher marks bounded by configuration; only teachers create marks
 * - dashboards/monitoring are scoped and accurate
 */
class WorkflowConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdminA;
    private User $uniAdminB;
    private User $teacher;
    private University $uniA;
    private University $uniB;
    private Panel $panel;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uniA = University::create(['name' => 'Alpha University', 'code' => 'ALPHA', 'type' => 'public', 'status' => 'active']);
        $this->uniB = University::create(['name' => 'Beta University', 'code' => 'BETA', 'type' => 'public', 'status' => 'active']);

        $this->admin = $this->user('Super Admin', 'admin');
        $this->uniAdminA = $this->user('Alpha Admin', 'university_admin', $this->uniA->id);
        $this->uniAdminB = $this->user('Beta Admin', 'university_admin', $this->uniB->id);
        $this->teacher = $this->user('Teacher User', 'teacher');

        $this->panel = Panel::create(['panel_name' => 'Panel A', 'panel_date' => now()->addDays(3)->toDateString(), 'panel_start' => '14:00:00', 'panel_end' => '15:00:00']);
        TeacherPanel::create(['teacher_id' => $this->teacher->id, 'panel_id' => $this->panel->id]);
    }

    private function user(string $name, string $role, ?int $universityId = null): User
    {
        $this->seq++;

        return User::create([
            'name' => $name, 'email' => "u{$this->seq}@workflow.test",
            'password' => Hash::make('password123'), 'role' => $role, 'university_id' => $universityId,
        ]);
    }

    private function scholarship(array $overrides = []): Scholarship
    {
        $this->seq++;

        return Scholarship::create(array_merge([
            'name' => 'Need Based Scholarship ' . $this->seq,
            'scholarship_code' => 'WF-' . $this->seq,
            'status' => 'published',
            'eligibility_strict' => false,
            'university_id' => $this->uniA->id,
            'available_seats' => 2,
        ], $overrides));
    }

    /** @return array{0: User, 1: Application} */
    private function candidate(Scholarship $scholarship, string $status = 'Approved', ?University $university = null): array
    {
        $university ??= $this->uniA;
        $student = $this->user('Student ' . $this->seq, 'student');
        StudentProfile::create(['verification_status' => 'approved', 'user_id' => $student->id, 'university_id' => $university->id, 'cgpa' => 3.00, 'semester' => 4, 'age' => 21, 'father_income' => 500000]);
        $application = Application::create(['student_id' => $student->id, 'scholarship_id' => $scholarship->id, 'status' => $status]);
        if ($status === 'Approved') {
            ApprovedStudent::create(['application_id' => $application->id, 'student_id' => $student->id, 'scholarship_id' => $scholarship->id]);
        }

        return [$student, $application];
    }

    private function assign(User $student): TeacherStudent
    {
        return TeacherStudent::create(['teacher_id' => $this->teacher->id, 'student_id' => $student->id, 'panel_id' => $this->panel->id]);
    }

    private function marks(User $student, ?int $q1, ?int $q2, ?int $q3): TeacherStudentMark
    {
        return TeacherStudentMark::create([
            'teacher_id' => $this->teacher->id, 'student_id' => $student->id,
            'q1' => $q1, 'q2' => $q2, 'q3' => $q3, 'total' => (int) $q1 + (int) $q2 + (int) $q3,
        ]);
    }

    private function merit(): ScholarshipMeritService
    {
        return app(ScholarshipMeritService::class);
    }

    private function entryFor(ScholarshipMeritList $list, Application $application): ScholarshipMeritEntry
    {
        return ScholarshipMeritEntry::where('merit_list_id', $list->id)->where('application_id', $application->id)->firstOrFail();
    }

    // ------------------------------------------------------------------
    // Part 4A — selection message
    // ------------------------------------------------------------------

    public function test_approved_only_student_sees_approval_message_not_selection(): void
    {
        $scholarship = $this->scholarship();
        [$student] = $this->candidate($scholarship);

        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()
            ->assertDontSee('already been selected')
            ->assertSee('Your application has been approved. Please check your interview schedule and merit progress.');
    }

    public function test_unpublished_final_decision_is_not_shown_as_selection(): void
    {
        $scholarship = $this->scholarship();
        [$student, $application] = $this->candidate($scholarship);
        $this->assign($student);
        $this->marks($student, 90, 70, 80);

        // Super Admin records a final decision on a merit list that is only "generated".
        $list = $this->merit()->generate($scholarship, $this->admin);
        $this->merit()->recordDecision($this->entryFor($list, $application), 'selected', null, $this->admin);
        $this->assertSame('generated', $list->fresh()->status);

        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()
            ->assertDontSee('already been selected')
            ->assertDontSee('Congratulations')
            ->assertSee('Merit rankings are under review');

        // Withdrawal is still blocked, but the message does not leak the decision.
        $this->actingAs($student)->post(route('student.applications.withdraw', $application))
            ->assertSessionHasErrors(['application']);
        $this->assertStringNotContainsString('selected', session('errors')->first('application'));

        // After publication the student sees the actual result.
        $this->merit()->submitForReview($list->fresh(), $this->admin);
        $this->merit()->approve($list->fresh(), $this->admin);
        $this->merit()->publish($list->fresh(), $this->admin);

        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()
            ->assertSee('already been selected for the')
            ->assertSee($scholarship->name);
    }

    public function test_published_waiting_list_result_is_shown_without_selection_message(): void
    {
        $scholarship = $this->scholarship();
        [$student, $application] = $this->candidate($scholarship);
        $this->assign($student);
        $this->marks($student, 50, 50, 50);
        $list = $this->merit()->generate($scholarship, $this->admin);
        $this->merit()->recordDecision($this->entryFor($list, $application), 'waiting_list', null, $this->admin);
        $this->merit()->submitForReview($list->fresh(), $this->admin);
        $this->merit()->approve($list->fresh(), $this->admin);
        $this->merit()->publish($list->fresh(), $this->admin);

        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()
            ->assertDontSee('already been selected')
            ->assertSee('You are on the waiting list')
            ->assertSee('Final Result: Waiting List');
    }

    // ------------------------------------------------------------------
    // Part 4B — interview performance
    // ------------------------------------------------------------------

    public function test_interview_performance_uses_configured_maximum_and_real_panel(): void
    {
        $scholarship = $this->scholarship(); // interview_max_per_question defaults to 100
        [$student] = $this->candidate($scholarship);
        $this->assign($student);
        $this->marks($student, 90, 70, 80);

        $response = $this->actingAs($student)->get('/student/dashboard')->assertOk();
        $response->assertSee('240/300')
            ->assertSee('80.00%')
            ->assertSee('Excellent')
            ->assertSee('Panel A')
            ->assertDontSee('240/30<', false)
            ->assertDontSee('N/A');
    }

    public function test_custom_maximum_per_question_drives_score_denominator(): void
    {
        $scholarship = $this->scholarship(['interview_max_per_question' => 10]);
        [$student] = $this->candidate($scholarship);
        $this->assign($student);
        $this->marks($student, 9, 7, 8);

        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()->assertSee('24/30')->assertSee('80.00%');
    }

    public function test_incomplete_assessment_shows_pending_not_a_score(): void
    {
        $scholarship = $this->scholarship();
        [$student] = $this->candidate($scholarship);
        $this->assign($student);
        $this->marks($student, 90, null, null);

        $this->actingAs($student)->get('/student/dashboard')
            ->assertOk()
            ->assertSee('Assessment in progress (1/3 questions)')
            ->assertSee('Pending')
            ->assertDontSee('90/300');
    }

    // ------------------------------------------------------------------
    // Part 4C — progress stages from real records
    // ------------------------------------------------------------------

    public function test_progress_stages_reflect_actual_records(): void
    {
        $scholarship = $this->scholarship();
        [$student, $application] = $this->candidate($scholarship, 'Pending');
        $service = app(ScholarshipWorkflowService::class);

        $states = fn () => collect($service->studentProgress($student->fresh())['stages'])->pluck('state', 'key')->all();

        $this->assertSame(['submitted' => 'done', 'review' => 'current', 'decision' => 'upcoming', 'interview_scheduled' => 'upcoming', 'interview_completed' => 'upcoming', 'merit' => 'upcoming', 'published' => 'upcoming', 'result' => 'upcoming'], $states());

        $application->update(['status' => 'Approved']);
        $s = $states();
        $this->assertSame('done', $s['decision']);
        $this->assertSame('current', $s['interview_scheduled']);
        $this->assertSame('upcoming', $s['published']);

        $this->assign($student);
        $s = $states();
        $this->assertSame('done', $s['interview_scheduled']);
        $this->assertSame('current', $s['interview_completed']);

        $this->marks($student, 80, 80, 80);
        $s = $states();
        $this->assertSame('done', $s['interview_completed']);
        $this->assertSame('current', $s['merit']);
        $this->assertSame('upcoming', $s['published']);
        $this->assertSame('upcoming', $s['result']);

        // Rejected application: later stages are skipped, never "done".
        [$rejectedStudent, $rejected] = $this->candidate($scholarship, 'Rejected');
        $rejected->update(['rejection_reason' => 'Incomplete documents']);
        $progress = $service->studentProgress($rejectedStudent);
        $r = collect($progress['stages'])->pluck('state', 'key');
        $this->assertSame('failed', $r['decision']);
        $this->assertSame('skipped', $r['result']);
        $this->assertStringContainsString('Incomplete documents', $progress['headline']['text']);

        $this->actingAs($student)->get(route('student.applications.show', $application))
            ->assertOk()->assertSee('Interview Completed')->assertSee('Merit Under Review');
    }

    // ------------------------------------------------------------------
    // Stage 5 — mark entry rules
    // ------------------------------------------------------------------

    public function test_teacher_marks_are_bounded_by_scholarship_maximum(): void
    {
        $scholarship = $this->scholarship(['interview_max_per_question' => 10]);
        [$student] = $this->candidate($scholarship);
        $this->assign($student);

        Sanctum::actingAs($this->teacher);
        $this->postJson('/api/teacher-student-marks', ['student_id' => $student->id, 'q1' => 11, 'q2' => 5, 'q3' => 5])
            ->assertStatus(422)->assertJsonValidationErrors('q1');
        $this->postJson('/api/teacher-student-marks', ['student_id' => $student->id, 'q1' => 10, 'q2' => 0, 'q3' => 5])
            ->assertCreated();

        $this->actingAs($this->teacher)->get(route('teacher.marks.create', $student))
            ->assertOk()->assertSee('(Out of 10)', false)->assertSee('Panel A');
    }

    public function test_only_teachers_create_mark_rows(): void
    {
        $scholarship = $this->scholarship();
        [$student] = $this->candidate($scholarship);
        $this->assign($student);

        Sanctum::actingAs($this->admin);
        $this->postJson('/api/teacher-student-marks', ['student_id' => $student->id, 'q1' => 50, 'q2' => 50, 'q3' => 50])
            ->assertForbidden();
        $this->assertSame(0, TeacherStudentMark::count());

        // Unassigned teacher is refused.
        $other = $this->user('Other Teacher', 'teacher');
        Sanctum::actingAs($other);
        $this->postJson('/api/teacher-student-marks', ['student_id' => $student->id, 'q1' => 50])->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Stage 7 — University Admin recommendations
    // ------------------------------------------------------------------

    public function test_university_admin_recommendation_stage(): void
    {
        $scholarship = $this->scholarship();
        [$student, $application] = $this->candidate($scholarship);
        $this->assign($student);
        $this->marks($student, 80, 80, 80);
        $list = $this->merit()->generate($scholarship, $this->admin);
        $entry = $this->entryFor($list, $application);
        $this->assertSame('Merit Generated', $list->fresh()->stageLabel());

        $this->merit()->submitForReview($list->fresh(), $this->admin);
        $this->assertSame('Under University Review', $list->fresh()->stageLabel());

        // Cannot submit recommendations before review / cross-university / as Super Admin.
        Sanctum::actingAs($this->uniAdminB);
        $this->postJson("/api/merit-lists/{$list->id}/submit-recommendations")->assertNotFound();
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-lists/{$list->id}/submit-recommendations")->assertForbidden();

        Sanctum::actingAs($this->uniAdminA);
        $this->postJson("/api/merit-entries/{$entry->id}/decision", ['decision' => 'selected'])
            ->assertCreated()->assertJsonPath('data.committee_approval_status', 'pending');
        $this->postJson("/api/merit-lists/{$list->id}/submit-recommendations")->assertOk();
        $this->assertSame('Recommendations Submitted', $list->fresh()->stageLabel());
        $this->assertDatabaseHas('scholarship_selection_audits', ['merit_list_id' => $list->id, 'action' => 'recommendations_submitted']);

        // Recommendations are locked once submitted; duplicate submission refused.
        $this->postJson("/api/merit-entries/{$entry->id}/decision", ['decision' => 'not_selected'])->assertStatus(422);
        $this->postJson("/api/merit-lists/{$list->id}/submit-recommendations")->assertStatus(422);

        // Recommendation is not a selection: no seat used, student sees nothing.
        $this->assertSame(0, $scholarship->fresh()->selectedSeatsCount());
        $this->actingAs($student)->get('/student/dashboard')->assertDontSee('already been selected');

        // Super Admin finalizes and publishes.
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-lists/{$list->id}/approve")->assertOk();
        $this->assertSame('final', $entry->currentDecision()->first()->committee_approval_status);
        $this->postJson("/api/merit-lists/{$list->id}/publish")->assertOk();

        $this->actingAs($this->uniAdminA)->get("/university-admin/merit-lists/{$list->id}")
            ->assertOk()->assertSee('Published')->assertDontSee('Submit Recommendations');
        $this->actingAs($student)->get('/student/dashboard')->assertSee('already been selected for the');
    }

    public function test_university_admin_cannot_override_final_decisions(): void
    {
        $scholarship = $this->scholarship(['available_seats' => 1]);
        [$s1, $a1] = $this->candidate($scholarship);
        [$s2, $a2] = $this->candidate($scholarship);
        foreach ([$s1, $s2] as $s) {
            $this->assign($s);
            $this->marks($s, 80, 80, 80);
        }
        $list = $this->merit()->generate($scholarship, $this->admin);
        $e1 = $this->entryFor($list, $a1);
        $e2 = $this->entryFor($list, $a2);
        $this->merit()->recordDecision($e1, 'selected', null, $this->admin);
        $this->merit()->recordDecision($e2, 'waiting_list', null, $this->admin);
        $this->merit()->submitForReview($list->fresh(), $this->admin);
        $this->merit()->approve($list->fresh(), $this->admin);

        Sanctum::actingAs($this->uniAdminA);
        $this->postJson("/api/merit-entries/{$e1->id}/disqualify", ['reason' => 'x'])->assertForbidden();
        $this->postJson("/api/merit-entries/{$e2->id}/promote", ['reason' => 'x'])->assertForbidden();
        $this->assertSame('selected', $e1->currentDecision()->first()->decision);

        // Super Admin can still correct (audited).
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-entries/{$e1->id}/disqualify", ['reason' => 'Fake documents'])->assertCreated();
        $this->postJson("/api/merit-entries/{$e2->id}/promote", ['reason' => 'Seat freed'])->assertCreated();
        $this->assertSame(1, $scholarship->fresh()->selectedSeatsCount());

        $this->actingAs($this->uniAdminA)->get("/university-admin/merit-lists/{$list->id}")
            ->assertOk()->assertDontSee('Promotion reason (required)')->assertDontSee('Disqualification reason (required)');
    }

    public function test_application_status_cannot_change_after_final_selection(): void
    {
        $scholarship = $this->scholarship();
        [$student, $application] = $this->candidate($scholarship);
        $this->assign($student);
        $this->marks($student, 80, 80, 80);
        $list = $this->merit()->generate($scholarship, $this->admin);
        $this->merit()->recordDecision($this->entryFor($list, $application), 'selected', null, $this->admin);

        $this->actingAs($this->admin)
            ->put("/admin/applications/{$application->id}", ['status' => 'Rejected', 'rejection_reason' => 'Changed mind'])
            ->assertSessionHasErrors('status');
        $this->assertSame('Approved', $application->fresh()->status);
    }

    // ------------------------------------------------------------------
    // Stage 1/2 — student scholarship visibility
    // ------------------------------------------------------------------

    public function test_apply_page_lists_only_own_university_scholarships(): void
    {
        $own = $this->scholarship(['name' => 'Alpha Only Award']);
        $this->scholarship(['name' => 'Beta Only Award', 'university_id' => $this->uniB->id]);
        $this->scholarship(['name' => 'Unassigned Award', 'university_id' => null]);
        $student = $this->user('Fresh Student', 'student');
        StudentProfile::create(['verification_status' => 'approved', 'user_id' => $student->id, 'university_id' => $this->uniA->id, 'cgpa' => 3.2, 'semester' => 3, 'age' => 20, 'father_income' => 400000]);

        $this->actingAs($student)->get('/student/apply')
            ->assertOk()->assertSee($own->name)->assertDontSee('Beta Only Award')->assertDontSee('Unassigned Award');
    }

    // ------------------------------------------------------------------
    // Part 5 — University Admin dashboard & monitoring
    // ------------------------------------------------------------------

    public function test_university_admin_dashboard_shows_scoped_workflow_stats(): void
    {
        $scholarship = $this->scholarship();
        [$pendingStudent, $pendingApp] = $this->candidate($scholarship, 'Pending');
        Document::create(['application_id' => $pendingApp->id, 'doc_type' => 'cnic', 'file_path' => 'x.pdf', 'status' => 'pending']);
        [$waiting] = $this->candidate($scholarship);           // approved, no interview
        [$scheduled] = $this->candidate($scholarship);
        $this->assign($scheduled);
        [$done] = $this->candidate($scholarship);
        $this->assign($done);
        $this->marks($done, 70, 70, 70);
        $this->candidate($this->scholarship(['university_id' => $this->uniB->id]), 'Pending', $this->uniB);

        $response = $this->actingAs($this->uniAdminA)->get('/university-admin/dashboard')->assertOk();
        $stats = $response->viewData('stats');
        $this->assertSame(4, $stats['applications']);
        $this->assertSame(1, $stats['pending']);
        $this->assertSame(3, $stats['approved']);
        $this->assertSame(1, $stats['documents_pending']);
        $this->assertSame(1, $stats['awaiting_interview']);
        $this->assertSame(1, $stats['interviews_scheduled']);
        $this->assertSame(1, $stats['interviews_completed']);
        $response->assertSee('Pending Actions')
            ->assertSee('1 application(s) are waiting for your review')
            ->assertSee('Interview Monitoring')
            ->assertSee('Merit Review');

        $statsB = $this->actingAs($this->uniAdminB)->get('/university-admin/dashboard')->viewData('stats');
        $this->assertSame(1, $statsB['applications']);
        $this->assertSame(0, $statsB['approved']);
    }

    public function test_unlinked_university_admin_is_told_what_is_wrong(): void
    {
        $unlinked = $this->user('Unlinked Admin', 'university_admin');
        $this->actingAs($unlinked)->get('/university-admin/dashboard')
            ->assertOk()->assertSee('not linked to a university');
        $this->actingAs($unlinked)->get('/university-admin/interviews')->assertForbidden();
    }

    public function test_interview_monitoring_is_scoped_and_read_only(): void
    {
        $scholarship = $this->scholarship();
        [$alphaStudent] = $this->candidate($scholarship);
        $this->assign($alphaStudent);
        [$betaStudent] = $this->candidate($this->scholarship(['university_id' => $this->uniB->id]), 'Approved', $this->uniB);

        $this->actingAs($this->uniAdminA)->get('/university-admin/interviews')
            ->assertOk()
            ->assertSee($alphaStudent->name)
            ->assertSee('Panel A')
            ->assertSee('Interview Scheduled')
            ->assertDontSee($betaStudent->email)
            ->assertDontSee('interview-assignments', false)
            ->assertDontSee('name="panel_id"', false);

        $this->actingAs($this->uniAdminA)->get('/university-admin/interviews?state=completed')
            ->assertOk()->assertDontSee($alphaStudent->email);

        $this->actingAs($this->teacher)->get('/university-admin/interviews')->assertForbidden();
        $this->actingAs($alphaStudent)->get('/university-admin/interviews')->assertForbidden();
        $this->actingAs($this->admin)->get('/university-admin/interviews')->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Part 6 — teacher & super admin dashboards
    // ------------------------------------------------------------------

    public function test_teacher_dashboard_shows_assessment_status_and_next_step(): void
    {
        $scholarship = $this->scholarship();
        [$a] = $this->candidate($scholarship);
        [$b] = $this->candidate($scholarship);
        $this->assign($a);
        $this->assign($b);
        $this->marks($a, 50, 50, 50);

        $response = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk();
        $this->assertSame(1, $response->viewData('stats')['completed_assessments']);
        $this->assertSame(1, $response->viewData('stats')['incomplete_assessments']);
        $response->assertSee('Your next step')->assertSee('Completed')->assertSee('Not Started')->assertSee('Review Marks');

        $this->actingAs($this->teacher)->get('/teacher/total-marks')->assertOk()->assertSee('150 / 300');
    }

    public function test_super_admin_dashboard_workflow_queue(): void
    {
        $scholarship = $this->scholarship();
        $this->candidate($scholarship, 'Pending');
        $this->candidate($scholarship); // approved, unassigned
        [$assigned] = $this->candidate($scholarship);
        $this->assign($assigned);
        $this->scholarship(['university_id' => null]);

        $response = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
        $workflow = collect($response->viewData('workflow'))->mapWithKeys(fn ($row) => [$row[0] => $row[1]]);
        $this->assertSame(1, $workflow['Applications awaiting review']);
        $this->assertSame(1, $workflow['Approved students awaiting interview assignment']);
        $this->assertSame(1, $workflow['Interview assessments not yet complete']);
        $this->assertSame(1, $workflow['Unassigned scholarships (not visible to students)']);
        $this->assertSame(0, $response->viewData('stats')['selected']);
        $response->assertSee('Needs Your Attention')->assertSee('Published Scholarships');
    }
}
