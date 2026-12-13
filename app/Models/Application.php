<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory;

    protected $table = 'applications';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    protected $fillable = [
        'student_id',
        'scholarship_id',
        'university_id',
        'status',
        'rejection_reason',
        'payslip',
        'marksheet',
    ];

    protected $casts = [
        'university_id' => 'integer',
        'status' => 'string',
    ];

    protected static function booted(): void
    {
        // Callers that do not state the university (seeders, legacy paths)
        // get the student's university when the scholarship is assigned to
        // it, otherwise the scholarship's (single) university.
        static::creating(function (Application $application) {
            if ($application->university_id || !$application->scholarship_id) {
                return;
            }
            $scholarship = Scholarship::find($application->scholarship_id);
            if (!$scholarship) {
                return;
            }
            $studentUniversityId = StudentProfile::where('user_id', $application->student_id)->value('university_id');
            if ($studentUniversityId && $scholarship->isAssignedTo((int) $studentUniversityId)) {
                $application->university_id = (int) $studentUniversityId;
            } elseif ($scholarship->university_id) {
                $application->university_id = (int) $scholarship->university_id;
            }
        });
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function scholarship()
    {
        return $this->belongsTo(Scholarship::class, 'scholarship_id');
    }

    /** University the student applied through (fixed at submission). */
    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    /**
     * University responsible for this application. Falls back to the
     * scholarship's mirror for rows that predate per-application tracking.
     */
    public function universityId(): ?int
    {
        if ($this->university_id) {
            return (int) $this->university_id;
        }

        return $this->scholarship?->university_id ? (int) $this->scholarship->university_id : null;
    }

    public function scopeForUniversity($query, ?int $universityId)
    {
        return $query->where('applications.university_id', (int) $universityId);
    }

    public function documents()
    {
        return $this->hasMany(Document::class, 'application_id');
    }

    public function approvedStudent()
    {
        return $this->hasOne(ApprovedStudent::class, 'application_id');
    }

    public function meritEntries()
    {
        return $this->hasMany(ScholarshipMeritEntry::class, 'application_id');
    }

    public function selectionDecisions()
    {
        return $this->hasMany(ScholarshipSelectionDecision::class, 'application_id');
    }
}