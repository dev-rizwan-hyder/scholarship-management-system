<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\ApprovedStudent;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritEntry;
use App\Models\ScholarshipMeritList;
use App\Models\StudentProfile;
use App\Models\TeacherStudent;
use App\Models\TeacherStudentMark;
use App\Models\University;
use App\Models\User;
use App\Services\ScholarshipMeritService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase41InterviewAssessmentCompletenessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdminA;
    private User $uniAdminB;
    private User $teacher1;
    private User $teacher2;
    private University $uniA;
    private University $uniB;
    private AcademicSession $sessionA;
    private AcademicSession $sessionB;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uniA = University::create(['name' => 'University A', 'code' => 'U41A', 'type' => 'public', 'status' => 'active']);
        $this->uniB = University::create(['name' => 'University B', 'code' => 'U41B', 'type' => 'public', 'status' => 'active']);
        $this->sessionA = AcademicSession::create(['university_id' => $this->uniA->id, 'name' => 'Fall 2026', 'academic_year' => '2026-27', 'application_status' => 'open', 'session_status' => 'active']);
        $this->sessionB = AcademicSession::create(['university_id' => $this->uniB->id, 'name' => 'Fall 2026', 'academic_year' => '2026-27', 'application_status' => 'open', 'session_status' => 'active']);

        $this->admin = $this->makeUser('admin@p41.test', 'admin');
        $this->uniAdminA = $this->makeUser('a@p41.test', 'university_admin', $this->uniA->id);
        $this->uniAdminB = $this->makeUser('b@p41.test', 'university_admin', $this->uniB->id);
        $this->teacher1 = $this->makeUser('t1@p41.test', 'teacher');
        $this->teacher2 = $this->makeUser('t2@p41.test', 'teacher');
    }

    private function makeUser(string $email, string $role, ?int $universityId = null): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email,
            'password' => Hash::make('password123'), 'role' => $role, 'university_id' => $universityId,
        ]);
    }

    private function makeScholarship(array $overrides = []): Scholarship
    {
        $this->seq++;

        return Scholarship::create(array_merge([
            'name' => 'Scholarship P41-' . $this->seq,
            'scholarship_code' => 'P41-' . $this->seq,
            'status' => 'published',
            'eligibility_strict' => true,
            'university_id' => $this->uniA->id,
            'academic_session_id' => $this->sessionA->id,
            'available_seats' => 5,
        ], $overrides));
    }

    private function makeStudent(array $profileOverrides = []): User
    {
        $this->seq++;
        $user = $this->makeUser("student{$this->seq}@p41.test", 'student', $this->uniA->id);
        StudentProfile::create(array_merge(['verification_status' => 'approved', 
            'user_id' => $user->id,
            'father_income' => 500000,
            'cgpa' => 3.40,
            'semester' => 3,
            'age' => 20,
            'university_id' => $this->uniA->id,
            'academic_session_id' => $this->sessionA->id,
        ], $profileOverrides));

        return $user;
    }

    private function applyApproved(User $student, Scholarship $scholarship): Application
    {
        $application = Application::create([
            'student_id' => $student->id, 'scholarship_id' => $scholarship->id, 'status' => 'Approved',
        ]);
        ApprovedStudent::create([
            'application_id' => $application->id, 'student_id' => $student->id, 'scholarship_id' => $scholarship->id,
        ]);

        return $application;
    }

    private function mark(User $teacher, User $student, ?int $q1, ?int $q2, ?int $q3): TeacherStudentMark
    {
        return TeacherStudentMark::create([
            'teacher_id' => $teacher->id, 'student_id' => $student->id,
            'q1' => $q1, 'q2' => $q2, 'q3' => $q3,
            'total' => array_sum(array_filter([$q1, $q2, $q3], fn ($v) => $v !== null)),
        ]);
    }

    private function assign(User $teacher, User $student): void
    {
        TeacherStudent::create(['teacher_id' => $teacher->id, 'student_id' => $student->id]);
    }

    private function service(): ScholarshipMeritService
    {
        return app(ScholarshipMeritService::class);
    }

    private function entryFor(ScholarshipMeritList $list, Application $application): ScholarshipMeritEntry
    {
        return ScholarshipMeritEntry::where('merit_list_id', $list->id)
            ->where('application_id', $application->id)->firstOrFail();
    }

    private function calcFor(Scholarship $scholarship, Application $application): array
    {
        return $this->service()->calculateForApplication($application, $this->service()->scoringConfig($scholarship));
    }

    // ------------------------------------------------------------------
    // Completeness matrix (spec section 2)
    // ------------------------------------------------------------------

    public function test_no_marks_and_partial_marks_are_incomplete(): void
    {
        $scholarship = $this->makeScholarship();

        // No mark row at all.
        $s1 = $this->makeStudent();
        $a1 = $this->applyApproved($s1, $scholarship);
        $data = $this->calcFor($scholarship, $a1);
        $this->assertSame('incomplete', $data['assessment_status']);
        $this->assertSame('no_assessment', $data['assessment_details']['interview_reason']);
        $this->assertSame([1, 2, 3], $data['assessment_details']['pending_questions']);

        // Only Q1 marked.
        $s2 = $this->makeStudent();
        $a2 = $this->applyApproved($s2, $scholarship);
        $this->mark($this->teacher1, $s2, 80, null, null);
        $data2 = $this->calcFor($scholarship, $a2);
        $this->assertSame('incomplete', $data2['assessment_status']);
        $this->assertSame([2, 3], $data2['assessment_details']['pending_questions']);

        // Q1 + Q2 marked.
        $s3 = $this->makeStudent();
        $a3 = $this->applyApproved($s3, $scholarship);
        $this->mark($this->teacher1, $s3, 80, 90, null);
        $data3 = $this->calcFor($scholarship, $a3);
        $this->assertSame('incomplete', $data3['assessment_status']);
        $this->assertSame([3], $data3['assessment_details']['pending_questions']);
        $this->assertNull($data3['final_merit_score']);
    }

    public function test_explicit_zero_marks_are_complete(): void
    {
        $scholarship = $this->makeScholarship();
        $student = $this->makeStudent();
        $application = $this->applyApproved($student, $scholarship);
        $this->mark($this->teacher1, $student, 0, 0, 0);

        $data = $this->calcFor($scholarship, $application);
        $this->assertSame('complete', $data['assessment_status']);
        $this->assertEqualsWithDelta(0.00, (float) $data['interview_percentage'], 0.001);
        // 85% academic x 60% = 51.00 + 0 interview contribution.
        $this->assertEqualsWithDelta(51.00, (float) $data['final_merit_score'], 0.001);
    }

    public function test_mixed_zero_and_positive_marks_complete_with_correct_percentage(): void
    {
        $scholarship = $this->makeScholarship();
        $student = $this->makeStudent();
        $application = $this->applyApproved($student, $scholarship);
        $this->mark($this->teacher1, $student, 0, 90, 90); // 180/300 = 60%

        $data = $this->calcFor($scholarship, $application);
        $this->assertSame('complete', $data['assessment_status']);
        $this->assertEqualsWithDelta(60.00, (float) $data['interview_percentage'], 0.001);
        $this->assertEqualsWithDelta(75.00, (float) $data['final_merit_score'], 0.001); // 51 + 24

        // Custom configured maximum (10/question): 10, 9, 8 => 90%.
        $custom = $this->makeScholarship(['interview_max_per_question' => 10]);
        $s2 = $this->makeStudent();
        $a2 = $this->applyApproved($s2, $custom);
        $this->mark($this->teacher1, $s2, 10, 9, 8);
        $data2 = $this->calcFor($custom, $a2);
        $this->assertEqualsWithDelta(90.00, (float) $data2['interview_percentage'], 0.001);
    }

    public function test_invalid_marks_remain_invalid(): void
    {
        $scholarship = $this->makeScholarship();
        $student = $this->makeStudent();
        $application = $this->applyApproved($student, $scholarship);
        $this->mark($this->teacher1, $student, 150, 90, 90); // bypasses form validation via direct create

        $data = $this->calcFor($scholarship, $application);
        $this->assertSame('invalid', $data['assessment_status']);
        $this->assertSame('invalid_score', $data['assessment_details']['interview_reason']);

        // Above the scholarship's configured per-question maximum.
        $custom = $this->makeScholarship(['interview_max_per_question' => 10]);
        $s2 = $this->makeStudent();
        $a2 = $this->applyApproved($s2, $custom);
        $this->mark($this->teacher1, $s2, 50, 9, 9);
        $this->assertSame('invalid', $this->calcFor($custom, $a2)['assessment_status']);
    }

    public function test_incomplete_components_stay_visible_but_unranked(): void
    {
        $scholarship = $this->makeScholarship();

        // Complete academic, incomplete interview.
        $s1 = $this->makeStudent(['cgpa' => 3.80]);
        $a1 = $this->applyApproved($s1, $scholarship);
        $this->mark($this->teacher1, $s1, 90, null, null);

        // Incomplete academic, complete interview.
        $s2 = $this->makeStudent(['cgpa' => null]);
        $a2 = $this->applyApproved($s2, $scholarship);
        $this->mark($this->teacher1, $s2, 90, 90, 90);

        // Fully complete.
        $s3 = $this->makeStudent();
        $a3 = $this->applyApproved($s3, $scholarship);
        $this->mark($this->teacher1, $s3, 90, 90, 90);

        $list = $this->service()->generate($scholarship, $this->admin);

        $this->assertSame(3, $list->total_candidates);
        $this->assertSame(1, $list->ranked_candidates);

        $e1 = $this->entryFor($list, $a1);
        $this->assertSame('incomplete', $e1->assessment_status);
        $this->assertNull($e1->merit_rank);
        $this->assertSame('complete', $e1->assessment_details['academic_status']);
        $this->assertSame('incomplete', $e1->assessment_details['interview_status']);
        $this->assertSame([2, 3], $e1->assessment_details['pending_questions']);

        $e2 = $this->entryFor($list, $a2);
        $this->assertNull($e2->merit_rank);
        $this->assertSame('incomplete', $e2->assessment_details['academic_status']);
        $this->assertSame('complete', $e2->assessment_details['interview_status']);

        $this->assertSame(1, $this->entryFor($list, $a3)->merit_rank);
    }

    // ------------------------------------------------------------------
    // Mark entry behavior (blank != zero)
    // ------------------------------------------------------------------

    public function test_blank_input_stays_unassessed_and_explicit_zero_is_stored(): void
    {
        $student = $this->makeStudent();
        $this->assign($this->teacher1, $student);

        // Web form: Q1 marked, Q2/Q3 blank.
        $this->actingAs($this->teacher1)->post('/teacher/marks', [
            'student_id' => $student->id, 'q1' => 80, 'q2' => '', 'q3' => '',
        ])->assertRedirect();

        $row = TeacherStudentMark::where('student_id', $student->id)->firstOrFail();
        $this->assertSame(80, (int) $row->q1);
        $this->assertNull($row->q2);
        $this->assertNull($row->q3);
        $this->assertSame([2, 3], $row->pendingQuestions());
        $this->assertFalse($row->isComplete());

        // Web form: explicit zeros are stored as awarded zero.
        $this->actingAs($this->teacher1)->post('/teacher/marks', [
            'student_id' => $student->id, 'q1' => 0, 'q2' => 0, 'q3' => 0,
        ])->assertRedirect();

        $row->refresh();
        $this->assertSame(0, (int) $row->q1);
        $this->assertTrue($row->isComplete());
        $this->assertSame([], $row->pendingQuestions());
    }

    public function test_api_partial_update_blanks_and_preserves_correctly(): void
    {
        $student = $this->makeStudent();
        $this->assign($this->teacher1, $student);
        $row = $this->mark($this->teacher1, $student, 80, 90, 100);

        Sanctum::actingAs($this->teacher1);

        // Absent keys leave stored values untouched.
        $this->putJson('/api/teacher-student-marks/' . $row->id, ['q1' => 70])->assertOk();
        $row->refresh();
        $this->assertSame([70, 90, 100], [(int) $row->q1, (int) $row->q2, (int) $row->q3]);

        // Present-but-null clears the question back to unassessed.
        $this->putJson('/api/teacher-student-marks/' . $row->id, ['q2' => null])->assertOk();
        $row->refresh();
        $this->assertNull($row->q2);
        $this->assertSame([2], $row->pendingQuestions());
        $this->assertSame(170, (int) $row->total);
    }

    public function test_teacher_cannot_mark_unassigned_student(): void
    {
        $student = $this->makeStudent();
        $this->assign($this->teacher1, $student);

        // Teacher 2 is not assigned to this student.
        Sanctum::actingAs($this->teacher2);
        $this->postJson('/api/teacher-student-marks', [
            'student_id' => $student->id, 'q1' => 50, 'q2' => 50, 'q3' => 50,
        ])->assertForbidden();
        $this->assertSame(0, TeacherStudentMark::where('student_id', $student->id)->count());

        // Web path is rejected with errors too (no silent write).
        $this->actingAs($this->teacher2)->post('/teacher/marks', [
            'student_id' => $student->id, 'q1' => 50, 'q2' => 50, 'q3' => 50,
        ])->assertSessionHasErrors();
        $this->assertSame(0, TeacherStudentMark::where('student_id', $student->id)->count());
    }

    public function test_multiple_assessor_rule_requires_all_assigned_complete(): void
    {
        $scholarship = $this->makeScholarship();
        $student = $this->makeStudent();
        $application = $this->applyApproved($student, $scholarship);
        $this->assign($this->teacher1, $student);
        $this->assign($this->teacher2, $student);

        // Teacher 1 complete, teacher 2 has not assessed at all.
        $this->mark($this->teacher1, $student, 90, 90, 90);
        $data = $this->calcFor($scholarship, $application);
        $this->assertSame('incomplete', $data['assessment_status']);
        $this->assertSame('awaiting_assessor', $data['assessment_details']['interview_reason']);
        $this->assertSame(2, $data['assessment_details']['expected_assessors']);
        $this->assertSame(1, $data['assessment_details']['complete_assessors']);

        // Teacher 2 partial: still incomplete (and partial never averaged).
        $this->mark($this->teacher2, $student, 60, null, null);
        $data2 = $this->calcFor($scholarship, $application);
        $this->assertSame('incomplete', $data2['assessment_status']);
        $this->assertSame('incomplete_questions', $data2['assessment_details']['interview_reason']);

        // Both complete: mean of 90% and 60% = 75% interview.
        TeacherStudentMark::where('teacher_id', $this->teacher2->id)->update(['q2' => 60, 'q3' => 60, 'total' => 180]);
        $data3 = $this->calcFor($scholarship, $application);
        $this->assertSame('complete', $data3['assessment_status']);
        $this->assertEqualsWithDelta(75.00, (float) $data3['interview_percentage'], 0.001);
        $this->assertEqualsWithDelta(81.00, (float) $data3['final_merit_score'], 0.001); // 51 + 30
    }

    // ------------------------------------------------------------------
    // Calculation/ranking regression + snapshot integrity
    // ------------------------------------------------------------------

    public function test_weighted_calculation_and_tie_ranking_unchanged(): void
    {
        $scholarship = $this->makeScholarship();
        $s1 = $this->makeStudent(['cgpa' => 3.40]);
        $a1 = $this->applyApproved($s1, $scholarship);
        $this->mark($this->teacher1, $s1, 90, 90, 90); // 85 acad, 90 int => 87.00

        $s2 = $this->makeStudent(['cgpa' => 3.40]);
        $a2 = $this->applyApproved($s2, $scholarship);
        $this->mark($this->teacher1, $s2, 90, 90, 90); // identical => shared rank

        $list = $this->service()->generate($scholarship, $this->admin);
        $e1 = $this->entryFor($list, $a1);
        $e2 = $this->entryFor($list, $a2);

        $this->assertEqualsWithDelta(87.00, (float) $e1->final_merit_score, 0.001);
        $this->assertSame(1, $e1->merit_rank);
        $this->assertSame(1, $e2->merit_rank);
        $this->assertNotNull($e1->tie_group);
    }

    public function test_published_snapshot_unchanged_and_new_version_preserves_history(): void
    {
        $scholarship = $this->makeScholarship();
        $student = $this->makeStudent();
        $application = $this->applyApproved($student, $scholarship);
        $row = $this->mark($this->teacher1, $student, 90, 90, 90);

        $v1 = $this->service()->generate($scholarship, $this->admin);
        $this->service()->recordDecision($this->entryFor($v1, $application), 'selected', null, $this->admin);
        $this->service()->submitForReview($v1, $this->admin);
        $this->service()->approve($v1->fresh(), $this->admin);
        $this->service()->publish($v1->fresh(), $this->admin);

        $entryV1 = $this->entryFor($v1, $application);
        $this->assertEqualsWithDelta(87.00, (float) $entryV1->final_merit_score, 0.001);

        // Later edits to source marks never rewrite the published snapshot.
        $row->update(['q1' => null, 'q2' => null, 'q3' => null, 'total' => 0]);
        $entryV1->refresh();
        $this->assertEqualsWithDelta(87.00, (float) $entryV1->final_merit_score, 0.001);
        $this->assertSame('published', $v1->fresh()->status);

        // A fresh generation supersedes nothing published but forms v2 from
        // current (now incomplete) data; v1 + its audits stay intact.
        $v2 = $this->service()->generate($scholarship, $this->admin);
        $this->assertSame(2, $v2->version);
        $this->assertSame('published', $v1->fresh()->status);
        $this->assertSame('incomplete', $this->entryFor($v2, $application)->assessment_status);
        $this->assertDatabaseHas('scholarship_selection_audits', ['merit_list_id' => $v1->id, 'action' => 'merit_published']);
        $this->assertDatabaseHas('scholarship_selection_audits', ['merit_list_id' => $v2->id, 'action' => 'merit_generated']);
    }

    // ------------------------------------------------------------------
    // Authorization / isolation
    // ------------------------------------------------------------------

    public function test_uni_admin_cannot_access_other_university_assessments(): void
    {
        $scholarship = $this->makeScholarship();
        $student = $this->makeStudent();
        $application = $this->applyApproved($student, $scholarship);
        $this->mark($this->teacher1, $student, 90, null, null);
        $list = $this->service()->generate($scholarship, $this->admin);

        $this->actingAs($this->uniAdminB)->get("/university-admin/merit-lists/{$list->id}")->assertNotFound();
        $this->actingAs($this->uniAdminA)->get("/university-admin/merit-lists/{$list->id}")
            ->assertOk()
            ->assertSee('pending Q2, Q3');

        Sanctum::actingAs($this->uniAdminB);
        $this->getJson("/api/merit-lists/{$list->id}")->assertNotFound();
        $this->postJson("/api/scholarships/{$scholarship->id}/merit-lists/generate")->assertNotFound();
    }

    public function test_student_cannot_access_others_assessment_or_unpublished_results(): void
    {
        $scholarship = $this->makeScholarship();
        $s1 = $this->makeStudent();
        $a1 = $this->applyApproved($s1, $scholarship);
        $this->mark($this->teacher1, $s1, 90, 90, 90);
        $s2 = $this->makeStudent();
        $a2 = $this->applyApproved($s2, $scholarship);
        $this->mark($this->teacher1, $s2, 60, 60, 60);

        $list = $this->service()->generate($scholarship, $this->admin);

        // Management endpoints are closed to students entirely.
        Sanctum::actingAs($s1);
        $this->getJson("/api/merit-lists/{$list->id}")->assertForbidden();
        $this->getJson('/api/merit/my-results')->assertOk()->assertJsonCount(0, 'data');

        $this->service()->submitForReview($list, $this->admin);
        $this->service()->approve($list->fresh(), $this->admin);
        $this->service()->publish($list->fresh(), $this->admin);

        // After publication each student sees exactly their own result.
        Sanctum::actingAs($s2);
        $this->getJson('/api/merit/my-results')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.merit_rank', 2);
    }

    public function test_teacher_form_and_total_marks_show_completeness(): void
    {
        $student = $this->makeStudent();
        $this->assign($this->teacher1, $student);
        $this->mark($this->teacher1, $student, 80, null, null);

        $this->actingAs($this->teacher1)->get("/teacher/marks/create/{$student->id}")
            ->assertOk()
            ->assertSee('Assessment incomplete')
            ->assertSee('pending: Q2, Q3');

        $this->actingAs($this->teacher1)->get('/teacher/total-marks')
            ->assertOk()
            ->assertSee('In Progress (1/3)');
    }
}
