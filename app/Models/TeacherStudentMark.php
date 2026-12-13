<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherStudentMark extends Model
{
    use HasFactory;

    protected $table = 'teacher_student_marks';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    protected $fillable = [
        'teacher_id',
        'student_id',
        'q1',
        'q2',
        'q3',
        'total',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'q1' => 'integer',
        'q2' => 'integer',
        'q3' => 'integer',
        'total' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /** Questions explicitly assessed (Phase 4.1: NULL = unassessed, 0 = awarded zero). */
    public function markedQuestions(): array
    {
        $marked = [];
        foreach (['q1', 'q2', 'q3'] as $index => $field) {
            if ($this->{$field} !== null) {
                $marked[] = $index + 1;
            }
        }
        return $marked;
    }

    public function pendingQuestions(): array
    {
        return array_values(array_diff([1, 2, 3], $this->markedQuestions()));
    }

    public function markedCount(): int
    {
        return count($this->markedQuestions());
    }

    public function isComplete(): bool
    {
        return $this->markedCount() === 3;
    }
}