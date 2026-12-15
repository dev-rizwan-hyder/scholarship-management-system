<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StudentProfileController extends Controller
{
    use UniversityScope;

    public function index(\Illuminate\Http\Request $request)
    {
        $user = Auth::user();
        $perPage = $this->validatedPerPage($request);

        $query = StudentProfile::with(['user', 'university', 'academicSession']);

        if ($user->isUniversityAdmin()) {
            $query->where('university_id', $user->university_id);
        } elseif ($user->isTeacher()) {
            // Phase 5 least-privilege: assigned students only.
            $query->whereIn('user_id', $this->teacherAssignedStudentIds($user->id) ?: [0]);
        } elseif (!$user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        $query->when($request->filled('q'), function ($q) use ($request) {
            $term = '%' . $request->input('q') . '%';
            $q->whereHas('user', fn ($s) => $s->where('name', 'like', $term)->orWhere('email', 'like', $term));
        })->orderByDesc('id');

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->isStudent()) {
            return response()->json(['message' => 'Only students can create profiles'], 403);
        }

        if ($user->studentProfile) {
            return response()->json(['message' => 'Profile already exists'], 409);
        }

        $validated = $this->validateProfile($request);

        // Verification rules: saving with a university submits the profile
        // for university verification (status is never client-controlled).
        $profile = app(\App\Services\StudentVerificationService::class)->saveStudentChanges($user, $validated);

        return response()->json($profile, 201);
    }

    /**
     * Self-service web form (Phase 5.1 UI completion): create or update
     * the authenticated student's own profile, reusing validateProfile().
     */
    public function upsertMine(Request $request)
    {
        $user = Auth::user();
        if (!$user?->isStudent()) {
            abort(403, 'Unauthorized');
        }

        $existed = (bool) $user->studentProfile;
        $wasStatus = $user->studentProfile?->verification_status;
        $validated = $this->validateProfile($request, $user->studentProfile);

        $profile = app(\App\Services\StudentVerificationService::class)->saveStudentChanges($user, $validated);

        if ($request->expectsJson()) {
            return response()->json($profile, $existed ? 200 : 201);
        }

        $message = match (true) {
            $wasStatus === null && $profile->isVerificationPending() => 'Your profile was saved and submitted to your university for verification.',
            $wasStatus === 'approved' && $profile->isVerificationPending() => 'Your profile was saved. Because verified details changed, your university must verify your profile again.',
            $profile->isVerificationRejected() => 'Your profile was saved. When your corrections are complete, click "Resubmit for Verification".',
            default => 'Your profile has been saved successfully.',
        };

        return redirect()->route('profile.index')->with('success', $message);
    }

    /** Student resubmits a rejected profile for university verification. */
    public function resubmitMine(Request $request)
    {
        $user = Auth::user();
        if (!$user?->isStudent()) {
            abort(403, 'Unauthorized');
        }

        $profile = app(\App\Services\StudentVerificationService::class)->resubmit($user);

        if ($request->expectsJson()) {
            return response()->json($profile);
        }

        return redirect()->route('student.dashboard')->with('success', 'Your profile was resubmitted for verification.');
    }

    public function show(StudentProfile $studentProfile)
    {
        $user = Auth::user();

        if ($user->isUniversityAdmin()) {
            $this->ensureUniversityAccess($studentProfile->university_id ? (int) $studentProfile->university_id : null);
        } elseif ($user->isTeacher()) {
            if (!$this->canTeacherAccessStudent($user, (int) $studentProfile->user_id)) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        } elseif (!$user->isAdmin() && $studentProfile->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($studentProfile->load(['user', 'university', 'academicSession']));
    }

    public function update(Request $request, StudentProfile $studentProfile)
    {
        $user = Auth::user();

        if ($user->isUniversityAdmin()) {
            $this->ensureUniversityAccess($studentProfile->university_id ? (int) $studentProfile->university_id : null);
        } elseif ($user->isTeacher()) {
            // Final audit: teachers may only edit profiles of students
            // assigned to them (previously any teacher could alter any
            // student's CGPA/profile, which feeds merit generation).
            $assigned = \App\Models\TeacherStudent::where('teacher_id', $user->id)
                ->where('student_id', $studentProfile->user_id)
                ->exists();
            if (!$assigned) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        } elseif (!$user->isAdmin() && $studentProfile->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $this->validateProfile($request, $studentProfile);

        if ($user->isStudent()) {
            // Own profile: verification rules (university locked once submitted,
            // edits to an approved profile require re-verification).
            return response()->json(app(\App\Services\StudentVerificationService::class)->saveStudentChanges($user, $validated));
        }

        $studentProfile->update($validated);
        return response()->json($studentProfile->fresh());
    }

    public function destroy(StudentProfile $studentProfile)
    {
        $user = Auth::user();

        if ($user->isUniversityAdmin()) {
            $this->ensureUniversityAccess($studentProfile->university_id ? (int) $studentProfile->university_id : null);
        } elseif (!$user->isAdmin() && $studentProfile->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $studentProfile->delete();
        return response()->json(null, 204);
    }

    private function validateProfile(Request $request, ?StudentProfile $profile = null): array
    {
        $validated = $request->validate([
            'father_income' => 'nullable|integer|min:0',
            'cgpa' => 'nullable|numeric|between:0,4.00',
            'academic_percentage' => 'nullable|numeric|between:0,100',
            'semester' => 'nullable|integer|min:1',
            'age' => 'nullable|integer|min:1',
            // Students may only pick an active university (this used to be
            // enforced at signup, before the profile moved to after login).
            'university_id' => ['nullable', 'integer', Auth::user()?->isStudent()
                ? \Illuminate\Validation\Rule::exists('universities', 'id')->where('status', 'active')
                : \Illuminate\Validation\Rule::exists('universities', 'id')],
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'academic_year' => 'nullable|string|max:50',
            'university_student_id' => 'nullable|string|max:50',
        ]);

        // A university admin can never reassign a student to another
        // university through the profile API: force their own university.
        if (Auth::user()?->isUniversityAdmin()) {
            $validated['university_id'] = (int) Auth::user()->university_id;
        }

        $affiliation = array_merge(
            $profile ? $profile->only(['university_id', 'academic_session_id']) : [],
            array_intersect_key($validated, array_flip(['university_id', 'academic_session_id']))
        );

        if ($error = $this->affiliationError($affiliation)) {
            throw ValidationException::withMessages(['university_id' => $error]);
        }

        return $validated;
    }
}