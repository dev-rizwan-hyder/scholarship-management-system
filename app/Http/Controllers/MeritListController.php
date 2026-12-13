<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritEntry;
use App\Models\ScholarshipMeritList;
use App\Models\ScholarshipSelectionAudit;
use App\Models\ScholarshipSelectionDecision;
use App\Models\University;
use App\Services\ScholarshipMeritService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Merit lists, committee review, selection decisions, waiting-list
 * promotion and publication (Phase 4). Web (admin + university_admin
 * portals) and Sanctum API share these actions.
 *
 * Authorization: managers only; university admins hard-scoped to their
 * university (404 cross-university); approve/publish are central-admin
 * only (403 for university admins); teachers/students cannot use these.
 */
class MeritListController extends Controller
{
    use UniversityScope;

    public function __construct(
        private ScholarshipMeritService $merit,
        private NotificationService $notifications,
    ) {
    }

    public function index(Request $request)
    {
        $this->ensureManager($request);

        $query = ScholarshipMeritList::with(['scholarship', 'university'])
            ->when($this->scopedUniversityId(), fn ($q) => $q->where('university_id', $this->scopedUniversityId()))
            ->when($request->filled('scholarship_id'), fn ($q) => $q->where('scholarship_id', (int) $request->input('scholarship_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('university_id') && auth()->user()->isAdmin(), fn ($q) => $q->where('university_id', (int) $request->input('university_id')))
            ->orderByDesc('id');

        if ($request->expectsJson()) {
            return response()->json(['data' => $query->paginate($this->validatedPerPage($request))]);
        }

        $scholarships = Scholarship::query()->with('universities:id,name')
            ->when($this->scopedUniversityId(), fn ($q) => $q->assignedTo($this->scopedUniversityId()))
            ->orderBy('name')->get(['id', 'name', 'university_id']);
        $universities = auth()->user()->isAdmin() ? University::orderBy('name')->get(['id', 'name']) : collect();

        return view('merit.index', [
            'lists' => $query->paginate(15),
            'scholarships' => $scholarships,
            'universities' => $universities,
            'routePrefix' => $this->universityRoutePrefix(),
            'statuses' => ScholarshipMeritList::STATUSES,
        ]);
    }

    public function generate(Request $request)
    {
        $this->ensureManager($request);

        $validated = $request->validate([
            'scholarship_id' => 'required|integer|exists:scholarships,id',
            'university_id' => 'nullable|integer|exists:universities,id',
        ]);
        $scholarship = Scholarship::findOrFail($validated['scholarship_id']);
        $this->ensureScholarshipVisible($scholarship);

        $list = $this->merit->generate($scholarship, auth()->user(), $this->scholarshipUniversityFor($request, $scholarship));

        $this->notifications->notifyManagers(
            $list->university_id ? (int) $list->university_id : null,
            'merit_generated:' . $list->id,
            'Merit list generated',
            "Merit list v{$list->version} generated for {$scholarship->name} ({$list->ranked_candidates} ranked).",
            'merit',
            null,
            ['merit_list_id' => $list->id, 'scholarship_id' => $scholarship->id],
            auth()->user()
        );

        if ($request->expectsJson()) {
            return response()->json(['data' => $list->load(['scholarship', 'university'])], 201);
        }

        return redirect()->route($this->universityRoutePrefix() . '.merit-lists.show', $list)
            ->with('success', "Merit list v{$list->version} generated ({$list->ranked_candidates} ranked of {$list->total_candidates}).");
    }

    public function generateFromScholarship(Request $request, Scholarship $scholarship)
    {
        $this->ensureManager($request);
        $request->validate(['university_id' => 'nullable|integer|exists:universities,id']);
        $this->ensureScholarshipVisible($scholarship);

        $list = $this->merit->generate($scholarship, auth()->user(), $this->scholarshipUniversityFor($request, $scholarship));

        $this->notifications->notifyManagers(
            $list->university_id ? (int) $list->university_id : null,
            'merit_generated:' . $list->id,
            'Merit list generated',
            "Merit list v{$list->version} generated for {$scholarship->name} ({$list->ranked_candidates} ranked).",
            'merit',
            null,
            ['merit_list_id' => $list->id, 'scholarship_id' => $scholarship->id],
            auth()->user()
        );

        return response()->json(['data' => $list->load(['scholarship', 'university'])], 201);
    }

    public function show(Request $request, ScholarshipMeritList $meritList)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($meritList->university_id ? (int) $meritList->university_id : null);

        $entries = $meritList->entries()
            ->with(['student', 'application', 'currentDecision'])
            ->when($request->filled('assessment_status'), fn ($q) => $q->where('assessment_status', $request->input('assessment_status')))
            ->when($request->filled('decision'), fn ($q) => $q->whereHas('currentDecision', fn ($d) => $d->where('decision', $request->input('decision'))))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->input('q') . '%';
                $q->whereHas('student', fn ($s) => $s->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderByRaw('CASE WHEN merit_rank IS NULL THEN 1 ELSE 0 END')
            ->orderBy('merit_rank')
            ->orderBy('id')
            ->paginate(25);

        $summary = $this->seatSummary($meritList);

        if ($request->expectsJson()) {
            return response()->json(['data' => $meritList->load(['scholarship', 'university']), 'entries' => $entries, 'seats' => $summary]);
        }

        $audits = ScholarshipSelectionAudit::with('actor')
            ->where('merit_list_id', $meritList->id)
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        return view('merit.show', [
            'list' => $meritList->load(['scholarship.university', 'university', 'academicSession', 'generatedBy', 'approvedBy', 'publishedBy']),
            'entries' => $entries,
            'summary' => $summary,
            'audits' => $audits,
            'routePrefix' => $this->universityRoutePrefix(),
            'isCentralAdmin' => auth()->user()->isAdmin(),
            'decisions' => ScholarshipSelectionDecision::DECISIONS,
        ]);
    }

    public function scholarshipLists(Request $request, Scholarship $scholarship)
    {
        $this->ensureManager($request);
        $this->ensureScholarshipVisible($scholarship);

        $lists = ScholarshipMeritList::where('scholarship_id', $scholarship->id)
            ->when($this->scopedUniversityId(), fn ($q) => $q->where('university_id', $this->scopedUniversityId()))
            ->orderByDesc('version')
            ->paginate($this->validatedPerPage($request));

        return response()->json(['data' => $lists]);
    }

    public function submitReview(Request $request, ScholarshipMeritList $meritList)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($meritList->university_id ? (int) $meritList->university_id : null);

        $list = $this->merit->submitForReview($meritList, auth()->user());

        $this->notifications->notifyManagers(
            $list->university_id ? (int) $list->university_id : null,
            'merit_submitted_for_review:' . $list->id,
            'Merit list submitted for review',
            "Merit list v{$list->version} was submitted for committee review.",
            'merit',
            null,
            [
                'merit_list_id' => $list->id,
                'scholarship_name' => $list->scholarship?->name,
                'published_version' => 'Version ' . $list->version,
                'email_template' => 'emails.merit-review-submitted',
            ],
            auth()->user()
        );

        return $this->respond($request, $list, 'Merit list submitted for committee review.');
    }

    /**
     * Stage 7: a university admin marks their recommendations as
     * submitted. University admins only (own university); the Super Admin
     * records final decisions directly instead.
     */
    public function submitRecommendations(Request $request, ScholarshipMeritList $meritList)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($meritList->university_id ? (int) $meritList->university_id : null);
        if (!auth()->user()->isUniversityAdmin()) {
            if ($request->expectsJson()) {
                abort(response()->json(['message' => 'Only the university administrator submits recommendations.'], 403));
            }
            abort(403);
        }

        $list = $this->merit->submitRecommendations($meritList, auth()->user());

        $this->notifications->notifyManagers(
            $list->university_id ? (int) $list->university_id : null,
            'merit_recommendations_submitted:' . $list->id,
            'University recommendations submitted',
            ($list->university?->name ?? 'The university') . " submitted its recommendations for merit list v{$list->version} ({$list->scholarship?->name}). Final decision pending.",
            'merit',
            null,
            ['merit_list_id' => $list->id, 'scholarship_name' => $list->scholarship?->name],
            auth()->user()
        );

        return $this->respond($request, $list, 'Recommendations submitted. The Super Admin will make the final decision.');
    }

    public function approve(Request $request, ScholarshipMeritList $meritList)
    {
        $this->ensureManager($request);
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAccess($meritList->university_id ? (int) $meritList->university_id : null);

        $list = $this->merit->approve($meritList, auth()->user());

        $this->notifications->notifyManagers(
            $list->university_id ? (int) $list->university_id : null,
            'merit_approved:' . $list->id,
            'Merit list approved',
            "Merit list v{$list->version} was approved. Recommended decisions are now final.",
            'merit',
            null,
            ['merit_list_id' => $list->id],
            auth()->user()
        );

        return $this->respond($request, $list, 'Selection approved. Recommended decisions are now final.');
    }

    public function publish(Request $request, ScholarshipMeritList $meritList)
    {
        $this->ensureManager($request);
        $this->ensureCentralAdmin($request);
        $this->ensureUniversityAccess($meritList->university_id ? (int) $meritList->university_id : null);

        $list = $this->merit->publish($meritList, auth()->user());

        $this->notifications->notifyManagers(
            $list->university_id ? (int) $list->university_id : null,
            'merit_published:' . $list->id,
            'Merit results published',
            "Merit list v{$list->version} results have been published.",
            'merit',
            null,
            [
                'merit_list_id' => $list->id,
                'scholarship_name' => $list->scholarship?->name,
                'published_version' => 'Version ' . $list->version,
                'email_template' => 'emails.merit-list-published',
            ],
            auth()->user()
        );

        // Students learn their outcome only now (on publication), not when
        // a decision was recorded internally. Dedupe by decision id.
        $decisions = ScholarshipSelectionDecision::with(['meritEntry.student'])
            ->where('is_current', true)
            ->where('committee_approval_status', 'final')
            ->whereIn('decision', ['selected', 'waiting_list', 'not_selected', 'disqualified'])
            ->whereIn('merit_entry_id', ScholarshipMeritEntry::where('merit_list_id', $list->id)->select('id'))
            ->get();
        foreach ($decisions as $decision) {
            $this->notifyStudentDecision($decision, auth()->user());
        }

        return $this->respond($request, $list, 'Results published.');
    }

    public function decision(Request $request, ScholarshipMeritEntry $entry)
    {
        $this->ensureManager($request);
        $list = $entry->meritList;
        $this->ensureUniversityAccess($list->university_id ? (int) $list->university_id : null);

        $validated = $request->validate([
            'decision' => 'required|in:' . implode(',', ScholarshipSelectionDecision::DECISIONS),
            'reason' => 'nullable|string|max:1000',
        ]);

        $decision = $this->merit->recordDecision($entry, $validated['decision'], $validated['reason'] ?? null, auth()->user());

        if ($request->expectsJson()) {
            return response()->json(['data' => $decision], 201);
        }

        return back()->with('success', 'Decision recorded: ' . str_replace('_', ' ', $decision->decision) . '.');
    }

    public function disqualify(Request $request, ScholarshipMeritEntry $entry)
    {
        $this->ensureManager($request);
        $list = $entry->meritList;
        $this->ensureUniversityAccess($list->university_id ? (int) $list->university_id : null);
        // Final-decision corrections are a Super Admin responsibility; a
        // university admin may not override final selections.
        $this->ensureCentralAdmin($request);

        $validated = $request->validate(['reason' => 'required|string|max:1000']);
        $decision = $this->merit->disqualify($entry, $validated['reason'], auth()->user());

        if ($list->status === 'published') {
            $this->notifyStudentDecision($decision, auth()->user());
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $decision], 201);
        }

