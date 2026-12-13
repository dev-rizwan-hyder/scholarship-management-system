<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicSession extends Model
{
    use HasFactory;

    protected $table = 'academic_sessions';

    protected $fillable = [
        'university_id', 'name', 'academic_year', 'start_date', 'end_date',
        'application_open_date', 'application_close_date',
        'application_status', 'session_status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'application_open_date' => 'date',
        'application_close_date' => 'date',
    ];

    public const SESSION_STATUSES = ['draft', 'upcoming', 'active', 'completed', 'archived'];
    public const APPLICATION_STATUSES = ['open', 'closed'];

    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    /**
     * Whether scholarship applications are accepted under this session right
     * now: the session must not be draft/archived, applications must be open,
     * and today must fall inside the optional application window.
     */
    public function acceptsApplications(): bool
    {
        if (in_array($this->session_status, ['draft', 'archived'], true)) {
            return false;
        }
        if ($this->application_status !== 'open') {
            return false;
        }
        if ($this->application_open_date && now()->lt($this->application_open_date)) {
            return false;
        }
        if ($this->application_close_date && now()->gt($this->application_close_date)) {
            return false;
        }

        return true;
    }

    public function scholarships()
    {
        return $this->hasMany(Scholarship::class, 'academic_session_id');
    }

    public function studentProfiles()
    {
        return $this->hasMany(StudentProfile::class, 'academic_session_id');
    }
}
