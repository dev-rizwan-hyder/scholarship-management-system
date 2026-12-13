<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\StudentProfile;
use App\Models\University;
use App\Services\StudentVerificationService;
use Illuminate\Http\Request;

/**
 * Student Profile Verification (University Admin: own university only;
 * Super Admin: all universities). Approve/reject apply only to profiles
 * pending verification; every action is audited and notified.
 */
class StudentVerificationController extends Controller
{
    use UniversityScope;

    public function __construct(private StudentVerificationService $verification)
    {
    }

    public function index(Request $request)
    {
        $this->ensureManager($request);
        $scoped = $this->scopedUniversityId();

        $status = $request->input('status', 'pending');
        $validStatuses = ['pending', 'approved', 'rejected', 'not_submitted', 'all'];
        if (!in_array($status, $validStatuses, true)) {
            $status = 'pending';
        }

        $base = StudentProfile::query()
            ->whereHas('user', fn ($u) => $u->where('role', 'student'))
            ->when($scoped !== null, fn ($q) => $q->where('university_id', $scoped))
            ->when($scoped === null && $request->filled('university_id'), fn ($q) => $q->where('university_id', (int) $request->input('university_id')));

        $counts = [
            'pending' => (clone $base)->where('verification_status', 'pending')->count(),
            'approved' => (clone $base)->where('verification_status', 'approved')->count(),
            'rejected' => (clone $base)->where('verification_status', 'rejected')->count(),
        ];
        if ($scoped === null) {
            $counts['not_submitted'] = (clone $base)->whereNull('verification_status')->count();
        }

        $profiles = (clone $base)
            ->with(['user', 'university', 'verifiedBy'])
            ->when($status === 'not_submitted', fn ($q) => $q->whereNull('verification_status'))
            ->when(!in_array($status, ['all', 'not_submitted'], true), fn ($q) => $q->where('verification_status', $status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->input('q') . '%';
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderByRaw("CASE WHEN verification_status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('verification_submitted_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('students.verifications.index', [
            'profiles' => $profiles,
            'counts' => $counts,
            'status' => $status,
            'routePrefix' => $this->universityRoutePrefix(),
            'universities' => $scoped === null ? University::orderBy('name')->get(['id', 'name']) : collect(),
            'isCentralAdmin' => $scoped === null,
        ]);
    }

    public function show(Request $request, StudentProfile $profile)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($profile->university_id ? (int) $profile->university_id : null);
        abort_unless($profile->user?->isStudent(), 404);

        $profile->load(['user', 'university', 'academicSession', 'verifiedBy']);
        $applications = $profile->user->applications()->with('scholarship')->orderByDesc('id')->get();

        return view('students.verifications.show', [
            'profile' => $profile,
            'applications' => $applications,
            'history' => $this->verification->history($profile),
            'routePrefix' => $this->universityRoutePrefix(),
            'isCentralAdmin' => auth()->user()->isAdmin(),
        ]);
    }

    public function approve(Request $request, StudentProfile $profile)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($profile->university_id ? (int) $profile->university_id : null);

        $this->verification->approve($profile, auth()->user());

        if ($request->expectsJson()) {
            return response()->json(['data' => $profile->fresh()]);
        }

        return redirect()->route($this->universityRoutePrefix() . '.student-verifications.index')
            ->with('success', ($profile->user?->name ?? 'Student') . "'s profile was approved. They can now browse and apply for scholarships.");
    }

    public function reject(Request $request, StudentProfile $profile)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($profile->university_id ? (int) $profile->university_id : null);

        $validated = $request->validate(['reason' => 'required|string|min:3|max:500'], [
            'reason.required' => 'Please give the student a reason so they can correct their profile.',
        ]);

        $this->verification->reject($profile, auth()->user(), $validated['reason']);

        if ($request->expectsJson()) {
            return response()->json(['data' => $profile->fresh()]);
        }

        return redirect()->route($this->universityRoutePrefix() . '.student-verifications.index')
            ->with('success', ($profile->user?->name ?? 'Student') . "'s profile was rejected. The student has been notified with your reason.");
    }
}
