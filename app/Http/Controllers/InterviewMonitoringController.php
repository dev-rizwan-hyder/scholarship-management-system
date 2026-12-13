<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\Application;
use App\Services\ScholarshipWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * University Admin interview monitoring (read-only).
 *
 * Shows the approved applications of the admin's own university with
 * their interview panel, panelist, schedule and assessment status.
 * Assigning panels, scheduling and marking remain Super Admin / teacher
 * responsibilities; nothing here can change them.
 */
class InterviewMonitoringController extends Controller
{
    use UniversityScope;

    public const STATES = [
        'not_assigned' => 'Awaiting Interview Assignment',
        'awaiting_schedule' => 'Awaiting Schedule',
        'scheduled' => 'Interview Scheduled',
        'in_progress' => 'Assessment In Progress',
        'completed' => 'Interview Completed',
        'invalid' => 'Assessment Needs Correction',
    ];

    public function __construct(private ScholarshipWorkflowService $workflow)
    {
    }

    public function index(Request $request)
    {
        $this->ensureManager($request);
        $universityId = $this->scopedUniversityId();
        abort_unless(auth()->user()->isUniversityAdmin() && $universityId, 403);

        $applications = Application::with(['student', 'scholarship'])
            ->where('status', 'Approved')
            ->where('university_id', $universityId)
            ->when($request->filled('scholarship_id'), fn ($q) => $q->where('scholarship_id', (int) $request->input('scholarship_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->input('q') . '%';
                $q->whereHas('student', fn ($s) => $s->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderByDesc('id')
            ->get();

        $rows = $this->workflow->interviewRowsFor($applications);
        $counts = collect(self::STATES)->map(fn ($label, $state) => $rows->where('interview.state', $state)->count());

        $state = $request->input('state');
        if ($state && array_key_exists($state, self::STATES)) {
            $rows = $rows->where('interview.state', $state)->values();
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $paginated = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $scholarships = \App\Models\Scholarship::assignedTo($universityId)->orderBy('name')->get(['id', 'name']);

        return view('university-admin.interviews', [
            'rows' => $paginated,
            'counts' => $counts,
            'states' => self::STATES,
            'scholarships' => $scholarships,
            'university' => auth()->user()->university,
        ]);
    }
}
