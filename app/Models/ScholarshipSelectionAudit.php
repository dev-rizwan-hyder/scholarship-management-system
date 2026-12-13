<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Immutable audit trail for merit/selection events (created_at only).
 */
class ScholarshipSelectionAudit extends Model
{
    use HasFactory;

    protected $table = 'scholarship_selection_audits';

    public const UPDATED_AT = null;

    protected $fillable = [
        'scholarship_id', 'university_id', 'merit_list_id', 'application_id',
        'merit_entry_id', 'actor_id', 'action', 'old_values', 'new_values', 'reason',
    ];

    protected $casts = [
        'scholarship_id' => 'integer',
        'university_id' => 'integer',
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function scholarship()
    {
        return $this->belongsTo(Scholarship::class, 'scholarship_id');
    }

    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    public function meritList()
    {
        return $this->belongsTo(ScholarshipMeritList::class, 'merit_list_id');
    }

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    public function meritEntry()
    {
        return $this->belongsTo(ScholarshipMeritEntry::class, 'merit_entry_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