        return back()->with('success', 'Candidate disqualified.');
    }

    public function promote(Request $request, ScholarshipMeritEntry $entry)
    {
        $this->ensureManager($request);
        $list = $entry->meritList;
        $this->ensureUniversityAccess($list->university_id ? (int) $list->university_id : null);
        // Final-decision corrections are a Super Admin responsibility; a
        // university admin may not override final selections.
        $this->ensureCentralAdmin($request);

        $validated = $request->validate(['reason' => 'required|string|max:1000']);
        $decision = $this->merit->promote($entry, $validated['reason'], auth()->user());

        if ($list->status === 'published') {
            $this->notifyStudentDecision($decision, auth()->user());
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $decision], 201);
        }

        return back()->with('success', 'Waiting-list candidate promoted (seat allocated).');
    }

    public function audits(Request $request, ScholarshipMeritList $meritList)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($meritList->university_id ? (int) $meritList->university_id : null);

        $audits = ScholarshipSelectionAudit::with('actor')
            ->where('merit_list_id', $meritList->id)
            ->orderByDesc('id')
            ->paginate($this->validatedPerPage($request, 25));

        return response()->json(['data' => $audits]);
    }

    public function settings(Request $request, Scholarship $scholarship)
    {
        $this->ensureManager($request);
        $this->ensureScholarshipVisible($scholarship);

        if ($request->isMethod('GET')) {
            $universityId = $this->scopedUniversityId() ?: null;
            return response()->json(['data' => array_merge(
                $this->merit->scoringConfig($scholarship),
                ['available_seats' => $scholarship->seatsFor($universityId), 'selected_seats' => $scholarship->selectedSeatsCount($universityId), 'remaining_seats' => $scholarship->remainingSeats($universityId)]
            )]);
        }

        // Weights apply to every university of a shared scholarship.
        $this->ensureScholarshipEditable($scholarship);

        $validated = $request->validate([
            'academic_weight' => 'nullable|integer|between:0,100',
            'interview_weight' => 'nullable|integer|between:0,100',
            'academic_scoring_method' => 'nullable|in:' . implode(',', Scholarship::ACADEMIC_SCORING_METHODS),
            'cgpa_scale_max' => 'nullable|numeric|min:0.01|max:99.99',
            'interview_max_per_question' => 'nullable|integer|between:1,100',
            'tie_breaking_method' => 'nullable|in:' . implode(',', Scholarship::TIE_BREAKING_METHODS),
        ]);

        $academicWeight = $validated['academic_weight'] ?? $scholarship->academic_weight;
        $interviewWeight = $validated['interview_weight'] ?? $scholarship->interview_weight;
        if ($academicWeight !== null || $interviewWeight !== null) {
            if ($academicWeight === null || $interviewWeight === null || (int) $academicWeight + (int) $interviewWeight !== 100) {
                throw ValidationException::withMessages(['academic_weight' => 'Academic and interview weights must both be set and total exactly 100.']);
            }
        }

        $scholarship->update(array_filter($validated, fn ($v) => $v !== null));

        return response()->json(['data' => array_merge(
            $this->merit->scoringConfig($scholarship->fresh()),
            ['available_seats' => $scholarship->available_seats]
        )]);
    }

    /**
     * Notify the student about a final selection decision. Dedupe is by
     * decision id, so publishing after recording (or a post-publication
     * promotion/disqualification) never double-notifies.
     */
    private function notifyStudentDecision(ScholarshipSelectionDecision $decision, $actor): void
    {
        $entry = $decision->meritEntry;
        $student = $entry?->student;
        if (!$student) {
            return;
        }

        [$title, $body] = match ($decision->decision) {
            'selected' => ['You have been selected', 'Congratulations! You have been selected. Check your published merit result for details.'],
            'waiting_list' => ['You are on the waiting list', 'You have been placed on the waiting list. Check your published merit result for details.'],
            'disqualified' => ['Selection disqualified', 'Your selection was disqualified: ' . ($decision->decision_reason ?? '')],
            default => ['Selection decision', 'Your selection decision was recorded as ' . str_replace('_', ' ', $decision->decision) . '.'],
        };

        $emailTemplate = match ($decision->decision) {
            'selected' => 'emails.final-selection',
            'waiting_list' => 'emails.waiting-list',
            'disqualified', 'not_selected' => 'emails.final-rejection',
            default => null,
        };

        $this->notifications->sendOnce(
            $student,
            'selection_decision:' . $decision->id,
            $title,
            trim($body),
            'selection',
            route('student.merit.index'),
            [
                'decision_id' => $decision->id,
                'merit_entry_id' => $entry->id,
                'decision' => $decision->decision,
                'decision_reason' => $decision->decision_reason,
                'student_name' => $student->name,
                'scholarship_name' => $entry->meritList?->scholarship?->name,
                'merit_rank' => $entry->merit_rank !== null ? (string) $entry->merit_rank : null,
                'email_template' => $emailTemplate,
            ],
            $actor,
            $decision->university_id ? (int) $decision->university_id : null
        );
    }

    private function seatSummary(ScholarshipMeritList $list): array
    {
        $scholarship = $list->scholarship;
        $universityId = $list->university_id ? (int) $list->university_id : null;

        return [
            'available_seats' => $scholarship->seatsFor($universityId),
            'selected_seats' => $this->merit->finalSelectedCount($scholarship->id, null, $universityId),
            'remaining_seats' => $scholarship->remainingSeats($universityId),
        ];
    }

    private function respond(Request $request, ScholarshipMeritList $list, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => $list]);
        }

        return back()->with('success', $message);
    }
}
