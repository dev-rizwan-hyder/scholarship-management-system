<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    protected $table = 'users';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'university_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'university_id' => 'integer',
        ];
    }

    public function studentProfile()
    {
        return $this->hasOne(StudentProfile::class, 'user_id');
    }

    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    public function applications()
    {
        return $this->hasMany(Application::class, 'student_id');
    }

    public function interviewMarks()
    {
        return $this->hasMany(InterviewMark::class, 'student_id');
    }

    public function teacherPanels()
    {
        return $this->hasMany(TeacherPanel::class, 'teacher_id');
    }

    public function assignedStudents()
    {
        return $this->hasMany(TeacherStudent::class, 'teacher_id');
    }

    public function teacherStudentMarks()
    {
        return $this->hasMany(TeacherStudentMark::class, 'teacher_id');
    }

    /**
     * Marks where this user is the student being evaluated.
     * (Previously referenced as `student.marks` by TeacherStudentMarkController.)
     */
    public function marks()
    {
        return $this->hasMany(TeacherStudentMark::class, 'student_id');
    }

    /**
     * Teacher assignments where this user is the assigned student.
     * (Previously referenced as `teacherStudents` by TeacherStudentController.)
     */
    public function teacherAssignments()
    {
        return $this->hasMany(TeacherStudent::class, 'student_id');
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isUniversityAdmin()
    {
        return $this->role === 'university_admin';
    }

    /** Central admins and university admins alike may manage scholarships (scoped). */
    public function canManageScholarships()
    {
        return $this->isAdmin() || $this->isUniversityAdmin();
    }

    public function isTeacher()
    {
        return $this->role === 'teacher';
    }

    /** Role name shown to people ("teacher" accounts are Panelists). */
    public function roleLabel(): string
    {
        return match ($this->role) {
            'teacher' => 'Panelist',
            'university_admin' => 'University Admin',
            default => ucfirst(str_replace('_', ' ', (string) $this->role)),
        };
    }

    public function isStudent()
    {
        return $this->role === 'student';
    }

    /**
     * Scholarship access gate: a student may browse/apply only once their
     * university profile is approved by that university's admin. (Account
     * activation is a separate concept: see isActive().)
     */
    public function hasVerifiedUniversityProfile(): bool
    {
        if (!$this->isStudent()) {
            return false;
        }
        $profile = $this->relationLoaded('studentProfile') ? $this->studentProfile : $this->studentProfile()->first();

        return (bool) $profile?->isVerificationApproved();
    }

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }
}