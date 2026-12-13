<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritEntry;
use App\Models\ScholarshipMeritList;
use App\Models\ScholarshipSelectionAudit;
use App\Models\ScholarshipSelectionDecision;
use App\Models\StudentProfile;
use App\Models\TeacherStudentMark;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Scholarship merit calculation, merit-list generation/versioning,
 * selection decisions, seat allocation and audit trail (Phase 4).
 *
 * Scoring methodology (documented, no silent conversions):
 * - academic_scoring_method 'cgpa_linear': academic_percentage =
 *   cgpa / cgpa_scale_max x 100 (linear normalization against the
 *   scholarship's declared CGPA maximum, default 4.00). This is an
 *   explicit institutional setting, not an assumed CGPA->percentage table.
 * - academic_scoring_method 'percentage': uses
 *   student_profiles.academic_percentage (0-100) directly.
 * - Interview: per TeacherStudentMark row, percentage =
 *   (q1+q2+q3) / (3 x interview_max_per_question) x 100. The existing
 *   marking validation allows 0-100 per question, so the default maximum
 *   is 100 (300 total). A student's interview percentage is the mean
 *   across all of their mark rows.
 * - Missing academic/interview data => assessment_status 'incomplete';
 *   out-of-range data => 'invalid'. Only 'complete' entries are ranked.
 * - Final score = academic% x academic_weight/100 + interview% x
 *   interview_weight/100 (2 decimal places).
 * - Ranking is competition ranking ("1224") ordered by final score,
 *   then the configured tie-break (academic %, then interview %).
 *   Candidates equal on all three share a rank; no ID tie-breaker.
 *
 * Seat policy: available_seats null = unlimited; 0 = selection closed.
 * Only current, final 'selected' decisions consume seats.
 */
class ScholarshipMeritService
{
    public function scoringConfig(Scholarship $scholarship): array
    {
        return [
            'academic_weight' => (int) ($scholarship->academic_weight ?? 60),
            'interview_weight' => (int) ($scholarship->interview_weight ?? 40),
            'academic_scoring_method' => $scholarship->academic_scoring_method ?: 'cgpa_linear',
            'cgpa_scale_max' => (float) ($scholarship->cgpa_scale_max ?? 4.00),
            'interview_max_per_question' => (int) ($scholarship->interview_max_per_question ?? 100),
            'tie_breaking_method' => $scholarship->tie_breaking_method ?: 'academic_then_interview',
        ];
    }

    public function assertValidConfig(array $config): void
    {
        $errors = [];
        if ($config['academic_weight'] < 0 || $config['academic_weight'] > 100
            || $config['interview_weight'] < 0 || $config['interview_weight'] > 100
            || $config['academic_weight'] + $config['interview_weight'] !== 100) {
            $errors['academic_weight'] = 'Academic and interview weights must be non-negative and total exactly 100.';
        }
        if (!in_array($config['academic_scoring_method'], Scholarship::ACADEMIC_SCORING_METHODS, true)) {
            $errors['academic_scoring_method'] = 'Unsupported academic scoring method.';
        }
        if ($config['cgpa_scale_max'] <= 0) {
            $errors['cgpa_scale_max'] = 'CGPA scale maximum must be greater than zero.';
        }
        if ($config['interview_max_per_question'] < 1 || $config['interview_max_per_question'] > 100) {
            $errors['interview_max_per_question'] = 'Interview maximum per question must be between 1 and 100.';
        }
        if (!in_array($config['tie_breaking_method'], Scholarship::TIE_BREAKING_METHODS, true)) {
            $errors['tie_breaking_method'] = 'Unsupported tie-breaking method.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @return array{status: string, value: ?float} */
    public function academicPercentage(?StudentProfile $profile, array $config): array
    {
        if (!$profile) {
            return ['status' => 'incomplete', 'value' => null];
        }

        if ($config['academic_scoring_method'] === 'percentage') {
            if ($profile->academic_percentage === null) {
                return ['status' => 'incomplete', 'value' => null];
            }
            $value = (float) $profile->academic_percentage;
            if ($value < 0 || $value > 100) {
                return ['status' => 'invalid', 'value' => null];
            }
            return ['status' => 'complete', 'value' => round($value, 2)];
        }

        // cgpa_linear
        if ($profile->cgpa === null) {
            return ['status' => 'incomplete', 'value' => null];
        }
        $cgpa = (float) $profile->cgpa;
        if ($cgpa < 0 || $cgpa > $config['cgpa_scale_max']) {
            return ['status' => 'invalid', 'value' => null];
        }

        return ['status' => 'complete', 'value' => round($cgpa / $config['cgpa_scale_max'] * 100, 2)];
    }

    /**
     * Interview percentage from teacher mark rows (Phase 4.1 completeness).
     *
     * A question is assessed only when its stored value is non-NULL;
     * an explicitly awarded 0 is a valid assessed mark and never counts
     * as missing.
     *
     * Multiple-assessor rule (explicit): the interview is complete only
     * when EVERY mark row for the student is complete AND every teacher
     * assigned via teacher_student (the expected assessors) has a
     * complete row. Until then the result is 'incomplete' — partial
     * assessments are never averaged in or read as zero. When complete,
     * the percentage is the mean across all rows (Phase 4 behavior).
     * Students with no teacher assignments rely on their mark rows alone.
     *
     * @return array{status: string, value: ?float, reason: ?string, pending_questions: array, expected_assessors: int, complete_assessors: int}
     */
    public function interviewPercentage(int $studentId, array $config, ?iterable $rows = null, ?iterable $expectedTeacherIds = null): array
    {
        $rows = $rows !== null ? collect($rows) : TeacherStudentMark::where('student_id', $studentId)->get();
        $expectedTeacherIds = $expectedTeacherIds !== null
            ? collect($expectedTeacherIds)->map(fn ($id) => (int) $id)->unique()->values()
            : \App\Models\TeacherStudent::where('student_id', $studentId)->pluck('teacher_id')->map(fn ($id) => (int) $id)->unique()->values();

        $result = [
            'status' => 'incomplete',
            'value' => null,
            'reason' => null,
            'pending_questions' => [],
            'expected_assessors' => $expectedTeacherIds->count(),
            'complete_assessors' => 0,
        ];

        if ($rows->isEmpty()) {
            $result['reason'] = 'no_assessment';
            $result['pending_questions'] = [1, 2, 3];
            return $result;
        }

        $maxTotal = 3 * $config['interview_max_per_question'];
        $completeTeacherIds = collect();

        foreach ($rows as $row) {
            foreach (['q1', 'q2', 'q3'] as $field) {
                $value = $row->{$field};
                if ($value !== null && ((int) $value < 0 || (int) $value > $config['interview_max_per_question'])) {
                    $result['status'] = 'invalid';
                    $result['reason'] = 'invalid_score';
                    return $result;
                }
            }
            if ($row->pendingQuestions() === []) {
                $completeTeacherIds->push((int) $row->teacher_id);
            }
        }

        // Questions still pending on at least one row (union across rows).
        $pendingQuestions = [];
        foreach ($rows as $row) {
            $pendingQuestions = array_values(array_unique([...$pendingQuestions, ...$row->pendingQuestions()]));
        }
        sort($pendingQuestions);
        $result['pending_questions'] = $pendingQuestions;
        $result['complete_assessors'] = $completeTeacherIds->unique()->count();

        if ($pendingQuestions !== []) {
            $result['reason'] = 'incomplete_questions';
            return $result;
        }

        if ($expectedTeacherIds->isNotEmpty()) {
            $missing = $expectedTeacherIds->diff($completeTeacherIds->unique());
            if ($missing->isNotEmpty()) {
                $result['reason'] = 'awaiting_assessor';
                return $result;
            }
        }

        $percentages = $rows->map(fn ($row) => ((int) $row->q1 + (int) $row->q2 + (int) $row->q3) / $maxTotal * 100)->all();

        $result['status'] = 'complete';
        $result['value'] = round(array_sum($percentages) / count($percentages), 2);

        return $result;
    }

    /**
     * Full score breakdown for one application without persisting.
     * @return array{assessment_status: string, academic_percentage: ?float, interview_percentage: ?float, academic_contribution: ?float, interview_contribution: ?float, final_merit_score: ?float}
     */
    public function calculateForApplication(Application $application, array $config, ?StudentProfile $profile = null, ?iterable $markRows = null, ?iterable $expectedTeacherIds = null): array
    {
        $profile = $profile ?? StudentProfile::where('user_id', $application->student_id)->first();
        $academic = $this->academicPercentage($profile, $config);
        $interview = $this->interviewPercentage((int) $application->student_id, $config, $markRows, $expectedTeacherIds);

        $status = 'complete';
        if ($academic['status'] === 'invalid' || $interview['status'] === 'invalid') {
            $status = 'invalid';
        } elseif ($academic['status'] !== 'complete' || $interview['status'] !== 'complete') {
            $status = 'incomplete';
        }

        $base = [
            'assessment_status' => $status,
            'academic_percentage' => $academic['status'] === 'complete' ? $academic['value'] : null,
            'interview_percentage' => $interview['status'] === 'complete' ? $interview['value'] : null,
            'academic_contribution' => null,
            'interview_contribution' => null,
            'final_merit_score' => null,
            'assessment_details' => [
                'academic_status' => $academic['status'],
                'interview_status' => $interview['status'],
                'interview_reason' => $interview['reason'],
                'pending_questions' => $interview['pending_questions'],
                'expected_assessors' => $interview['expected_assessors'],
                'complete_assessors' => $interview['complete_assessors'],
            ],
        ];

        if ($status !== 'complete') {
            return $base;
        }

        $base['academic_contribution'] = round($academic['value'] * $config['academic_weight'] / 100, 2);
        $base['interview_contribution'] = round($interview['value'] * $config['interview_weight'] / 100, 2);
        $base['final_merit_score'] = round($base['academic_contribution'] + $base['interview_contribution'], 2);

        return $base;
    }

    /**
     * Generate a new merit-list version for a scholarship from its
     * Approved applications. Previous generated/under_review versions
     * are superseded (preserved); approved/published versions remain.
     */
    /**
     * Generate a merit list. A scholarship shared by several universities
     * gets a separate list per university: only applications submitted
     * through $universityId are ranked, and versions are numbered per
     * (scholarship, university, session). $universityId null is only valid
     * for an unassigned scholarship (legacy behaviour: all applications).
     */
    public function generate(Scholarship $scholarship, User $actor, ?int $universityId = null): ScholarshipMeritList
    {
        $universityId ??= $this->defaultUniversityFor($scholarship);

        return DB::transaction(function () use ($scholarship, $actor, $universityId) {
            $locked = Scholarship::whereKey($scholarship->id)->lockForUpdate()->firstOrFail();
            $config = $this->scoringConfig($locked);
            $this->assertValidConfig($config);

            if ($universityId !== null && !$locked->isAssignedTo($universityId)) {
                throw ValidationException::withMessages(['university_id' => 'This scholarship is not assigned to the selected university.']);
            }

            $sessionId = $locked->academic_session_id ? (int) $locked->academic_session_id : null;
            $version = (int) ScholarshipMeritList::where('scholarship_id', $locked->id)
                ->where('university_id', $universityId)
                ->where('academic_session_id', $sessionId)
                ->max('version') + 1;

            $applications = Application::where('scholarship_id', $locked->id)
                ->when($universityId !== null, fn ($q) => $q->where('university_id', $universityId))
                ->where('status', 'Approved')
                ->orderBy('id')
                ->get();

            $profiles = StudentProfile::whereIn('user_id', $applications->pluck('student_id')->all())
                ->get()->keyBy('user_id');
            $markRows = TeacherStudentMark::whereIn('student_id', $applications->pluck('student_id')->all())
                ->get()->groupBy('student_id');
            $assignments = \App\Models\TeacherStudent::whereIn('student_id', $applications->pluck('student_id')->all())
                ->get()->groupBy('student_id')
                ->map(fn ($group) => $group->pluck('teacher_id')->all());

            $calculated = $applications->map(function (Application $application) use ($config, $profiles, $markRows, $assignments) {
                $data = $this->calculateForApplication(
                    $application,
                    $config,
                    $profiles->get($application->student_id),
                    $markRows->get($application->student_id, collect()),
                    $assignments->get($application->student_id, [])
                );
                return ['application' => $application, 'data' => $data];
            });

            $complete = $calculated->filter(fn ($row) => $row['data']['assessment_status'] === 'complete')
                ->sort(function ($a, $b) {
                    return [$b['data']['final_merit_score'], $b['data']['academic_percentage'], $b['data']['interview_percentage']]
                        <=> [$a['data']['final_merit_score'], $a['data']['academic_percentage'], $a['data']['interview_percentage']];
                })
                ->values();

            // Competition ranking ("1224"): equal score triplets share a rank.
            $ranks = [];
            $entities = [];
            foreach ($complete as $index => $row) {
                $d = $row['data'];
                $key = $d['final_merit_score'] . '|' . $d['academic_percentage'] . '|' . $d['interview_percentage'];
                if (!isset($entities[$key])) {
                    $entities[$key] = ['rank' => $index + 1, 'count' => 0];
                }
                $entities[$key]['count']++;
                $ranks[$row['application']->id] = [
                    'rank' => $entities[$key]['rank'],
                    'tie_group' => $key,
                ];
            }
            foreach ($ranks as $applicationId => $info) {
                if ($entities[$info['tie_group']]['count'] < 2) {
                    $ranks[$applicationId]['tie_group'] = null;
                } else {
                    $ranks[$applicationId]['tie_group'] = 'rank-' . $info['rank'];
                }
            }

            $previousOpen = ScholarshipMeritList::where('scholarship_id', $locked->id)
                ->where('university_id', $universityId)
                ->where('academic_session_id', $sessionId)
                ->whereIn('status', ['draft', 'generated', 'under_review'])
                ->lockForUpdate()
                ->get();

            $list = ScholarshipMeritList::create([
                'scholarship_id' => $locked->id,
                'university_id' => $universityId,
                'academic_session_id' => $sessionId,
                'version' => $version,
                'academic_weight' => $config['academic_weight'],
                'interview_weight' => $config['interview_weight'],
                'scoring_configuration_snapshot' => $config,
                'status' => 'generated',
                'total_candidates' => $applications->count(),
                'ranked_candidates' => $complete->count(),
                'generated_by' => $actor->id,
                'generated_at' => now(),
            ]);

            foreach ($calculated as $row) {
                $info = $ranks[$row['application']->id] ?? null;
                ScholarshipMeritEntry::create([
                    'merit_list_id' => $list->id,
                    'application_id' => $row['application']->id,
                    'student_id' => $row['application']->student_id,
                    'academic_percentage' => $row['data']['academic_percentage'],
                    'interview_percentage' => $row['data']['interview_percentage'],
                    'academic_contribution' => $row['data']['academic_contribution'],
                    'interview_contribution' => $row['data']['interview_contribution'],
                    'final_merit_score' => $row['data']['final_merit_score'],
                    'merit_rank' => $info['rank'] ?? null,
                    'tie_group' => $info['tie_group'] ?? null,
                    'assessment_status' => $row['data']['assessment_status'],
                    'assessment_details' => $row['data']['assessment_details'] ?? null,
                ]);
            }

            foreach ($previousOpen as $old) {
                $oldStatus = $old->status;
                $old->update(['status' => 'superseded']);
                $this->audit($old, null, 'merit_superseded', $actor, ['status' => $oldStatus], ['status' => 'superseded', 'superseded_by_version' => $version]);
            }

            $this->audit($list, null, 'merit_generated', $actor, null, [
                'version' => $version,
                'total_candidates' => $list->total_candidates,
                'ranked_candidates' => $list->ranked_candidates,
                'scoring_configuration' => $config,
            ]);

            return $list;
        });
    }

    public function submitForReview(ScholarshipMeritList $list, User $actor): ScholarshipMeritList
    {
        return $this->transition($list, $actor, 'generated', 'under_review', 'merit_submitted_for_review');
    }

    /**
     * Stage 7: the university admin declares their recommendations for a
     * merit list under review complete. The list stays 'under_review'
     * (the Super Admin still approves); further university-admin
     * recommendation changes are closed. Idempotent errors on repeat.
     */
    public function submitRecommendations(ScholarshipMeritList $list, User $actor): ScholarshipMeritList
    {
        return DB::transaction(function () use ($list, $actor) {
            $locked = ScholarshipMeritList::whereKey($list->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'under_review') {
                throw ValidationException::withMessages(['status' => 'Recommendations can only be submitted while the merit list is under review.']);
            }
            if ($locked->recommendations_submitted_at !== null) {
                throw ValidationException::withMessages(['status' => 'Recommendations for this merit list have already been submitted.']);
            }

            $recommended = ScholarshipSelectionDecision::where('is_current', true)
                ->whereIn('merit_entry_id', ScholarshipMeritEntry::where('merit_list_id', $locked->id)->select('id'))
                ->count();

            $locked->update([
                'recommendations_submitted_by' => $actor->id,
                'recommendations_submitted_at' => now(),
            ]);
            $this->audit($locked, null, 'recommendations_submitted', $actor, null, [
                'recommendations_submitted' => true,
                'decisions_recorded' => $recommended,
            ]);

            return $locked->fresh();
        });
    }

    public function approve(ScholarshipMeritList $list, User $actor): ScholarshipMeritList
    {
        return DB::transaction(function () use ($list, $actor) {
            $list = ScholarshipMeritList::whereKey($list->id)->lockForUpdate()->firstOrFail();
            if ($list->status !== 'under_review') {
                throw ValidationException::withMessages(['status' => 'Only a merit list under review can be approved.']);
            }
            $scholarship = Scholarship::whereKey($list->scholarship_id)->lockForUpdate()->firstOrFail();

            // Finalize all pending current decisions, rechecking seats.
            $pendings = ScholarshipSelectionDecision::where('is_current', true)
                ->where('committee_approval_status', 'pending')
                ->whereIn('merit_entry_id', ScholarshipMeritEntry::where('merit_list_id', $list->id)->select('id'))
                ->lockForUpdate()
                ->get();

            $pendingSelected = $pendings->where('decision', 'selected')->count();
            if ($pendingSelected > 0) {
                $this->assertSeatAvailable($scholarship, $this->finalSelectedCount($scholarship->id, null, $this->listUniversityId($list)) + $pendingSelected, 'selected', $this->listUniversityId($list));
            }

            foreach ($pendings as $decision) {
                $decision->update(['committee_approval_status' => 'final']);
                $entry = ScholarshipMeritEntry::find($decision->merit_entry_id);
                $this->audit($list, $entry, 'selection_finalized', $actor,
                    ['decision' => $decision->decision, 'committee_approval_status' => 'pending'],
                    ['decision' => $decision->decision, 'committee_approval_status' => 'final']);
            }

            $list->update(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now()]);
            $this->audit($list, null, 'merit_approved', $actor, ['status' => 'under_review'], ['status' => 'approved']);

            return $list->fresh();
        });
    }

    public function publish(ScholarshipMeritList $list, User $actor): ScholarshipMeritList
    {
        $list = $this->transition($list, $actor, 'approved', 'published', 'merit_published');
        $list->update(['published_by' => $actor->id, 'published_at' => now()]);

        return $list->fresh();
    }

    /**
     * Record a selection decision for an entry. Append-only: the previous
     * current decision is flagged not-current and preserved in history.
     * Central admins record final decisions; university admins record
     * pending recommendations (finalized when the list is approved).
     */
    public function recordDecision(ScholarshipMeritEntry $entry, string $decision, ?string $reason, User $actor): ScholarshipSelectionDecision
    {
        if (!in_array($decision, ScholarshipSelectionDecision::DECISIONS, true)) {
            throw ValidationException::withMessages(['decision' => 'Invalid selection decision.']);
        }

        return DB::transaction(function () use ($entry, $decision, $reason, $actor) {
            $list = ScholarshipMeritList::whereKey($entry->merit_list_id)->lockForUpdate()->firstOrFail();
            $entry = ScholarshipMeritEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            $scholarship = Scholarship::whereKey($list->scholarship_id)->lockForUpdate()->firstOrFail();

            if ($list->status === 'superseded') {
                throw ValidationException::withMessages(['status' => 'This merit list has been superseded and can no longer be changed.']);
            }
            if ($list->status === 'published') {
                throw ValidationException::withMessages(['status' => 'Published results are immutable. Use disqualification or waiting-list promotion instead.']);
            }

            $approvalStatus = $actor->isAdmin() ? 'final' : 'pending';
            if ($list->status === 'approved' && $approvalStatus !== 'final') {
                throw ValidationException::withMessages(['status' => 'Recommendations are closed once the selection is approved.']);
            }
            if ($approvalStatus === 'pending' && $list->recommendations_submitted_at !== null) {
                throw ValidationException::withMessages(['status' => 'Your recommendations for this merit list were already submitted and can no longer be changed.']);
            }

            if (!$entry->isComplete() && in_array($decision, ['selected', 'waiting_list'], true)) {
                throw ValidationException::withMessages(['decision' => 'Only completely assessed candidates can be selected or waitlisted.']);
            }

            $current = ScholarshipSelectionDecision::where('merit_entry_id', $entry->id)
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            if ($current && $current->decision === $decision && $current->committee_approval_status === $approvalStatus) {
                return $current;
            }

            if ($decision === 'selected' && $approvalStatus === 'final') {
                $excluding = $this->finalSelectedCount($scholarship->id, $entry->id, $this->listUniversityId($list));
                $this->assertSeatAvailable($scholarship, $excluding + 1, 'selected', $this->listUniversityId($list));
            }

            if ($current) {
                $current->update(['is_current' => false]);
            }

            $new = ScholarshipSelectionDecision::create([
                'merit_entry_id' => $entry->id,
                'application_id' => $entry->application_id,
                'scholarship_id' => $scholarship->id,
                'university_id' => $list->university_id,
                'decision' => $decision,
                'decision_reason' => $reason,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'committee_approval_status' => $approvalStatus,
                'is_current' => true,
            ]);

            $this->audit($list, $entry, 'candidate_' . $decision, $actor,
                $current ? ['decision' => $current->decision, 'committee_approval_status' => $current->committee_approval_status] : null,
                ['decision' => $decision, 'committee_approval_status' => $approvalStatus],
                $reason);

            return $new;
        });
    }

    /**
     * Formally disqualify a candidate (frees a seat if selected).
     * Allowed on approved/published lists as the controlled correction path.
     */
    public function disqualify(ScholarshipMeritEntry $entry, string $reason, User $actor): ScholarshipSelectionDecision
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A reason is required to disqualify a candidate.']);
        }

        return DB::transaction(function () use ($entry, $reason, $actor) {
            $list = ScholarshipMeritList::whereKey($entry->merit_list_id)->lockForUpdate()->firstOrFail();
            $entry = ScholarshipMeritEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();

            if ($list->status === 'superseded') {
                throw ValidationException::withMessages(['status' => 'This merit list has been superseded and can no longer be changed.']);
            }

            $current = ScholarshipSelectionDecision::where('merit_entry_id', $entry->id)
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            if ($current) {
                $current->update(['is_current' => false]);
            }

            $new = ScholarshipSelectionDecision::create([
                'merit_entry_id' => $entry->id,
                'application_id' => $entry->application_id,
                'scholarship_id' => $list->scholarship_id,
                'university_id' => $list->university_id,
                'decision' => 'disqualified',
                'decision_reason' => $reason,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'committee_approval_status' => 'final',
                'is_current' => true,
            ]);

            $this->audit($list, $entry, 'candidate_disqualified', $actor,
                $current ? ['decision' => $current->decision, 'committee_approval_status' => $current->committee_approval_status] : null,
                ['decision' => 'disqualified', 'committee_approval_status' => 'final'],
                $reason);

            return $new;
        });
    }

    /**
     * Promote a waiting-list candidate to a final selection. Rechecks seat
     * availability inside the transaction and records the promotion; the
     * original merit score/rank snapshot is never altered.
     */
    public function promote(ScholarshipMeritEntry $entry, string $reason, User $actor): ScholarshipSelectionDecision
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A reason is required to promote a waiting-list candidate.']);
        }

        return DB::transaction(function () use ($entry, $reason, $actor) {
            $list = ScholarshipMeritList::whereKey($entry->merit_list_id)->lockForUpdate()->firstOrFail();
            $entry = ScholarshipMeritEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            $scholarship = Scholarship::whereKey($list->scholarship_id)->lockForUpdate()->firstOrFail();

            if ($list->status === 'superseded') {
                throw ValidationException::withMessages(['status' => 'This merit list has been superseded and can no longer be changed.']);
            }
            if (!in_array($list->status, ['approved', 'published'], true) && !$actor->isAdmin()) {
                throw ValidationException::withMessages(['status' => 'Waiting-list promotion requires an approved or published merit list.']);
            }
            if (!$entry->isComplete()) {
                throw ValidationException::withMessages(['decision' => 'Only completely assessed candidates can be promoted.']);
            }

            $current = ScholarshipSelectionDecision::where('merit_entry_id', $entry->id)
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            if (!$current || $current->decision !== 'waiting_list') {
                throw ValidationException::withMessages(['decision' => 'Only waiting-list candidates can be promoted.']);
            }

            $excluding = $this->finalSelectedCount($scholarship->id, $entry->id, $this->listUniversityId($list));
            $this->assertSeatAvailable($scholarship, $excluding + 1, 'selected', $this->listUniversityId($list));

            $current->update(['is_current' => false]);

            $new = ScholarshipSelectionDecision::create([
                'merit_entry_id' => $entry->id,
                'application_id' => $entry->application_id,
                'scholarship_id' => $scholarship->id,
                'university_id' => $list->university_id,
                'decision' => 'selected',
                'decision_reason' => $reason,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'committee_approval_status' => 'final',
                'is_current' => true,
            ]);

            $this->audit($list, $entry, 'waiting_list_promoted', $actor,
                ['decision' => 'waiting_list', 'committee_approval_status' => $current->committee_approval_status],
                ['decision' => 'selected', 'committee_approval_status' => 'final'],
                $reason);

            return $new;
        });
    }

    /**
     * Universities whose merit list can be generated for this scholarship
     * when none is named: the single assigned university, or null for an
     * unassigned scholarship. A shared scholarship needs an explicit choice.
     */
    public function defaultUniversityFor(Scholarship $scholarship): ?int
    {
        $ids = $scholarship->assignedUniversityIds();
        if (count($ids) > 1) {
            throw ValidationException::withMessages(['university_id' => 'This scholarship is shared by several universities. Choose which university\'s merit list to generate.']);
        }

        return $ids[0] ?? null;
    }

    private function listUniversityId(ScholarshipMeritList $list): ?int
    {
        return $list->university_id ? (int) $list->university_id : null;
    }

    /** Final current selections, per university when one is given. */
    public function finalSelectedCount(int $scholarshipId, ?int $exceptEntryId = null, ?int $universityId = null): int
    {
        return ScholarshipSelectionDecision::where('scholarship_id', $scholarshipId)
            ->when($universityId !== null, fn ($q) => $q->where('university_id', $universityId))
            ->where('decision', 'selected')
            ->where('committee_approval_status', 'final')
            ->where('is_current', true)
            ->when($exceptEntryId, fn ($q) => $q->where('merit_entry_id', '!=', $exceptEntryId))
            ->count();
    }

    /**
     * Seats are reserved per university for a shared scholarship; a list
     * without a university (unassigned scholarship) uses the total.
     */
    private function assertSeatAvailable(Scholarship $scholarship, int $resultingSelected, string $field, ?int $universityId = null): void
    {
        $seats = $scholarship->seatsFor($universityId);
        if ($seats === null) {
            return; // documented policy: null seats = unlimited
        }
        if ($resultingSelected > $seats) {
            $where = $universityId !== null ? ' for this university' : '';
            throw ValidationException::withMessages([
                $field => "No seats available: {$resultingSelected} selections would exceed the {$seats} configured seat(s){$where}.",
            ]);
        }
    }

    private function transition(ScholarshipMeritList $list, User $actor, string $from, string $to, string $action): ScholarshipMeritList
    {
        return DB::transaction(function () use ($list, $actor, $from, $to, $action) {
            $locked = ScholarshipMeritList::whereKey($list->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== $from) {
                throw ValidationException::withMessages(['status' => "Only a merit list in status '{$from}' can move to '{$to}'."]);
            }
            $locked->update(['status' => $to]);
            $this->audit($locked, null, $action, $actor, ['status' => $from], ['status' => $to]);

            return $locked->fresh();
        });
    }

    private function audit(ScholarshipMeritList $list, ?ScholarshipMeritEntry $entry, string $action, User $actor, ?array $old, ?array $new, ?string $reason = null): void
    {
        ScholarshipSelectionAudit::create([
            'scholarship_id' => $list->scholarship_id,
            'university_id' => $list->university_id,
            'merit_list_id' => $list->id,
            'application_id' => $entry?->application_id,
            'merit_entry_id' => $entry?->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason,
        ]);
    }
}
