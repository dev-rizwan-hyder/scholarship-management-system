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
 * Central-admin-only workflow for assigning scholarships that were left
 * unassigned (all pre-Phase-3 scholarships). Nothing is guessed: the admin
 * explicitly picks the university (and optionally academic session)
 * and confirms after reviewing the impact on existing applications.
 * Applications and student profiles are never moved by this workflow.
 */
class UnassignedScholarshipController extends Controller
{
    use UniversityScope;

    public function index(Request $request)
    {
        $this->ensureCentralAdmin($request);

        $scholarships = Scholarship::query()
            ->with('category')
            ->withCount('applications')
            ->unassigned()
            ->when($request->input('q'), fn($q, $term) => $q->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")->orWhere('scholarship_code', 'like', "%{$term}%");
            }))
            ->when($request->input('category_id'), fn($q, $id) => $q->where('category_id', $id))
            ->when($request->input('status'), fn($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = ScholarshipCategory::orderBy('name')->get();

        return view('admin.unassigned-scholarships', compact('scholarships', 'categories'));
    }

    public function assignForm(Request $request, Scholarship $scholarship)
    {
        $this->ensureCentralAdmin($request);

        if (!$scholarship->isUnassigned()) {
            return redirect()->route('admin.unassigned-scholarships.index')
                ->withErrors(['scholarship' => 'This scholarship is already assigned to a university. Use the normal scholarship edit form to change its affiliation.']);
        }

        $scholarship->load(['category', 'academicSession']);
        $applicationsCount = $scholarship->applications()->count();
        $universities = University::orderBy('name')->get();
        $academicSessions = AcademicSession::with('university')->orderByDesc('id')->get();

        return view('admin.assign-scholarship', compact(
            'scholarship', 'applicationsCount', 'universities', 'academicSessions'
        ));
    }

    public function assign(Request $request, Scholarship $scholarship)
    {
        $this->ensureCentralAdmin($request);

        if (!$scholarship->isUnassigned()) {
            abort(404);
        }

        $validated = $request->validate([
            'university_id' => 'required|integer|exists:universities,id',
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'confirm_move' => 'nullable|boolean',
        ]);

        $error = $this->affiliationError([
            'university_id' => $validated['university_id'],
            'academic_session_id' => $validated['academic_session_id'] ?? null,
        ]);
        if ($error) {
            throw ValidationException::withMessages(['academic_session_id' => $error]);
        }

        $applicationsCount = $scholarship->applications()->count();
        if ($applicationsCount > 0 && empty($validated['confirm_move'])) {
            throw ValidationException::withMessages([
                'confirm_move' => 'This scholarship already has ' . $applicationsCount . ' application(s). Please confirm: those applications will be reviewed by the administrators of the university you assign (or of the student\'s own university when it is assigned). Their content and status are not changed.',
            ]);
        }

        DB::transaction(function () use ($scholarship, $validated) {
            $scholarship->update(['academic_session_id' => $validated['academic_session_id'] ?? null]);
            $scholarship->syncUniversities([(int) $validated['university_id'] => $scholarship->available_seats]);
        });

        return redirect()->route('admin.scholarships.show', $scholarship->id)
            ->with('success', 'Scholarship assigned to ' . ($scholarship->fresh()->university?->name ?? 'the selected university') . ' successfully!');
    }
}
