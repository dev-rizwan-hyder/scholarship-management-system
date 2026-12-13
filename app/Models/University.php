<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class University extends Model
{
    use HasFactory;

    protected $table = 'universities';

    protected $fillable = [
        'name', 'code', 'logo', 'type', 'description', 'website', 'email', 'phone',
        'country', 'province', 'city', 'address', 'established_year', 'accreditation', 'status',
    ];

    protected $casts = [
        'established_year' => 'integer',
    ];

    public function academicSessions()
    {
        return $this->hasMany(AcademicSession::class, 'university_id');
    }

    /** Scholarships assigned to this university (one scholarship may be shared). */
    public function scholarships()
    {
        return $this->belongsToMany(Scholarship::class, 'scholarship_university', 'university_id', 'scholarship_id')
            ->withPivot('available_seats')
            ->withTimestamps();
    }

    /** Applications submitted through this university. */
    public function applications()
    {
        return $this->hasMany(Application::class, 'university_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'university_id');
    }

    public function universityAdmins()
    {
        return $this->users()->where('role', 'university_admin');
    }

    public function studentProfiles()
    {
        return $this->hasMany(StudentProfile::class, 'university_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
