<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\AcademicSession;
use App\Models\StudentProfile;
use App\Models\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Web management of student academic affiliations.
 *
 * Central admin: global. University admin: students of their own university
 * only, and their university assignment can never be changed here (forced).
 * Only affiliation fields are updated — CGPA/income/age are preserved.
 */
class StudentAffiliationController extends Controller
{
    use UniversityScope;

    public function index(Request $request)
    {
        $this->ensureManager($request);

        $profiles = StudentProfile::query()
            ->with(['user', 'university', 'academicSession'])
            ->when($this->scopedUniversityId() !== null, fn($q) => $q->where('university_id', $this->scopedUniversityId()))
            ->when($request->input('university_id') === 'unassigned', fn($q) => $q->whereNull('university_id'))
            ->when($request->input('university_id') && $request->input('university_id') !== 'unassigned', fn($q, $id) => $q->where('university_id', $id))
            ->when($request->input('q'), fn($q, $term) => $q->whereHas('user', function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%");
            }))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $universities = $this->universityOptions();
        $routePrefix = $this->universityRoutePrefix();

        return view('students.index', compact('profiles', 'universities', 'routePrefix'));
    }

    public function edit(Request $request, StudentProfile $profile)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($profile->university_id ? (int) $profile->university_id : null);

        [$universities, $academicSessions] = $this->affiliationOptions();
        $routePrefix = $this->universityRoutePrefix();
        $profile->load(['user', 'university']);

        return view('students.affiliation', compact(
            'profile', 'universities', 'academicSessions', 'routePrefix'
        ));
    }

    public function update(Request $request, StudentProfile $profile)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($profile->university_id ? (int) $profile->university_id : null);

        $validated = $request->validate([
            'university_id' => 'nullable|integer|exists:universities,id',
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'academic_year' => 'nullable|string|max:50',
            'semester' => 'nullable|integer|min:1|max:20',
        ]);

        // A university admin can never move a student to another university:
        // their submitted university is ignored and forced to their own.
        if (auth()->user()?->isUniversityAdmin()) {
            $validated['university_id'] = (int) auth()->user()->university_id;
        }

        $affiliationKeys = ['university_id', 'academic_session_id'];
        $merged = array_merge(
            $profile->only($affiliationKeys),
            array_intersect_key($validated, array_flip($affiliationKeys))
        );

        $hasChild = !empty($merged['academic_session_id']);
        if ($hasChild && empty($merged['university_id'])) {
            throw ValidationException::withMessages([
                'university_id' => 'Please select a university before assigning an academic session.',
            ]);
        }

        if ($error = $this->affiliationError($merged)) {
            throw ValidationException::withMessages(['university_id' => $error]);
        }

        $oldUniversityId = $profile->university_id ? (int) $profile->university_id : null;

        DB::transaction(function () use ($profile, $validated) {
            // A university change resets verification to Pending for the new
            // university (StudentProfile::booted) — approval never transfers.
            $profile->update($validated);
        });

        $profile->refresh();
        $universityChanged = $oldUniversityId !== ($profile->university_id ? (int) $profile->university_id : null);
        if ($universityChanged && $profile->university_id && $profile->user) {
            $notifications = app(\App\Services\NotificationService::class);
            $stamp = $profile->verification_submitted_at?->timestamp ?? time();
            $notifications->notifyManagers(
                (int) $profile->university_id,
                'profile_verification_request:' . $profile->id . ':' . $stamp,
                'Student profile awaiting verification',
                $profile->user->name . ' was assigned to your university and needs university profile verification.',
                'profile_verification',
                null,
                ['student_name' => $profile->user->name, 'university_name' => $profile->university?->name, 'verification_status' => 'Pending'],
                auth()->user()
            );
            $notifications->sendOnce(
                $profile->user,
                'profile_university_changed:' . $profile->id . ':' . $stamp,
                'Your university was updated',
                'Your university was changed to ' . ($profile->university?->name ?? 'a new university') . '. Your profile must be verified by that university before you can browse or apply for scholarships.',
                'profile_verification',
                route('student.dashboard'),
                ['student_name' => $profile->user->name, 'university_name' => $profile->university?->name, 'verification_status' => 'Pending'],
                auth()->user(),
                (int) $profile->university_id
            );
        }

        return redirect()->route($this->universityRoutePrefix() . '.students.index')
            ->with('success', $universityChanged
                ? 'Student affiliation updated. The university changed, so the profile is now Pending verification by the new university.'
                : 'Student affiliation updated successfully!');
    }

    private function universityOptions()
    {
        if ($this->scopedUniversityId() !== null) {
            return University::where('id', $this->scopedUniversityId())->get();
        }

        return University::orderBy('name')->get();
    }

    private function affiliationOptions(): array
    {
        $scoped = $this->scopedUniversityId();
        $scope = fn($q) => $scoped !== null ? $q->where('university_id', $scoped) : $q;

        return [
            $this->universityOptions(),
            $scope(AcademicSession::query())->with('university')->orderByDesc('id')->get(),
        ];
    }
}
