<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\Document;
use App\Models\Scholarship;
use App\Models\ScholarshipBudgetAllocation;
use App\Models\ScholarshipMeritList;
use App\Models\ScholarshipSelectionDecision;
use App\Models\StudentProfile;
use App\Services\ScholarshipWorkflowService;

/**
 * University Admin dashboard: what the university admin is responsible
 * for, what needs attention now, and where each workflow stage stands.
 * Every figure is a count of real records for the admin's own university.
 */
class UniversityAdminDashboardController extends Controller
{
    public function __construct(private ScholarshipWorkflowService $workflow)
    {
    }

    public function __invoke()
    {
        $user = auth()->user();
        $uid = $user->university_id ? (int) $user->university_id : null;
        $university = $user->university;

        if (!$uid) {
            // Account not linked to a university: nothing is accessible.
            return view('university-admin.dashboard', [
                'university' => null,
                'unlinked' => true,
                'stats' => [],
                'pendingActions' => [],
                'closingSoon' => collect(),
                'allocation' => null,
            ]);
        }

        $scholarships = Scholarship::assignedTo($uid);
        $applications = fn () => Application::where('university_id', $uid);

        $approved = $applications()->with('scholarship')->where('status', 'Approved')->get();
        $interviewStates = $this->workflow->interviewRowsFor($approved)->countBy(fn ($row) => $row['interview']['state']);

        $lists = ScholarshipMeritList::where('university_id', $uid)->where('status', '!=', 'superseded');
        $meritAwaitingUniversity = (clone $lists)->where(fn ($q) => $q->where('status', 'generated')
            ->orWhere(fn ($w) => $w->where('status', 'under_review')->whereNull('recommendations_submitted_at')))->count();

        $stats = [
            'scholarships' => (clone $scholarships)->count(),
            'published' => (clone $scholarships)->where('status', 'published')->count(),
            'applications' => $applications()->count(),
            'pending' => $applications()->where('status', 'Pending')->count(),
            'approved' => $approved->count(),
            'rejected' => $applications()->where('status', 'Rejected')->count(),
            'documents_pending' => Document::where('status', 'pending')
                ->whereHas('application', fn ($a) => $a->whereIn('status', ['Pending', 'Approved'])
                    ->where('university_id', $uid))
                ->count(),
            'awaiting_interview' => (int) ($interviewStates['not_assigned'] ?? 0),
            'interviews_scheduled' => (int) (($interviewStates['scheduled'] ?? 0) + ($interviewStates['awaiting_schedule'] ?? 0) + ($interviewStates['in_progress'] ?? 0) + ($interviewStates['invalid'] ?? 0)),
            'interviews_completed' => (int) ($interviewStates['completed'] ?? 0),
            'merit_awaiting_review' => $meritAwaitingUniversity,
            'recommendations_submitted' => (clone $lists)->where('status', 'under_review')->whereNotNull('recommendations_submitted_at')->count(),
            'awaiting_publication' => (clone $lists)->where('status', 'approved')->count(),
            'published_lists' => (clone $lists)->where('status', 'published')->count(),
            'final_selected' => ScholarshipSelectionDecision::where('university_id', $uid)
                ->where('is_current', true)->where('committee_approval_status', 'final')->where('decision', 'selected')
                ->whereHas('meritEntry.meritList', fn ($q) => $q->where('status', 'published'))
                ->count(),
            'students' => StudentProfile::where('university_id', $uid)->count(),
            'profiles_pending' => StudentProfile::where('university_id', $uid)->where('verification_status', 'pending')->count(),
            'profiles_approved' => StudentProfile::where('university_id', $uid)->where('verification_status', 'approved')->count(),
            'sessions' => AcademicSession::where('university_id', $uid)->count(),
            // Sessions still open/active although their dates have passed.
            'sessions_attention' => AcademicSession::where('university_id', $uid)
                ->where(function ($q) {
                    $today = now()->toDateString();
                    $q->where(fn ($w) => $w->where('application_status', 'open')
                        ->where(fn ($x) => $x->whereDate('application_close_date', '<', $today)
                            ->orWhereDate('end_date', '<', $today)))
                      ->orWhere(fn ($w) => $w->where('session_status', 'active')
                        ->whereDate('end_date', '<', $today));
                })->count(),
        ];

        $pendingActions = array_values(array_filter([
            $stats['profiles_pending'] > 0 ? [
                'icon' => 'fa-user-check', 'tone' => 'warning',
                'text' => "{$stats['profiles_pending']} student profile(s) are waiting for university verification.",
                'url' => route('university_admin.student-verifications.index'), 'cta' => 'Verify students',
            ] : null,
            $stats['pending'] > 0 ? [
                'icon' => 'fa-file-circle-question', 'tone' => 'warning',
                'text' => "{$stats['pending']} application(s) are waiting for your review (approve or reject).",
                'url' => route('university_admin.applications.index', ['status' => 'Pending']), 'cta' => 'Review applications',
            ] : null,
            $stats['documents_pending'] > 0 ? [
                'icon' => 'fa-folder-open', 'tone' => 'warning',
                'text' => "{$stats['documents_pending']} uploaded document(s) are waiting for verification.",
                'url' => route('documents.index', ['status' => 'pending']), 'cta' => 'Verify documents',
            ] : null,
            $stats['merit_awaiting_review'] > 0 ? [
                'icon' => 'fa-ranking-star', 'tone' => 'primary',
                'text' => "{$stats['merit_awaiting_review']} merit list(s) need your review and recommendations.",
                'url' => route('university_admin.merit-lists.index'), 'cta' => 'Review merit lists',
            ] : null,
            $stats['sessions_attention'] > 0 ? [
                'icon' => 'fa-calendar-xmark', 'tone' => 'secondary',
                'text' => "{$stats['sessions_attention']} academic session(s) are still open although their dates have passed.",
                'url' => route('university_admin.sessions.index'), 'cta' => 'Update sessions',
            ] : null,
        ]));

        $closingSoon = (clone $scholarships)
            ->withCount(['applications' => fn ($q) => $q->where('university_id', $uid)])
            ->where('status', 'published')
            ->whereNotNull('application_closing_date')
            ->whereDate('application_closing_date', '>=', now()->toDateString())
            ->whereDate('application_closing_date', '<=', now()->addDays(14)->toDateString())
            ->orderBy('application_closing_date')
            ->limit(10)
            ->get();

        $allocation = ScholarshipBudgetAllocation::with('budget')
            ->where('university_id', $uid)
            ->get()
            ->sortByDesc(fn ($a) => $a->budget?->academic_year ?? '')
            ->first();

        return view('university-admin.dashboard', [
            'university' => $university,
            'unlinked' => false,
            'stats' => $stats,
            'pendingActions' => $pendingActions,
            'closingSoon' => $closingSoon,
            'allocation' => $allocation,
        ]);
    }
}
