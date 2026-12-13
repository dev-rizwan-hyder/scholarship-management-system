<?php

namespace App\Http\Controllers;

use App\Models\ScholarshipMeritEntry;
use Illuminate\Http\Request;

/**
 * A student's own published merit/selection results (Phase 4).
 * Unpublished lists and other students' records are never exposed.
 */
class StudentMeritResultController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        if (!$user || $user->role !== 'student') {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403, 'Unauthorized');
        }

        $perPage = $this->validatedPerPage($request);

        $query = ScholarshipMeritEntry::with(['currentDecision', 'meritList.scholarship'])
            ->where('student_id', $user->id)
            ->whereHas('meritList', fn ($q) => $q->where('status', 'published'))
            ->orderByDesc('merit_list_id')
            ->orderByDesc('id');

        if ($request->expectsJson()) {
            $paginator = $query->paginate($perPage);
            $data = collect($paginator->items())->map(fn (ScholarshipMeritEntry $entry) => [
                'scholarship' => $entry->meritList->scholarship?->name,
                'merit_list_version' => $entry->meritList->version,
                'assessment_status' => $entry->assessment_status,
                'academic_percentage' => $entry->academic_percentage,
                'interview_percentage' => $entry->interview_percentage,
                'final_merit_score' => $entry->final_merit_score,
                'merit_rank' => $entry->merit_rank,
                'decision' => $entry->currentDecision?->decision,
                'decision_status' => $entry->currentDecision
                    ? ($entry->currentDecision->committee_approval_status === 'final' ? 'final' : 'pending')
                    : null,
                'published_at' => $entry->meritList->published_at,
            ])->values();

            return response()->json([
                'data' => $data,
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]);
        }

        $entries = $query->paginate($perPage);

        return view('student.merit-results', compact('entries'));
    }
}
