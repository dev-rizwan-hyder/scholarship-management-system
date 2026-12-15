<?php

namespace App\Services;

use App\Models\CommunicationAudit;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * University profile verification (student onboarding).
 *
 *   NULL (not submitted) --submit--> pending --approve--> approved
 *                                       \--reject--> rejected --resubmit--> pending
 *
 * Any university change resets to pending (StudentProfile::booted), and a
 * student editing an approved profile sends it back to pending for
 * re-verification. Only the profile's own university admin, or the Super
 * Admin, may approve/reject. History lives in communication_audits
 * (subject_type 'student_profile'), the system's existing audit trail.
 */
class StudentVerificationService
{
    /** Fields a student may edit themselves (university excluded once submitted). */
    public const STUDENT_EDITABLE = ['father_income', 'cgpa', 'academic_percentage', 'semester', 'age', 'academic_year', 'academic_session_id', 'university_student_id'];

    public function __construct(
        private NotificationService $notifications,
        private CommunicationAuditService $audits,
    ) {
    }

    /**
     * Apply a student's own profile changes with the verification rules:
     * - university can be chosen only before the first submission;
     * - first save with a university submits the profile (pending);
     * - editing an approved profile returns it to pending (re-verification);
     * - a rejected profile stays rejected until the student resubmits.
     */
    public function saveStudentChanges(User $student, array $validated): StudentProfile
    {
        // Whitelist: a student can only ever set their own profile fields,
        // never verification columns.
        $validated = array_intersect_key($validated, array_flip([...self::STUDENT_EDITABLE, 'university_id']));
        $profile = StudentProfile::firstOrNew(['user_id' => $student->id]);

        if ($profile->exists && $profile->verificationSubmitted()
            && array_key_exists('university_id', $validated)
            && $validated['university_id'] !== null
            && (int) $validated['university_id'] !== (int) $profile->university_id) {
            throw ValidationException::withMessages([
                'university_id' => 'Your university cannot be changed after your profile was submitted for verification. Please send a Student Query to the scholarship office to request a correction.',
            ]);
        }
        if ($profile->exists && $profile->verificationSubmitted()) {
            unset($validated['university_id']);
        }

        $wasStatus = $profile->exists ? $profile->verification_status : null;

        return DB::transaction(function () use ($profile, $validated, $student, $wasStatus) {
            $profile->fill($validated);
            $academicChanged = $profile->exists && $profile->isDirty(self::STUDENT_EDITABLE);
            $isNew = !$profile->exists;
            $profile->save();

            if ($wasStatus === null && $profile->university_id) {
                // First submission (new profile, or university chosen now).
                $this->markSubmitted($profile, $student, 'student_profile_submitted');
            } elseif ($wasStatus === 'approved' && $academicChanged) {
                $this->markSubmitted($profile, $student, 'student_profile_resubmitted', 'Profile details changed after approval; re-verification required.');
            }

            return $profile->fresh();
        });
    }

    /** Student resubmits a rejected profile after correcting it. */
    public function resubmit(User $student): StudentProfile
    {
        $profile = $student->studentProfile()->first();
        if (!$profile || !$profile->isVerificationRejected()) {
            throw ValidationException::withMessages(['profile' => 'Only a rejected profile can be resubmitted for verification.']);
        }
        if (!$profile->university_id) {
            throw ValidationException::withMessages(['university_id' => 'Please select your university before resubmitting.']);
        }

        return DB::transaction(fn () => $this->markSubmitted($profile, $student, 'student_profile_resubmitted'));
    }

    public function approve(StudentProfile $profile, User $actor): StudentProfile
    {
        return DB::transaction(function () use ($profile, $actor) {
            $profile = StudentProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
            $this->ensureCanReview($profile, $actor);
            if (!$profile->isVerificationPending()) {
                throw ValidationException::withMessages(['status' => 'Only a profile pending verification can be approved.']);
            }

            $profile->forceFill([
                'verification_status' => 'approved',
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'verification_rejection_reason' => null,
            ])->save();

            $this->audits->log($actor, 'student_profile_approved', $profile->user, 'student_profile', (int) $profile->id, (int) $profile->university_id);
            if ($profile->user) {
                $this->notifications->sendOnce(
                    $profile->user,
                    'profile_verification_approved:' . $profile->id . ':' . $profile->verified_at->timestamp,
                    'University profile approved',
                    'Your university profile with ' . ($profile->university?->name ?? 'your university') . ' has been verified. You can now browse and apply for scholarships available to your university.',
                    'profile_verification',
                    route('student.dashboard'),
                    ['student_name' => $profile->user->name, 'university_name' => $profile->university?->name, 'verification_status' => 'Approved'],
                    $actor,
                    (int) $profile->university_id
                );
            }

            return $profile->fresh();
        });
    }

