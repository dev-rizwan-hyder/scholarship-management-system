<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Panel;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritEntry;
use App\Models\TeacherStudent;
use App\Models\TeacherStudentMark;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Read-only view of where a student is in the scholarship lifecycle,
 * derived only from real records:
 *
 *   applications            -> submitted / under review / approved / rejected / withdrawn
 *   teacher_student + panels -> interview scheduled
 *   teacher_student_marks   -> interview completed (ScholarshipMeritService rules)
 *   scholarship_merit_*     -> merit under review / published
 *   selection decisions     -> selected / waiting list / not selected / disqualified
 *
 * Nothing is inferred: approval is never shown as selection, and a final
 * decision is only shown to the student once its merit list is published.
 */
class ScholarshipWorkflowService
{
    public const DEFAULT_MAX_PER_QUESTION = 100;

    public function __construct(private ScholarshipMeritService $merit)
    {
    }

    /**
     * The application that drives the student's progress: the active
     * (Pending/Approved) one under the one-application policy, otherwise
     * the most recent application.
     */
    public function currentApplication(User $student): ?Application
    {
        return Application::with('scholarship.university')
            ->where('student_id', $student->id)
            ->whereIn('status', ['Pending', 'Approved'])
            ->orderBy('id')
            ->first()
            ?? Application::with('scholarship.university')
                ->where('student_id', $student->id)
                ->orderByDesc('id')
                ->first();
    }

