<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One candidate row in a merit list. Scores are a snapshot taken at
 * generation time and are never recalculated afterwards.
 */
class ScholarshipMeritEntry extends Model
{
    use HasFactory;

    protected $table = 'scholarship_merit_entries';

    public const ASSESSMENT_STATUSES = ['complete', 'incomplete', 'invalid'];

    protected $fillable = [
        'merit_list_id', 'application_id', 'student_id',
        'academic_percentage', 'interview_percentage',
        'academic_contribution', 'interview_contribution', 'final_merit_score',
        'merit_rank', 'tie_group', 'assessment_status', 'assessment_details',
    ];

    protected $casts = [
        'academic_percentage' => 'decimal:2',
        'interview_percentage' => 'decimal:2',
        'academic_contribution' => 'decimal:2',
        'interview_contribution' => 'decimal:2',
        'final_merit_score' => 'decimal:2',
        'merit_rank' => 'integer',
        'assessment_details' => 'array',
    ];

    public function meritList()
    {
        return $this->belongsTo(ScholarshipMeritList::class, 'merit_list_id');
    }

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function decisions()
    {
        return $this->hasMany(ScholarshipSelectionDecision::class, 'merit_entry_id')->orderByDesc('id');
    }

    /** Latest recorded decision (rows are append-only history). */
    public function currentDecision()
    {
        return $this->hasOne(ScholarshipSelectionDecision::class, 'merit_entry_id')->where('is_current', true);
    }

    public function isComplete(): bool
    {
        return $this->assessment_status === 'complete';
    }
}
