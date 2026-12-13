<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InterviewMark extends Model
{
    use HasFactory;

    protected $table = 'interview_marks';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    protected $fillable = [
        'student_id',
        'panel_id',
        'marks',
    ];

    protected $casts = [
        'marks' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function panel()
    {
        return $this->belongsTo(Panel::class, 'panel_id');
    }
}