    public function reject(StudentProfile $profile, User $actor, string $reason): StudentProfile
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A rejection reason is required.']);
        }

        return DB::transaction(function () use ($profile, $actor, $reason) {
            $profile = StudentProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
            $this->ensureCanReview($profile, $actor);
            if (!$profile->isVerificationPending()) {
                throw ValidationException::withMessages(['status' => 'Only a profile pending verification can be rejected.']);
            }

            $profile->forceFill([
                'verification_status' => 'rejected',
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'verification_rejection_reason' => $reason,
            ])->save();

            $this->audits->log($actor, 'student_profile_rejected', $profile->user, 'student_profile', (int) $profile->id, (int) $profile->university_id, ['reason' => $reason]);
            if ($profile->user) {
                $this->notifications->sendOnce(
                    $profile->user,
                    'profile_verification_rejected:' . $profile->id . ':' . $profile->verified_at->timestamp,
                    'University profile not verified',
                    'Your university profile could not be verified. Reason: ' . $reason . ' Please correct your profile and resubmit it for verification.',
                    'profile_verification',
                    route('profile.index'),
                    ['student_name' => $profile->user->name, 'university_name' => $profile->university?->name, 'verification_status' => 'Rejected', 'rejection_reason' => $reason],
                    $actor,
                    (int) $profile->university_id
                );
            }

            return $profile->fresh();
        });
    }

    /**
     * Server-side reviewer check: Super Admin globally; a university admin
     * only for profiles of their own university. Students/teachers never.
     */
    public function ensureCanReview(StudentProfile $profile, User $actor): void
    {
        if ($actor->isAdmin() && $actor->isActive()) {
            return;
        }
        if ($actor->isUniversityAdmin() && $actor->isActive() && $actor->university_id
            && $profile->university_id !== null
            && (int) $profile->university_id === (int) $actor->university_id) {
            return;
        }
        abort(404);
    }

    /** Verification history for a profile (newest first). */
    public function history(StudentProfile $profile): Collection
    {
        return CommunicationAudit::with('actor')
            ->where('subject_type', 'student_profile')
            ->where('subject_id', $profile->id)
            ->orderByDesc('id')
            ->get();
    }

    private function markSubmitted(StudentProfile $profile, User $student, string $action, ?string $note = null): StudentProfile
    {
        $profile->forceFill([
            'verification_status' => 'pending',
            'verification_submitted_at' => now(),
            'verified_by' => null,
            'verified_at' => null,
            'verification_rejection_reason' => null,
        ])->save();

        $universityId = (int) $profile->university_id;
        $this->audits->log($student, $action, $student, 'student_profile', (int) $profile->id, $universityId, $note ? ['note' => $note] : []);

        $resubmitted = $action === 'student_profile_resubmitted';
        $stamp = $profile->verification_submitted_at->timestamp;

        $this->notifications->sendOnce(
            $student,
            'profile_verification_submitted:' . $profile->id . ':' . $stamp,
            $resubmitted ? 'Profile resubmitted for verification' : 'Profile submitted for verification',
            'Your university profile was sent to ' . ($profile->university?->name ?? 'your university') . ' for verification. Scholarship browsing and applications open once it is approved.',
            'profile_verification',
            route('student.dashboard'),
            ['student_name' => $student->name, 'university_name' => $profile->university?->name, 'verification_status' => 'Pending'],
            $student,
            $universityId
        );

        // University admins of the selected university (and Super Admins).
        $this->notifications->notifyManagers(
            $universityId,
            'profile_verification_request:' . $profile->id . ':' . $stamp,
            $resubmitted ? 'Student profile resubmitted' : 'Student profile awaiting verification',
            $student->name . ($resubmitted ? ' resubmitted their university profile for verification.' : ' registered and is waiting for university profile verification.') . ($note ? ' ' . $note : ''),
            'profile_verification',
            null,
            ['student_name' => $student->name, 'university_name' => $profile->university?->name, 'verification_status' => 'Pending'],
            $student
        );

        return $profile->fresh();
    }
}
