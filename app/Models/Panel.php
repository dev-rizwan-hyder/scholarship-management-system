<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Panel extends Model
{
    use HasFactory;

    protected $table = 'panels';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    protected $fillable = [
        'panel_name',
        'university_id',
        'interview_location',
        'panel_date',
        'panel_start',
        'panel_end',
    ];

    protected $casts = [
        'panel_date' => 'date',
        'panel_start' => 'string',
        'panel_end' => 'string',
    ];

    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    public function interviewMarks()
    {
        return $this->hasMany(InterviewMark::class, 'panel_id');
    }

    public function teacherPanels()
    {
        return $this->hasMany(TeacherPanel::class, 'panel_id');
    }
}