    /**
     * Maximum marks per interview question for a student: the configured
     * value of the scholarship they are being interviewed for (their
     * approved application), else the system default of 100.
     */
    public function interviewMaxPerQuestion(int $studentId): int
    {
        $scholarship = Application::where('student_id', $studentId)
            ->whereIn('status', ['Approved', 'Pending'])
            ->orderByRaw("CASE WHEN status = 'Approved' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first()?->scholarship;

        return $this->maxFor($scholarship);
    }

    public function maxFor(?Scholarship $scholarship): int
    {
        $max = (int) ($scholarship?->interview_max_per_question ?? self::DEFAULT_MAX_PER_QUESTION);

        return $max > 0 ? $max : self::DEFAULT_MAX_PER_QUESTION;
    }

    /** Performance label from a percentage (same bands everywhere). */
    public static function performanceLabel(?float $percentage): array
    {
        if ($percentage === null) {
            return ['label' => 'Pending', 'badge' => 'secondary'];
        }

        return match (true) {
            $percentage >= 80 => ['label' => 'Excellent', 'badge' => 'success'],
            $percentage >= 50 => ['label' => 'Good', 'badge' => 'primary'],
            default => ['label' => 'Needs Improvement', 'badge' => 'danger'],
        };
    }

    /** Panel of an assignment with a usable schedule description. */
    public static function scheduleFor(?Panel $panel): array
    {
        $scheduled = $panel && $panel->panel_date && $panel->panel_start && $panel->panel_end;

        return [
            'scheduled' => (bool) $scheduled,
            'date' => $panel?->panel_date ? Carbon::parse($panel->panel_date)->format('d M Y') : null,
            'time' => $panel && $panel->panel_start && $panel->panel_end
                ? Carbon::parse($panel->panel_start)->format('h:i A') . ' - ' . Carbon::parse($panel->panel_end)->format('h:i A')
                : null,
            'location' => $panel?->interview_location ?: null,
            'university' => $panel?->university?->name,
        ];
    }

    /**
     * Interview state for one student.
     *
     * @param Collection|null $assignments TeacherStudent rows (with teacher.teacherPanels.panel, panel)
     * @param Collection|null $marks       TeacherStudentMark rows (with teacher)
     */
    public function interviewSummary(int $studentId, ?Scholarship $scholarship, ?Collection $assignments = null, ?Collection $marks = null): array
    {
        $assignments ??= TeacherStudent::with(['teacher.teacherPanels.panel', 'panel'])
            ->where('student_id', $studentId)->orderBy('id')->get();
        $marks ??= TeacherStudentMark::with('teacher')->where('student_id', $studentId)->orderBy('id')->get();

        $maxPerQuestion = $this->maxFor($scholarship);
        $maxTotal = 3 * $maxPerQuestion;

        $assignmentRows = $assignments->map(function (TeacherStudent $assignment) {
            $panel = $assignment->resolvedPanel();

            return array_merge([
                'panel' => $panel,
                'panel_name' => $panel?->panel_name,
                'teacher_id' => (int) $assignment->teacher_id,
                'teacher_name' => $assignment->teacher?->name,
            ], self::scheduleFor($panel));
        })->values();

        // Panel name per teacher, from the assignment (or the teacher's own
        // panel for legacy rows) — marks rows themselves carry no panel.
        $panelByTeacher = $assignmentRows->mapWithKeys(fn ($row) => [$row['teacher_id'] => $row['panel_name']]);

        $assessments = $marks->map(function (TeacherStudentMark $row) use ($maxPerQuestion, $maxTotal, $panelByTeacher) {
            $complete = $row->isComplete();
            $total = $complete ? (int) $row->q1 + (int) $row->q2 + (int) $row->q3 : null;
            $percentage = $complete ? round($total / $maxTotal * 100, 2) : null;
            $outOfRange = collect([$row->q1, $row->q2, $row->q3])
                ->contains(fn ($v) => $v !== null && ((int) $v < 0 || (int) $v > $maxPerQuestion));
            $panelName = $panelByTeacher[(int) $row->teacher_id]
                ?? $row->teacher?->teacherPanels?->sortBy('id')->first()?->panel?->panel_name;

            return [
                'teacher_name' => $row->teacher?->name,
                'panel_name' => $panelName,
                'complete' => $complete && !$outOfRange,
                'invalid' => $outOfRange,
                'marked' => $row->markedCount(),
                'total' => $outOfRange ? null : $total,
                'max_total' => $maxTotal,
                'percentage' => $outOfRange ? null : $percentage,
                'performance' => self::performanceLabel($outOfRange ? null : $percentage),
            ];
        })->values();

        $interview = $this->merit->interviewPercentage(
            $studentId,
            ['interview_max_per_question' => $maxPerQuestion],
            $marks,
            $assignments->pluck('teacher_id')
        );

        $anyScheduled = $assignmentRows->contains(fn ($row) => $row['scheduled']);

        $state = match (true) {
            $interview['status'] === 'complete' => 'completed',
            $interview['status'] === 'invalid' => 'invalid',
            $marks->isNotEmpty() => 'in_progress',
            $assignments->isEmpty() => 'not_assigned',
            !$anyScheduled => 'awaiting_schedule',
            default => 'scheduled',
        };

        [$label, $badge] = match ($state) {
            'completed' => ['Interview Completed', 'success'],
            'invalid' => ['Assessment Needs Correction', 'danger'],
            'in_progress' => ['Assessment In Progress', 'warning text-dark'],
            'scheduled' => ['Interview Scheduled', 'primary'],
            'awaiting_schedule' => ['Awaiting Schedule', 'warning text-dark'],
            default => ['Awaiting Interview Assignment', 'secondary'],
        };

        return [
            'state' => $state,
            'label' => $label,
            'badge' => $badge,
            'assignments' => $assignmentRows,
            'assessments' => $assessments,
            'scheduled' => $anyScheduled,
            'max_per_question' => $maxPerQuestion,
            'max_total' => $maxTotal,
            'overall_percentage' => $interview['status'] === 'complete' ? $interview['value'] : null,
            'expected_assessors' => $interview['expected_assessors'],
            'complete_assessors' => $interview['complete_assessors'],
        ];
    }

    /**
     * Interview summaries for many applications at once (preloaded, no
     * per-row queries for assignments/marks).
     *
     * @return Collection<int, array{application: Application, interview: array}>
     */
    public function interviewRowsFor(Collection $applications): Collection
    {
        $studentIds = $applications->pluck('student_id')->unique()->values()->all();
        $assignments = TeacherStudent::with(['teacher.teacherPanels.panel', 'panel'])
            ->whereIn('student_id', $studentIds)->orderBy('id')->get()->groupBy('student_id');
        $marks = TeacherStudentMark::with('teacher.teacherPanels.panel')
            ->whereIn('student_id', $studentIds)->orderBy('id')->get()->groupBy('student_id');

        return $applications->map(fn (Application $application) => [
            'application' => $application,
            'interview' => $this->interviewSummary(
                (int) $application->student_id,
                $application->scholarship,
                $assignments->get($application->student_id, collect()),
                $marks->get($application->student_id, collect())
            ),
        ])->values();
    }

    /**
     * The student's published merit entry for an application (latest
     * published version), and any not-yet-published entry.
     *
     * @return array{published: ?ScholarshipMeritEntry, unpublished: ?ScholarshipMeritEntry}
     */
    public function meritEntriesFor(Application $application): array
    {
        $published = ScholarshipMeritEntry::with(['meritList.scholarship', 'currentDecision'])
            ->where('application_id', $application->id)
            ->whereHas('meritList', fn ($q) => $q->where('status', 'published'))
            ->orderByDesc('merit_list_id')
            ->first();

        $unpublished = ScholarshipMeritEntry::where('application_id', $application->id)
            ->whereHas('meritList', fn ($q) => $q->whereIn('status', ['generated', 'under_review', 'approved']))
            ->orderByDesc('merit_list_id')
            ->first();

        return ['published' => $published, 'unpublished' => $unpublished];
    }

    /** Published result for a merit entry, from its current final decision. */
    public static function resultFor(?ScholarshipMeritEntry $entry): ?array
    {
        if (!$entry) {
            return null;
        }
        $decision = $entry->currentDecision;
        $key = $decision && $decision->committee_approval_status === 'final' ? $decision->decision : null;

        [$label, $badge, $tone] = match ($key) {
            'selected' => ['Selected', 'success', 'success'],
            'waiting_list' => ['Waiting List', 'warning text-dark', 'warning'],
            'not_selected' => ['Not Selected', 'secondary', 'secondary'],
            'disqualified' => ['Disqualified', 'danger', 'danger'],
            default => ['No Decision Recorded', 'secondary', 'secondary'],
        };

        return [
            'key' => $key,
            'label' => $label,
            'badge' => $badge,
            'tone' => $tone,
            'reason' => $key === 'disqualified' ? $decision?->decision_reason : null,
            'rank' => $entry->merit_rank,
            'final_merit_score' => $entry->final_merit_score,
            'scholarship' => $entry->meritList?->scholarship?->name,
        ];
    }

    /**
     * Full student progress: stages (done/current/upcoming/failed/skipped),
     * a headline message, interview summary and published result.
     */
    public function studentProgress(User $student, ?Application $application = null): array
    {
        $application ??= $this->currentApplication($student);

        $stageKeys = [
            'submitted' => 'Application Submitted',
            'review' => 'Application Under Review',
            'decision' => 'Application Approved',
            'interview_scheduled' => 'Interview Scheduled',
            'interview_completed' => 'Interview Completed',
            'merit' => 'Merit Under Review',
            'published' => 'Final Result Published',
            'result' => 'Final Result',
        ];
        $stages = collect($stageKeys)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'state' => 'upcoming', 'note' => null]);
        $set = function (string $key, string $state, ?string $note = null, ?string $label = null) use (&$stages) {
            $stage = $stages[$key];
            $stage['state'] = $state;
            $stage['note'] = $note;
            if ($label) {
                $stage['label'] = $label;
            }
            $stages[$key] = $stage;
        };

