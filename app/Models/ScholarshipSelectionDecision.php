<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only selection decision history for a merit entry. Exactly one
 * row per entry has is_current=true. committee_approval_status 'final'
 * rows are official decisions; 'pending' rows are recommendations.
 */
class ScholarshipSelectionDecision extends Model
{
    use HasFactory;

    protected $table = 'scholarship_selection_decisions';

    public const DECISIONS = ['selected', 'waiting_list', 'not_selected', 'disqualified'];

    public const APPROVAL_STATUSES = ['pending', 'final'];

    protected $fillable = [
        'merit_entry_id', 'application_id', 'scholarship_id', 'university_id',
        'decision', 'decision_reason', 'decided_by', 'decided_at',
        'committee_approval_status', 'is_current',
    ];

    protected $casts = [
        'scholarship_id' => 'integer',
        'university_id' => 'integer',
        'decided_at' => 'datetime',
        'is_current' => 'boolean',
    ];

    public function meritEntry()
    {
        return $this->belongsTo(ScholarshipMeritEntry::class, 'merit_entry_id');
    }

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    public function scholarship()
    {
        return $this->belongsTo(Scholarship::class, 'scholarship_id');
    }

    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    public function decidedBy()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isFinal(): bool
    {
        return $this->committee_approval_status === 'final';
    }

    public function consumesSeat(): bool
    {
        return $this->is_current && $this->isFinal() && $this->decision === 'selected';
    }
}
