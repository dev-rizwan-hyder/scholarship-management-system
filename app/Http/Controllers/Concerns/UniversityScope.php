<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AcademicSession;
use Illuminate\Http\Request;

/**
 * University-level data isolation helpers shared by central-admin and
 * university-admin controllers.
 *
 * - Central admin (role=admin): unrestricted across universities.
 * - University admin (role=university_admin): hard-scoped to
 *   users.university_id; any attempt to reach another university's
 *   record is answered with 404 so existence is not leaked.
 */
trait UniversityScope
{
    /** Route-name prefix for the current portal ('admin' or 'university_admin'). */
    protected function universityRoutePrefix(): string
    {
        return auth()->user()?->isUniversityAdmin() ? 'university_admin' : 'admin';
    }

    /** The university id a university admin is locked to; null for central admin. */
    protected function scopedUniversityId(): ?int
    {
        $user = auth()->user();

        return $user?->isUniversityAdmin() ? ($user->university_id ? (int) $user->university_id : 0) : null;
    }

    /**
     * Student ids assigned to the given teacher (teacher_student).
     * Phase 5 least-privilege: teachers may only access records of
     * assigned students (profiles, applications, documents, messages,
     * approved-student rows), outside their panel/mark workflows.
     */
    protected function teacherAssignedStudentIds(int $teacherId): array
    {
        return \App\Models\TeacherStudent::where('teacher_id', $teacherId)
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected function canTeacherAccessStudent(\App\Models\User $teacher, int $studentId): bool
    {
        return \App\Models\TeacherStudent::where('teacher_id', $teacher->id)
            ->where('student_id', $studentId)
            ->exists();
    }

    protected function ensureManager(Request $request): void
    {
        $user = auth()->user();

        // Deactivated accounts and university admins without an assigned
        // university may not perform management operations.
        if (!$user?->canManageScholarships()
            || !$user->isActive()
            || ($user->isUniversityAdmin() && !$user->university_id)) {
            abort(403, 'Unauthorized');
        }
    }

    protected function ensureCentralAdmin(Request $request): void
    {
        if (!auth()->user()?->isAdmin()) {
            if ($request->expectsJson()) {
                abort(response()->json(['message' => 'Unauthorized'], 403));
            }
            abort(403);
        }
    }

    /**
     * Abort with 404 when a university admin touches another university's record.
     */
    protected function ensureUniversityAccess(?int $universityId): void
    {
        if (auth()->user()?->isUniversityAdmin()) {
            if ($universityId === null || (int) $universityId !== (int) auth()->user()->university_id) {
                abort(404);
            }
        }
    }

    /**
     * A university admin may read/work on a scholarship only when it is
     * assigned to their university (possibly alongside others). 404 otherwise.
     */
    protected function ensureScholarshipVisible(\App\Models\Scholarship $scholarship): void
    {
        if (auth()->user()?->isUniversityAdmin()
            && !$scholarship->isAssignedTo(auth()->user()->university_id ? (int) auth()->user()->university_id : null)) {
            abort(404);
        }
    }

    /**
     * Changing a scholarship's own settings (details, weights, status,
     * deletion) affects every assigned university, so a university admin may
     * do it only for a scholarship assigned to their university alone.
     * Shared scholarships are managed by the Super Admin.
     */
    protected function ensureScholarshipEditable(\App\Models\Scholarship $scholarship): void
    {
        $this->ensureScholarshipVisible($scholarship);
        if (auth()->user()?->isUniversityAdmin() && $scholarship->isShared()) {
            abort(403, 'This scholarship is shared with other universities and can only be changed by the Super Admin.');
        }
    }

    /**
     * University whose part of a scholarship is being worked on (merit list,
     * reports): a university admin is always forced to their own university;
     * a central admin may pick one of the assigned universities.
     */
    protected function scholarshipUniversityFor(Request $request, \App\Models\Scholarship $scholarship): ?int
    {
        if (auth()->user()?->isUniversityAdmin()) {
            $this->ensureScholarshipVisible($scholarship);

            return (int) auth()->user()->university_id;
        }

        return $request->filled('university_id') ? (int) $request->input('university_id') : null;
    }

    /**
     * Resolve the owning university for a write: university admins are always
     * forced to their own university (request input is ignored).
     */
    protected function resolveUniversityId(Request $request, ?int $fallback = null): ?int
    {
        if (auth()->user()?->isUniversityAdmin()) {
            return auth()->user()->university_id ? (int) auth()->user()->university_id : null;
        }

        $value = $request->input('university_id', $fallback);

        return $value === null || $value === '' ? null : (int) $value;
    }

    /**
     * Cross-university consistency check for affiliation ids.
     * Returns an error message, or null when consistent.
     * Recognised keys: university_id, academic_session_id.
     */
    protected function affiliationError(array $values): ?string
    {
        $universityId = isset($values['university_id']) && $values['university_id'] !== ''
            ? (int) $values['university_id'] : null;

        if (!empty($values['academic_session_id']) && $universityId !== null) {
            $session = AcademicSession::find($values['academic_session_id']);
            if ($session && (int) $session->university_id !== $universityId) {
                return 'The selected academic session does not belong to the selected university.';
            }
        }

        return null;
    }
}
