<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\ApprovedStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApprovedStudentController extends Controller
{
    use UniversityScope;

    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = $this->validatedPerPage($request);
        $query = ApprovedStudent::with(['student', 'scholarship', 'application'])
            ->when($user->isTeacher(), fn ($q) => $q->whereIn('student_id', $this->teacherAssignedStudentIds($user->id) ?: [0]))
            ->when($user->isUniversityAdmin(), fn ($q) => $q->whereHas('application', fn ($w) => $w->where('university_id', (int) $user->university_id)))
            ->when($user->isStudent(), fn ($q) => $q->where('student_id', $user->id))
            ->when($request->filled('scholarship_id'), fn ($q) => $q->where('scholarship_id', (int) $request->input('scholarship_id')))
            ->orderByDesc('id');

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        if (!Auth::user()?->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'application_id' => 'required|exists:applications,id',
            'student_id' => 'required|exists:users,id',
            'scholarship_id' => 'required|exists:scholarships,id',
        ]);

        $approvedStudent = ApprovedStudent::firstOrCreate(
            ['application_id' => $validated['application_id']],
            $validated
        );
        return response()->json($approvedStudent, 201);
    }

    public function show(ApprovedStudent $approvedStudent)
    {
        $user = Auth::user();
        if ($user->isTeacher() && !$this->canTeacherAccessStudent($user, (int) $approvedStudent->student_id)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->isUniversityAdmin()) {
            $this->ensureUniversityAccess($approvedStudent->application?->universityId() ?? ($approvedStudent->scholarship?->university_id ? (int) $approvedStudent->scholarship->university_id : null));
        } elseif (!$user->isAdmin() && !$user->isTeacher() && $approvedStudent->student_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($approvedStudent->load(['student', 'scholarship', 'application']));
    }

    public function update(Request $request, ApprovedStudent $approvedStudent)
    {
        if (!Auth::user()?->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'application_id' => 'sometimes|exists:applications,id',
            'student_id' => 'sometimes|exists:users,id',
            'scholarship_id' => 'sometimes|exists:scholarships,id',
        ]);

        $approvedStudent->update($validated);
        return response()->json($approvedStudent);
    }

    public function destroy(ApprovedStudent $approvedStudent)
    {
        if (!Auth::user()?->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $approvedStudent->delete();
        return response()->json(null, 204);
    }
}
