<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\ApprovedStudent;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritEntry;
use App\Models\ScholarshipMeritList;
use App\Models\ScholarshipSelectionAudit;
use App\Models\ScholarshipSelectionDecision;
use App\Models\StudentProfile;
use App\Models\TeacherStudentMark;
use App\Models\University;
use App\Models\User;
use App\Services\ScholarshipMeritService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase4ScholarshipSelectionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdminA;
    private User $uniAdminB;
    private User $teacher;
    private array $a;
    private array $b;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = $this->makeHierarchy('AUA4', 'University A');
        $this->b = $this->makeHierarchy('BUB4', 'University B');

        $this->admin = User::create([
            'name' => 'Central Admin', 'email' => 'admin@p4.test',
            'password' => Hash::make('password123'), 'role' => 'admin',
        ]);
        $this->uniAdminA = User::create([
            'name' => 'Admin A', 'email' => 'a@p4.test',
            'password' => Hash::make('password123'), 'role' => 'university_admin',
            'university_id' => $this->a['university']->id,
        ]);
        $this->uniAdminB = User::create([
            'name' => 'Admin B', 'email' => 'b@p4.test',
            'password' => Hash::make('password123'), 'role' => 'university_admin',
            'university_id' => $this->b['university']->id,
        ]);
        $this->teacher = User::create([
            'name' => 'Teacher', 'email' => 'teacher@p4.test',
            'password' => Hash::make('password123'), 'role' => 'teacher',
        ]);
    }

    private function makeHierarchy(string $code, string $name): array
    {
        $university = University::create(['name' => $name, 'code' => $code, 'type' => 'public', 'status' => 'active']);
        $session = AcademicSession::create(['university_id' => $university->id, 'name' => 'Fall 2026', 'academic_year' => '2026-27', 'application_status' => 'open', 'session_status' => 'active']);

        return compact('university', 'session');
    }

    private function makeScholarship(array $overrides = []): Scholarship
    {
        $this->seq++;

        return Scholarship::create(array_merge([
            'name' => 'Scholarship P4-' . $this->seq,
            'scholarship_code' => 'P4-' . $this->seq,
            'status' => 'published',
            'eligibility_strict' => true,
            'university_id' => $this->a['university']->id,
            'academic_session_id' => $this->a['session']->id,
            'available_seats' => 2,
        ], $overrides));
    }

    /**
     * Create a student with profile + application (+ optional marks).
     * @return array{0: User, 1: StudentProfile, 2: Application}
     */
    private function makeCandidate(Scholarship $scholarship, ?array $marks = [90, 90, 90], array $profileOverrides = [], string $status = 'Approved'): array
    {
        $this->seq++;
        $user = User::create([
            'name' => 'Candidate ' . $this->seq, 'email' => "candidate{$this->seq}@p4.test",
            'password' => Hash::make('password123'), 'role' => 'student',
            'university_id' => $this->a['university']->id,
        ]);
        $profile = StudentProfile::create(array_merge(['verification_status' => 'approved', 
            'user_id' => $user->id,
            'father_income' => 500000,
            'cgpa' => 3.40,
            'semester' => 3,
            'age' => 20,
            'university_id' => $this->a['university']->id,
            'academic_session_id' => $this->a['session']->id,
        ], $profileOverrides));

        $application = Application::create([
            'student_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'status' => $status,
        ]);

        if ($status === 'Approved') {
            ApprovedStudent::create([
                'application_id' => $application->id,
                'student_id' => $user->id,
                'scholarship_id' => $scholarship->id,
            ]);
        }

        if ($marks !== null) {
            TeacherStudentMark::create([
                'teacher_id' => $this->teacher->id,
                'student_id' => $user->id,
                'q1' => $marks[0], 'q2' => $marks[1], 'q3' => $marks[2],
                'total' => array_sum($marks),
            ]);
        }

        return [$user, $profile, $application];
    }

    private function entryFor(ScholarshipMeritList $list, Application $application): ScholarshipMeritEntry
    {
        return ScholarshipMeritEntry::where('merit_list_id', $list->id)
            ->where('application_id', $application->id)
            ->firstOrFail();
    }

    private function service(): ScholarshipMeritService
    {
        return app(ScholarshipMeritService::class);
    }

    // ------------------------------------------------------------------
    // Merit calculation
    // ------------------------------------------------------------------

    public function test_merit_calculation_60_40_matches_documented_example(): void
    {
        $scholarship = $this->makeScholarship();
        // cgpa 3.40 / 4.00 = 85% academic; marks 90/100 x3 = 90% interview.
        [, , $application] = $this->makeCandidate($scholarship, [90, 90, 90], ['cgpa' => 3.40]);

        $data = $this->service()->calculateForApplication($application, $this->service()->scoringConfig($scholarship));

        $this->assertSame('complete', $data['assessment_status']);
        $this->assertEqualsWithDelta(85.00, (float) $data['academic_percentage'], 0.001);
        $this->assertEqualsWithDelta(90.00, (float) $data['interview_percentage'], 0.001);
        $this->assertEqualsWithDelta(51.00, (float) $data['academic_contribution'], 0.001);
        $this->assertEqualsWithDelta(36.00, (float) $data['interview_contribution'], 0.001);
        $this->assertEqualsWithDelta(87.00, (float) $data['final_merit_score'], 0.001);
    }

    public function test_alternative_weights_and_weight_validation(): void
    {
        $scholarship = $this->makeScholarship(['academic_weight' => 50, 'interview_weight' => 50]);
        [, , $application] = $this->makeCandidate($scholarship, [90, 90, 90], ['cgpa' => 3.40]);

        $data = $this->service()->calculateForApplication($application, $this->service()->scoringConfig($scholarship));
        $this->assertEqualsWithDelta(87.50, (float) $data['final_merit_score'], 0.001);

        // Weights must total exactly 100 (scholarship update + settings API).
        Sanctum::actingAs($this->admin);
        $this->putJson('/api/scholarships/' . $scholarship->id, ['academic_weight' => 70, 'interview_weight' => 20])
            ->assertStatus(422)->assertJsonValidationErrors('academic_weight');

        $this->putJson('/api/scholarships/' . $scholarship->id . '/merit-settings', ['academic_weight' => 70, 'interview_weight' => 20])
            ->assertStatus(422)->assertJsonValidationErrors('academic_weight');
        $this->putJson('/api/scholarships/' . $scholarship->id . '/merit-settings', ['academic_weight' => 70, 'interview_weight' => 30])
            ->assertOk()->assertJsonPath('data.academic_weight', 70);
    }

    public function test_missing_and_invalid_scores_are_not_ranked(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 10]);
        // Missing interview marks.
        [, , $noMarks] = $this->makeCandidate($scholarship, null);
        // Missing CGPA.
        [, , $noCgpa] = $this->makeCandidate($scholarship, [90, 90, 90], ['cgpa' => null]);
        // CGPA above the declared scale maximum => invalid.
        [, , $invalid] = $this->makeCandidate($scholarship, [90, 90, 90], ['cgpa' => 4.50]);
        // Complete candidate.
        [, , $complete] = $this->makeCandidate($scholarship, [90, 90, 90]);

        $list = $this->service()->generate($scholarship, $this->admin);

        $this->assertSame(4, $list->total_candidates);
        $this->assertSame(1, $list->ranked_candidates);
        $this->assertSame('incomplete', $this->entryFor($list, $noMarks)->assessment_status);
        $this->assertNull($this->entryFor($list, $noMarks)->merit_rank);
        $this->assertSame('incomplete', $this->entryFor($list, $noCgpa)->assessment_status);
        $this->assertSame('invalid', $this->entryFor($list, $invalid)->assessment_status);
        $this->assertSame(1, $this->entryFor($list, $complete)->merit_rank);
    }

    public function test_interview_and_percentage_method_normalization(): void
    {
        // Custom interview maximum: 9/10 per question = 90%.
        $customMax = $this->makeScholarship(['interview_max_per_question' => 10, 'available_seats' => 5]);
        [, , $app1] = $this->makeCandidate($customMax, [9, 9, 9]);
        $data = $this->service()->calculateForApplication($app1, $this->service()->scoringConfig($customMax));
        $this->assertEqualsWithDelta(90.00, (float) $data['interview_percentage'], 0.001);

        // Percentage method uses academic_percentage directly, ignoring CGPA.
        $percentage = $this->makeScholarship(['academic_scoring_method' => 'percentage', 'available_seats' => 5]);
        [, , $app2] = $this->makeCandidate($percentage, [90, 90, 90], ['cgpa' => null, 'academic_percentage' => 85]);
        $data2 = $this->service()->calculateForApplication($app2, $this->service()->scoringConfig($percentage));
        $this->assertSame('complete', $data2['assessment_status']);
        $this->assertEqualsWithDelta(85.00, (float) $data2['academic_percentage'], 0.001);

        // Same profile under cgpa_linear without CGPA is incomplete (no silent mixing).
        $linear = $this->makeScholarship(['available_seats' => 5]);
        [, , $app3] = $this->makeCandidate($linear, [90, 90, 90], ['cgpa' => null, 'academic_percentage' => 85]);
        $data3 = $this->service()->calculateForApplication($app3, $this->service()->scoringConfig($linear));
        $this->assertSame('incomplete', $data3['assessment_status']);
    }

    public function test_ranking_tie_breaking_and_equal_ranks(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 10]);
        // Same final 88.00, different components: higher academic wins tie-break.
        [, , $a] = $this->makeCandidate($scholarship, [100, 100, 100], ['cgpa' => 3.20]); // 80% acad, 100% int => 88
        [, , $b] = $this->makeCandidate($scholarship, [85, 85, 85], ['cgpa' => 3.60]);    // 90% acad, 85% int => 88
        // Identical pair => shared rank.
        [, , $c] = $this->makeCandidate($scholarship, [90, 90, 90], ['cgpa' => 3.40]);    // 87
        [, , $d] = $this->makeCandidate($scholarship, [90, 90, 90], ['cgpa' => 3.40]);    // 87

        $list = $this->service()->generate($scholarship, $this->admin);

        $this->assertSame(1, $this->entryFor($list, $b)->merit_rank);
        $this->assertSame(2, $this->entryFor($list, $a)->merit_rank);
        $this->assertSame(3, $this->entryFor($list, $c)->merit_rank);
        $this->assertSame(3, $this->entryFor($list, $d)->merit_rank);
        $this->assertNotNull($this->entryFor($list, $c)->tie_group);
        $this->assertSame($this->entryFor($list, $c)->tie_group, $this->entryFor($list, $d)->tie_group);
        $this->assertNull($this->entryFor($list, $b)->tie_group);
    }

    // ------------------------------------------------------------------
    // Generation, versioning, snapshots
    // ------------------------------------------------------------------

    public function test_generation_uses_approved_applications_only_and_is_not_duplicated(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 5]);
        $this->makeCandidate($scholarship, [90, 90, 90]);
        $this->makeCandidate($scholarship, [90, 90, 90], [], 'Pending');

        $v1 = $this->service()->generate($scholarship, $this->admin);
        $this->assertSame(1, $v1->total_candidates);
        $this->assertSame(1, ScholarshipMeritEntry::where('merit_list_id', $v1->id)->count());

        $v2 = $this->service()->generate($scholarship, $this->admin);
        $this->assertSame(2, $v2->version);
        $this->assertSame('superseded', $v1->fresh()->status);
        $this->assertSame(1, ScholarshipMeritEntry::where('merit_list_id', $v2->id)->count());
        $this->assertDatabaseHas('scholarship_merit_lists', ['id' => $v2->id, 'scholarship_id' => $scholarship->id, 'version' => 2]);
    }

    public function test_snapshot_preserved_after_source_data_changes(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 5]);
        [$user, $profile, $application] = $this->makeCandidate($scholarship, [90, 90, 90], ['cgpa' => 3.40]);

        $v1 = $this->service()->generate($scholarship, $this->admin);
        $entryV1 = $this->entryFor($v1, $application);
        $this->assertEqualsWithDelta(87.00, (float) $entryV1->final_merit_score, 0.001);

        // Change source marks + CGPA + scholarship weights afterwards.
        TeacherStudentMark::where('student_id', $user->id)->update(['q1' => 0, 'q2' => 0, 'q3' => 0, 'total' => 0]);
        $profile->update(['cgpa' => 2.00]);
        $scholarship->update(['academic_weight' => 50, 'interview_weight' => 50]);

        $entryV1->refresh();
        $this->assertEqualsWithDelta(87.00, (float) $entryV1->final_merit_score, 0.001);
        $this->assertSame(60, $v1->fresh()->scoring_configuration_snapshot['academic_weight']);

        $v2 = $this->service()->generate($scholarship, $this->admin);
        $this->assertEqualsWithDelta(25.00, (float) $this->entryFor($v2, $application)->final_merit_score, 0.001);
    }

    // ------------------------------------------------------------------
    // Workflow statuses & publication
    // ------------------------------------------------------------------

    public function test_workflow_statuses_and_publication_restrictions(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 5]);
        [$student, , $application] = $this->makeCandidate($scholarship);

        $list = $this->service()->generate($scholarship, $this->admin);
        $entry = $this->entryFor($list, $application);

        // Cannot publish or approve before review.
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-lists/{$list->id}/publish")->assertStatus(422);
        $this->postJson("/api/merit-lists/{$list->id}/approve")->assertStatus(422);

        $this->postJson("/api/merit-lists/{$list->id}/submit-review")->assertOk();
        $this->assertSame('under_review', $list->fresh()->status);

        // University admin cannot approve or publish (403 role-level).
        Sanctum::actingAs($this->uniAdminA);
        $this->postJson("/api/merit-lists/{$list->id}/approve")->assertForbidden();
        $this->postJson("/api/merit-lists/{$list->id}/publish")->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-lists/{$list->id}/approve")->assertOk();
        $this->assertSame('approved', $list->fresh()->status);

        // Student sees nothing before publication.
        Sanctum::actingAs($student);
        $this->getJson('/api/merit/my-results')->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-lists/{$list->id}/publish")->assertOk();
        $this->assertSame('published', $list->fresh()->status);

        // Student now sees only their own published result.
        Sanctum::actingAs($student);
        $this->getJson('/api/merit/my-results')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.scholarship', $scholarship->name)
            ->assertJsonPath('data.0.merit_rank', 1);
    }

    // ------------------------------------------------------------------
    // Seats, decisions, waiting list
    // ------------------------------------------------------------------

    public function test_seat_allocation_limits_and_waiting_list_consumes_no_seat(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 1]);
        [, , $app1] = $this->makeCandidate($scholarship, [100, 100, 100]);
        [, , $app2] = $this->makeCandidate($scholarship, [90, 90, 90]);
        [, , $app3] = $this->makeCandidate($scholarship, [80, 80, 80]);

        $list = $this->service()->generate($scholarship, $this->admin);
        $e1 = $this->entryFor($list, $app1);
        $e2 = $this->entryFor($list, $app2);
        $e3 = $this->entryFor($list, $app3);

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'selected'])->assertCreated();
        // Second final selection exceeds the single seat.
        $this->postJson("/api/merit-entries/{$e2->id}/decision", ['decision' => 'selected'])->assertStatus(422);

        $this->postJson("/api/merit-entries/{$e2->id}/decision", ['decision' => 'waiting_list'])->assertCreated();
        $this->postJson("/api/merit-entries/{$e3->id}/decision", ['decision' => 'not_selected'])->assertCreated();

        $this->assertSame(1, $scholarship->fresh()->selectedSeatsCount());
        $this->assertSame(0, $scholarship->fresh()->remainingSeats());
    }

    public function test_recommendations_pending_until_approval_and_approval_seat_check(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 1]);
        [, , $app1] = $this->makeCandidate($scholarship, [100, 100, 100]);
        [, , $app2] = $this->makeCandidate($scholarship, [90, 90, 90]);

        $list = $this->service()->generate($scholarship, $this->admin);
        $this->service()->submitForReview($list, $this->uniAdminA);
        $e1 = $this->entryFor($list, $app1);
        $e2 = $this->entryFor($list, $app2);

        // University-admin recommendations are pending and consume no seat.
        Sanctum::actingAs($this->uniAdminA);
        $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'selected'])
            ->assertCreated()->assertJsonPath('data.committee_approval_status', 'pending');
        $this->assertSame(0, $scholarship->fresh()->selectedSeatsCount());
        $this->postJson("/api/merit-entries/{$e2->id}/decision", ['decision' => 'selected'])->assertCreated();

        // Approval must fail: 2 pending selections > 1 seat.
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-lists/{$list->id}/approve")->assertStatus(422);
        $this->assertSame('under_review', $list->fresh()->status);
        $this->assertSame('pending', $e1->currentDecision->committee_approval_status);

        // Central admin changes rank-2 to waiting list (final), then approval succeeds.
        $this->postJson("/api/merit-entries/{$e2->id}/decision", ['decision' => 'waiting_list'])->assertCreated();
        $this->postJson("/api/merit-lists/{$list->id}/approve")->assertOk();
        $this->assertSame('final', $e1->currentDecision->fresh()->committee_approval_status);
        $this->assertSame(1, $scholarship->fresh()->selectedSeatsCount());
    }

    public function test_waiting_list_promotion_after_disqualification(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 1]);
        [, , $app1] = $this->makeCandidate($scholarship, [100, 100, 100]);
        [, , $app2] = $this->makeCandidate($scholarship, [90, 90, 90]);

        $list = $this->service()->generate($scholarship, $this->admin);
        $e1 = $this->entryFor($list, $app1);
        $e2 = $this->entryFor($list, $app2);
        $rankScoreBefore = (float) $e2->final_merit_score;

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'selected'])->assertCreated();
        $this->postJson("/api/merit-entries/{$e2->id}/decision", ['decision' => 'waiting_list'])->assertCreated();

        // Promotion is impossible while the seat is taken.
        $this->postJson("/api/merit-entries/{$e2->id}/promote", ['reason' => 'Seat freed'])->assertStatus(422);

        $this->service()->submitForReview($list->fresh(), $this->admin);
        $this->service()->approve($list->fresh(), $this->admin);
        $this->service()->publish($list->fresh(), $this->admin);

        // Disqualification requires a reason and frees the seat.
        $this->postJson("/api/merit-entries/{$e1->id}/disqualify", [])->assertStatus(422);
        $this->postJson("/api/merit-entries/{$e1->id}/disqualify", ['reason' => 'Fake documents'])->assertCreated();
        $this->assertSame(0, $scholarship->fresh()->selectedSeatsCount());

        // Promotion requires a reason.
        $this->postJson("/api/merit-entries/{$e2->id}/promote", [])->assertStatus(422);
        $this->postJson("/api/merit-entries/{$e2->id}/promote", ['reason' => 'Top candidate withdrew'])->assertCreated();

        $e2->refresh();
        $this->assertSame('selected', $e2->currentDecision->decision);
        $this->assertEqualsWithDelta($rankScoreBefore, (float) $e2->final_merit_score, 0.001);
        $this->assertSame(1, $scholarship->fresh()->selectedSeatsCount());

        // Waiting-list order by rank + full audit trail preserved.
        $this->assertDatabaseHas('scholarship_selection_audits', ['merit_list_id' => $list->id, 'action' => 'waiting_list_promoted']);
        $this->assertDatabaseHas('scholarship_selection_audits', ['merit_list_id' => $list->id, 'action' => 'candidate_disqualified']);
        $this->assertSame(2, ScholarshipSelectionDecision::where('merit_entry_id', $e2->id)->count()); // waiting_list, then promoted selected
    }

    public function test_decision_history_append_only_and_duplicate_prevention(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 5]);
        [, , $app1] = $this->makeCandidate($scholarship);
        $list = $this->service()->generate($scholarship, $this->admin);
        $e1 = $this->entryFor($list, $app1);

        Sanctum::actingAs($this->admin);
        $first = $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'waiting_list'])->assertCreated();
        $second = $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'waiting_list'])->assertCreated();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, ScholarshipSelectionDecision::where('merit_entry_id', $e1->id)->count());

        $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'selected', 'reason' => 'Changed'])->assertCreated();
        $this->assertSame(2, ScholarshipSelectionDecision::where('merit_entry_id', $e1->id)->count());
        $this->assertSame(1, ScholarshipSelectionDecision::where('merit_entry_id', $e1->id)->where('is_current', true)->count());
        $this->assertSame('selected', $e1->currentDecision->decision);
    }

    public function test_incomplete_candidate_cannot_be_selected_or_waitlisted(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 5]);
        [, , $app1] = $this->makeCandidate($scholarship, null);
        $list = $this->service()->generate($scholarship, $this->admin);
        $e1 = $this->entryFor($list, $app1);

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'selected'])->assertStatus(422);
        $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'waiting_list'])->assertStatus(422);
        $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'not_selected'])->assertCreated();
    }

    public function test_seat_reduction_guard_and_unlimited_policy(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 2]);
        [, , $app1] = $this->makeCandidate($scholarship);
        $list = $this->service()->generate($scholarship, $this->admin);
        $this->service()->recordDecision($this->entryFor($list, $app1), 'selected', null, $this->admin);

        Sanctum::actingAs($this->admin);
        // Reducing below already-selected count is rejected.
        $this->putJson('/api/scholarships/' . $scholarship->id, ['available_seats' => 0])
            ->assertStatus(422)->assertJsonValidationErrors('available_seats');
        $this->putJson('/api/scholarships/' . $scholarship->id, ['available_seats' => 1])->assertOk();

        // Null seats = unlimited (documented policy): many selections allowed.
        $unlimited = $this->makeScholarship(['available_seats' => null]);
        [, , $u1] = $this->makeCandidate($unlimited);
        [, , $u2] = $this->makeCandidate($unlimited);
        [, , $u3] = $this->makeCandidate($unlimited);
        $listU = $this->service()->generate($unlimited, $this->admin);
        foreach ([$u1, $u2, $u3] as $app) {
            $this->postJson("/api/merit-entries/" . $this->entryFor($listU, $app)->id . "/decision", ['decision' => 'selected'])->assertCreated();
        }
        $this->assertSame(3, $unlimited->fresh()->selectedSeatsCount());
        $this->assertNull($unlimited->fresh()->remainingSeats());
    }

    // ------------------------------------------------------------------
    // Authorization & isolation
    // ------------------------------------------------------------------

    public function test_cross_university_isolation_and_role_restrictions(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 5]);
        [, , $app1] = $this->makeCandidate($scholarship);
        $list = $this->service()->generate($scholarship, $this->admin);
        $e1 = $this->entryFor($list, $app1);

        // University admin A: own university OK.
        Sanctum::actingAs($this->uniAdminA);
        $this->getJson("/api/merit-lists/{$list->id}")->assertOk();

        // University admin B: everything cross-university is 404.
        Sanctum::actingAs($this->uniAdminB);
        $this->getJson("/api/merit-lists/{$list->id}")->assertNotFound();
        $this->getJson("/api/merit-lists/{$list->id}/audits")->assertNotFound();
        $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'selected'])->assertNotFound();
        $this->postJson("/api/merit-entries/{$e1->id}/promote", ['reason' => 'x'])->assertNotFound();
        $this->postJson("/api/scholarships/{$scholarship->id}/merit-lists/generate")->assertNotFound();
        $this->getJson('/api/merit-lists')->assertOk()->assertJsonMissing(['id' => $list->id]);
        // Approve is a central-only role operation => 403.
        $this->postJson("/api/merit-lists/{$list->id}/approve")->assertForbidden();

        // Web: university admin B gets 404 on A's list page.
        $this->actingAs($this->uniAdminB)->get("/university-admin/merit-lists/{$list->id}")->assertNotFound();
        $this->actingAs($this->uniAdminB)
            ->post("/university-admin/merit-lists/generate", ['scholarship_id' => $scholarship->id])
            ->assertNotFound();

        // Teacher cannot finalize or generate (403).
        Sanctum::actingAs($this->teacher);
        $this->getJson('/api/merit-lists')->assertForbidden();
        $this->postJson("/api/merit-entries/{$e1->id}/decision", ['decision' => 'selected'])->assertForbidden();
        $this->postJson("/api/scholarships/{$scholarship->id}/merit-lists/generate")->assertForbidden();
    }

    public function test_student_sees_only_own_published_result_via_web_and_api(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 5]);
        [$s1, , $app1] = $this->makeCandidate($scholarship, [100, 100, 100]);
        [$s2, , $app2] = $this->makeCandidate($scholarship, [50, 50, 50]);

        $list = $this->service()->generate($scholarship, $this->admin);
        $this->service()->recordDecision($this->entryFor($list, $app1), 'selected', null, $this->admin);
        $this->service()->submitForReview($list, $this->admin);
        $this->service()->approve($list->fresh(), $this->admin);

        // Before publication: web page shows the empty state, no other student data.
        $this->actingAs($s1)->get(route('student.merit.index'))
            ->assertOk()->assertSee('No published results yet')
            ->assertDontSee($s2->name)->assertDontSee($s2->email);

        $this->service()->publish($list->fresh(), $this->admin);

        $this->actingAs($s2)->get(route('student.merit.index'))
            ->assertOk()
            ->assertSee($scholarship->name)
            ->assertDontSee($s1->name)
            ->assertDontSee($s1->email);

        Sanctum::actingAs($s2);
        $this->getJson('/api/merit/my-results')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.merit_rank', 2)
            ->assertJsonMissing(['scholarship' => $s1->name]);
        // Students cannot use management endpoints.
        $this->getJson('/api/merit-lists')->assertForbidden();
    }

    public function test_merit_settings_api_scoping(): void
    {
        $scholarshipB = $this->makeScholarship([
            'university_id' => $this->b['university']->id,
            'academic_session_id' => $this->b['session']->id,
        ]);

        Sanctum::actingAs($this->uniAdminA);
        $this->getJson("/api/scholarships/{$scholarshipB->id}/merit-settings")->assertNotFound();
        $this->putJson("/api/scholarships/{$scholarshipB->id}/merit-settings", ['academic_weight' => 50, 'interview_weight' => 50])
            ->assertNotFound();

        $own = $this->makeScholarship();
        $this->getJson("/api/scholarships/{$own->id}/merit-settings")
            ->assertOk()
            ->assertJsonPath('data.academic_weight', 60)
            ->assertJsonPath('data.interview_weight', 40)
            ->assertJsonPath('data.academic_scoring_method', 'cgpa_linear');
    }

    public function test_web_pages_render_for_authorized_roles(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 5]);
        [, , $app1] = $this->makeCandidate($scholarship);
        $list = $this->service()->generate($scholarship, $this->admin);

        $this->actingAs($this->admin)->get('/admin/merit-lists')->assertOk()->assertSee($scholarship->name);
        $this->actingAs($this->admin)->get("/admin/merit-lists/{$list->id}")->assertOk()->assertSee('Merit List');
        $this->actingAs($this->uniAdminA)->get('/university-admin/merit-lists')->assertOk();
        $this->actingAs($this->uniAdminA)->get("/university-admin/merit-lists/{$list->id}")->assertOk();
        $this->actingAs($this->admin)->get("/admin/scholarships/{$scholarship->id}/edit")->assertOk()->assertSee('Merit Calculation Settings');

        // Audit trail recorded generation.
        $this->assertDatabaseHas('scholarship_selection_audits', [
            'merit_list_id' => $list->id, 'action' => 'merit_generated', 'actor_id' => $this->admin->id,
        ]);
        $this->assertSame($this->a['university']->id, (int) $list->fresh()->university_id);
    }

    public function test_full_web_workflow_generate_to_publish(): void
    {
        $scholarship = $this->makeScholarship(['available_seats' => 1]);
        [, , $app1] = $this->makeCandidate($scholarship, [100, 100, 100]);
        [, , $app2] = $this->makeCandidate($scholarship, [60, 60, 60]);

        // Generate via web form.
        $this->actingAs($this->admin)
            ->post('/admin/merit-lists/generate', ['scholarship_id' => $scholarship->id])
            ->assertRedirect();
        $list = ScholarshipMeritList::where('scholarship_id', $scholarship->id)->latest('id')->firstOrFail();
        $e1 = $this->entryFor($list, $app1);
        $e2 = $this->entryFor($list, $app2);

        // Record decisions via web, submit, approve, publish.
        $this->actingAs($this->admin)->post("/admin/merit-entries/{$e1->id}/decision", ['decision' => 'selected'])->assertRedirect();
        $this->actingAs($this->admin)->post("/admin/merit-entries/{$e2->id}/decision", ['decision' => 'waiting_list'])->assertRedirect();
        $this->actingAs($this->admin)->post("/admin/merit-lists/{$list->id}/submit-review")->assertRedirect();
        $this->actingAs($this->admin)->post("/admin/merit-lists/{$list->id}/approve")->assertRedirect();
        $this->actingAs($this->admin)->post("/admin/merit-lists/{$list->id}/publish")->assertRedirect();

        $this->assertSame('published', $list->fresh()->status);
        $this->assertSame(1, $scholarship->fresh()->selectedSeatsCount());
        $this->actingAs($this->admin)->get("/admin/merit-lists/{$list->id}")
            ->assertOk()->assertSee('Final Selections (seats used)')->assertSee('merit published');
    }
}