        if (!$application) {
            // Nothing has started yet: this is the next step, not work in progress.
            $set('submitted', 'next', 'Browse scholarships available to your university and apply.');

            return [
                'application' => null,
                'stages' => $stages->values()->all(),
                'headline' => ['tone' => 'info', 'icon' => 'fa-circle-info', 'text' => 'You have not applied for a scholarship yet. Browse the scholarships available to your university to get started.'],
                'interview' => null,
                'result' => null,
            ];
        }

        $scholarshipName = $application->scholarship?->name ?? 'the scholarship';
        $set('submitted', 'done', $application->created_at ? 'Submitted ' . Carbon::parse($application->created_at)->format('d M Y') : null);

        if ($application->status === 'Pending') {
            $set('review', 'current', 'An administrator is reviewing your application and documents.');

            return [
                'application' => $application,
                'stages' => $stages->values()->all(),
                'headline' => ['tone' => 'warning', 'icon' => 'fa-hourglass-half', 'text' => "Your application for {$scholarshipName} is under review. You will be notified when a decision is made."],
                'interview' => null,
                'result' => null,
            ];
        }

        $set('review', 'done');

        if (in_array($application->status, ['Rejected', 'Withdrawn'], true)) {
            $rejected = $application->status === 'Rejected';
            $set('decision', 'failed', $rejected ? ($application->rejection_reason ? 'Reason: ' . $application->rejection_reason : null) : 'You withdrew this application.', $rejected ? 'Application Rejected' : 'Application Withdrawn');
            foreach (['interview_scheduled', 'interview_completed', 'merit', 'published', 'result'] as $key) {
                $set($key, 'skipped');
            }
            $text = $rejected
                ? "Your application for {$scholarshipName} was not approved." . ($application->rejection_reason ? ' Reason: ' . $application->rejection_reason : '')
                : "You withdrew your application for {$scholarshipName}.";

            return [
                'application' => $application,
                'stages' => $stages->values()->all(),
                'headline' => ['tone' => $rejected ? 'danger' : 'secondary', 'icon' => 'fa-circle-xmark', 'text' => $text],
                'interview' => null,
                'result' => null,
            ];
        }

