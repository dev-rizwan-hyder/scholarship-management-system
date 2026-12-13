<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherStudent extends Model
{
    use HasFactory;

    protected $table = 'teacher_student';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    protected $fillable = [
        'teacher_id',
        'student_id',
        'panel_id',
        'assigned_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function panel()
    {
        return $this->belongsTo(Panel::class, 'panel_id');
    }

    /**
     * The panel this assignment belongs to: the explicitly assigned
     * panel when set, otherwise the teacher's first panel (legacy
     * rows created before panel_id existed).
     */
    public function resolvedPanel(): ?Panel
    {
        if ($this->panel) {
            return $this->panel;
        }

        $teacherPanel = $this->teacher?->teacherPanels?->sortBy('id')->first();

        return $teacherPanel?->panel;
    }
}