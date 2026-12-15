<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    use HasFactory;

    protected $table = 'student_profiles';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'father_income',
        'cgpa',
        'academic_percentage',
        'semester',
        'age',
        'university_id',
        'university_student_id',
        'academic_session_id',
        'academic_year',
        // Verification columns: request payloads can never reach them —
        // every write path passes a validator-filtered array that excludes
        // these keys, and StudentVerificationService whitelists student
        // input. Status changes go through StudentVerificationService.
        'verification_status',
        'verification_submitted_at',
        'verified_by',
        'verified_at',
        'verification_rejection_reason',
    ];

    /** University profile verification lifecycle (NULL = not submitted). */
    public const VERIFICATION_STATUSES = ['pending', 'approved', 'rejected'];

    protected $casts = [
        'verification_submitted_at' => 'datetime',
        'verified_at' => 'datetime',
        'father_income' => 'integer',
        'cgpa' => 'decimal:2',
        'academic_percentage' => 'decimal:2',
        'semester' => 'integer',
        'age' => 'integer',
        'university_id' => 'integer',
        'academic_session_id' => 'integer',
    ];

    protected static function booted(): void
    {
        // Integrity rule: verification is tied to ONE university. Whenever
        // the university changes (student, admin correction, API), any
        // previous approval/rejection is discarded and the profile returns
        // to Pending for the new university's admin — approval is never
        // silently transferred between universities.
        static::updating(function (StudentProfile $profile) {
            if (!$profile->isDirty('university_id')) {
                return;
            }
            $previousStatus = $profile->getOriginal('verification_status');
            $previousUniversity = $profile->getOriginal('university_id');
            $profile->verification_status = $profile->university_id ? 'pending' : null;
            $profile->verification_submitted_at = $profile->university_id ? now() : null;
            $profile->verified_by = null;
            $profile->verified_at = null;
            $profile->verification_rejection_reason = null;

            app(\App\Services\CommunicationAuditService::class)->log(
                auth()->user(),
                'student_profile_university_changed',
                $profile->user,
                'student_profile',
                (int) $profile->id,
                $profile->university_id ? (int) $profile->university_id : null,
                [
                    'old_university_id' => $previousUniversity,
                    'new_university_id' => $profile->university_id,
                    'old_verification_status' => $previousStatus,
                    'new_verification_status' => $profile->verification_status,
                ]
            );
        });
    }

    public function isVerificationApproved(): bool
    {
        return $this->verification_status === 'approved' && $this->university_id !== null;
    }

    public function isVerificationPending(): bool
    {
        return $this->verification_status === 'pending';
    }

    public function isVerificationRejected(): bool
    {
        return $this->verification_status === 'rejected';
    }

    /** Has the student submitted a university for verification at least once? */
    public function verificationSubmitted(): bool
    {
        return $this->verification_status !== null;
    }

    public function verificationLabel(): string
    {
        return match ($this->verification_status) {
            'approved' => 'Approved',
            'pending' => 'Pending Verification',
            'rejected' => 'Rejected',
            default => 'Not Submitted',
        };
    }

    public function verificationBadge(): string
    {
        return match ($this->verification_status) {
            'approved' => 'success',
            'pending' => 'warning text-dark',
            'rejected' => 'danger',
            default => 'secondary',
        };
    }

    /** Profile fields a student fills in (completeness is separate from verification). */
    public const COMPLETENESS_FIELDS = [
        'university_id' => 'University',
        'cgpa' => 'CGPA',
        'semester' => 'Semester',
        'age' => 'Age',
        'father_income' => 'Father yearly income',
        'university_student_id' => 'University ID',
    ];

    /** @return array{filled: int, total: int, missing: array<string>} */
    public function completeness(): array
    {
        $missing = [];
        foreach (self::COMPLETENESS_FIELDS as $field => $label) {
            if ($this->{$field} === null || $this->{$field} === '') {
                $missing[] = $label;
            }
        }
        $total = count(self::COMPLETENESS_FIELDS);

        return ['filled' => $total - count($missing), 'total' => $total, 'missing' => $missing];
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }
}