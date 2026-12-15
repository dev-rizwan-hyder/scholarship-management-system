<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\AcademicSession;
use App\Models\Scholarship;
use App\Models\ScholarshipCategory;
use App\Models\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Central-admin-only "Assigned Scholarships" workflow: lists every
 * scholarship with the universities it is assigned to, and lets the admin
 * add a university to a scholarship or remove one from it. Nothing is
 * guessed: the admin explicitly picks each university, and confirms before
 * an unassigned scholarship with existing applications is first assigned.
 * Applications and student profiles are never moved by this workflow.
 */
class UnassignedScholarshipController extends Controller
{
    use UniversityScope;

    public function index(Request $request)
    {
        $this->ensureCentralAdmin($request);

        $scholarships = Scholarship::query()
            ->with(['category', 'universities'])
            ->withCount('applications')
            ->when($request->input('assignment') === 'assigned', fn ($q) => $q->whereHas('universities'))
            ->when($request->input('assignment') === 'unassigned', fn ($q) => $q->unassigned())
            ->when($request->input('university_id'), fn ($q, $id) => $q->whereHas('universities', fn ($u) => $u->where('universities.id', $id)))
            ->when($request->input('q'), fn ($q, $term) => $q->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")->orWhere('scholarship_code', 'like', "%{$term}%");
            }))
            ->when($request->input('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = ScholarshipCategory::orderBy('name')->get();
        $universities = University::orderBy('name')->get(['id', 'name']);

        return view('admin.unassigned-scholarships', compact('scholarships', 'categories', 'universities'));
    }

    public function assignForm(Request $request, Scholarship $scholarship)
    {
        $this->ensureCentralAdmin($request);

        $scholarship->load(['category', 'academicSession', 'universities']);
        $applicationsCount = $scholarship->applications()->count();
        $assigned = $scholarship->universities;
        $applicationsByUniversity = $scholarship->applications()
            ->whereNotNull('university_id')
            ->selectRaw('university_id, count(*) as n')
            ->groupBy('university_id')
            ->pluck('n', 'university_id');
        // Only universities not yet assigned can be added.
        $universities = University::whereNotIn('id', $assigned->pluck('id'))->orderBy('name')->get();
        $academicSessions = AcademicSession::with('university')->orderByDesc('id')->get();

        return view('admin.assign-scholarship', compact(
            'scholarship', 'applicationsCount', 'universities', 'academicSessions', 'assigned', 'applicationsByUniversity'
        ));
    }

    public function assign(Request $request, Scholarship $scholarship)
    {
        $this->ensureCentralAdmin($request);

        $firstAssignment = $scholarship->isUnassigned();

        $validated = $request->validate([
            'university_id' => 'required|integer|exists:universities,id',
            'available_seats' => 'nullable|integer|min:0',
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'confirm_move' => 'nullable|boolean',
        ]);
        $universityId = (int) $validated['university_id'];

        if ($scholarship->isAssignedTo($universityId)) {
            throw ValidationException::withMessages(['university_id' => 'This scholarship is already assigned to that university.']);
        }

        // An academic session belongs to one university, so it can only be
        // chosen on the first assignment.
        $sessionId = $firstAssignment ? ($validated['academic_session_id'] ?? null) : $scholarship->academic_session_id;
        if ($firstAssignment) {
            $error = $this->affiliationError(['university_id' => $universityId, 'academic_session_id' => $sessionId]);
            if ($error) {
                throw ValidationException::withMessages(['academic_session_id' => $error]);
            }

            $applicationsCount = $scholarship->applications()->count();
            if ($applicationsCount > 0 && empty($validated['confirm_move'])) {
                throw ValidationException::withMessages([
                    'confirm_move' => 'This scholarship already has ' . $applicationsCount . ' application(s). Please confirm: those applications will be reviewed by the administrators of the university you assign (or of the student\'s own university when it is assigned). Their content and status are not changed.',
                ]);
            }
        }

        $seats = array_key_exists('available_seats', $validated)
            ? $validated['available_seats']
            : ($firstAssignment ? $scholarship->available_seats : null);

        $sessionCleared = false;
        DB::transaction(function () use ($scholarship, $universityId, $seats, $firstAssignment, $sessionId, &$sessionCleared) {
            $assignment = $this->currentAssignment($scholarship);
            $assignment[$universityId] = $seats;

            if ($firstAssignment) {
                $scholarship->update(['academic_session_id' => $sessionId]);
            } elseif ($scholarship->academic_session_id) {
                // Now shared by several universities: a single university's
                // session no longer applies.
                $scholarship->update(['academic_session_id' => null]);
                $sessionCleared = true;
            }
            $scholarship->syncUniversities($assignment);
        });

        $name = University::whereKey($universityId)->value('name') ?? 'the selected university';

        return redirect()->route('admin.unassigned-scholarships.assign-form', $scholarship->id)
            ->with('success', "Scholarship assigned to {$name} successfully!"
                . ($sessionCleared ? ' Its academic session restriction was cleared because it is now shared by several universities.' : ''));
    }

    public function unassign(Request $request, Scholarship $scholarship, University $university)
    {
        $this->ensureCentralAdmin($request);

        if (!$scholarship->isAssignedTo($university->id)) {
            abort(404);
        }

        DB::transaction(function () use ($scholarship, $university) {
            $assignment = $this->currentAssignment($scholarship);
            unset($assignment[$university->id]);

            // The session belonged to the removed university.
            $sessionUniversityId = $scholarship->academicSession?->university_id;
            if ($sessionUniversityId !== null && (int) $sessionUniversityId === $university->id) {
                $scholarship->update(['academic_session_id' => null]);
            }
            $scholarship->syncUniversities($assignment);
        });

        return redirect()->route('admin.unassigned-scholarships.assign-form', $scholarship->id)
            ->with('success', "{$university->name} was removed from this scholarship. Its students can no longer see or apply for it; existing applications are kept.");
    }

    /** @return array<int, int|null> university id => seats */
    private function currentAssignment(Scholarship $scholarship): array
    {
        return $scholarship->universities()->get()
            ->mapWithKeys(fn ($u) => [(int) $u->id => $u->pivot->available_seats])
            ->all();
    }
}