        // Approved: approval lets the application proceed to interview and
        // merit — it is NOT a scholarship award.
        $set('decision', 'done', 'Approved to proceed to interview and merit ranking.');

        $interview = $this->interviewSummary((int) $student->id, $application->scholarship);
        $merit = $this->meritEntriesFor($application);
        $published = $merit['published'];
        $result = self::resultFor($published);

        $firstScheduled = $interview['assignments']->firstWhere('scheduled', true);
        switch ($interview['state']) {
            case 'not_assigned':
                $set('interview_scheduled', 'current', 'Waiting for the scholarship office to assign your interview panel.');
                break;
            case 'awaiting_schedule':
                $set('interview_scheduled', 'current', 'Panel assigned; date and time to be confirmed.');
                break;
            default:
                $set('interview_scheduled', 'done', $firstScheduled ? trim(($firstScheduled['panel_name'] ?? '') . ' · ' . $firstScheduled['date'] . ' ' . $firstScheduled['time'], ' ·') : null);
        }

        if ($interview['state'] === 'completed') {
            $set('interview_completed', 'done');
        } elseif (in_array($interview['state'], ['scheduled', 'in_progress', 'invalid'], true)) {
            $set('interview_completed', 'current', $interview['state'] === 'in_progress' ? 'Your panelist(s) are still completing your assessment.' : ($interview['state'] === 'invalid' ? 'Your assessment is being corrected.' : 'Attend your interview at the scheduled time.'));
        }

        if ($published) {
            $set('merit', 'done');
            $set('published', 'done', $published->meritList?->published_at ? 'Published ' . $published->meritList->published_at->format('d M Y') : null);
            $set('result', $result['key'] === 'selected' ? 'done' : ($result['key'] === null ? 'current' : 'failed'), $result['reason'] ? 'Reason: ' . $result['reason'] : null, 'Final Result: ' . $result['label']);
            // A published result supersedes any interview step not marked done.
            foreach (['interview_scheduled', 'interview_completed'] as $key) {
                if ($stages[$key]['state'] !== 'done') {
                    $set($key, 'done');
                }
            }
        } elseif ($merit['unpublished'] || $interview['state'] === 'completed') {
            $set('merit', 'current', $merit['unpublished'] ? 'Merit rankings are being reviewed. Results are not final until published.' : 'Waiting for merit rankings to be calculated.');
        }

        $headline = match (true) {
            $result !== null && $result['key'] === 'selected' => ['tone' => 'success', 'icon' => 'fa-trophy', 'text' => "Congratulations! You have been selected for the {$scholarshipName} scholarship."],
            $result !== null && $result['key'] === 'waiting_list' => ['tone' => 'warning', 'icon' => 'fa-list-ol', 'text' => "The final results for {$scholarshipName} are published. You are on the waiting list."],
            $result !== null && $result['key'] === 'not_selected' => ['tone' => 'secondary', 'icon' => 'fa-circle-info', 'text' => "The final results for {$scholarshipName} are published. You were not selected this time."],
            $result !== null && $result['key'] === 'disqualified' => ['tone' => 'danger', 'icon' => 'fa-ban', 'text' => "The final results for {$scholarshipName} are published. Your candidacy was disqualified." . ($result['reason'] ? ' Reason: ' . $result['reason'] : '')],
            $result !== null => ['tone' => 'info', 'icon' => 'fa-circle-info', 'text' => "The final results for {$scholarshipName} are published, but no decision has been recorded for you yet. Please contact the scholarship office."],
            $interview['state'] === 'completed' => ['tone' => 'info', 'icon' => 'fa-hourglass-half', 'text' => "Your interview for {$scholarshipName} is complete. Merit rankings are under review — your final result will appear here once it is published."],
            $interview['state'] === 'scheduled' && $firstScheduled => ['tone' => 'success', 'icon' => 'fa-calendar-check', 'text' => "Your application has been approved. Your interview is scheduled on {$firstScheduled['date']}, {$firstScheduled['time']}" . ($firstScheduled['panel_name'] ? " ({$firstScheduled['panel_name']})" : '') . '.'],
            default => ['tone' => 'success', 'icon' => 'fa-circle-check', 'text' => 'Your application has been approved. Please check your interview schedule and merit progress.'],
        };

        return [
            'application' => $application,
            'stages' => $stages->values()->all(),
            'headline' => $headline,
            'interview' => $interview,
            'result' => $result,
        ];
    }
}
