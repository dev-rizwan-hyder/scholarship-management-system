<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit trail for Phase 5 communications (notifications, messages,
 * document reviews). Message content and file bytes are never stored.
 */
class CommunicationAudit extends Model
{
    use HasFactory;

    protected $table = 'communication_audits';

    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_id', 'recipient_id', 'action', 'subject_type', 'subject_id',
        'university_id', 'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'actor_id' => 'integer',
        'recipient_id' => 'integer',
        'subject_id' => 'integer',
        'university_id' => 'integer',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function university()
    {
        return $this->belongsTo(University::class, 'university_id');
    }
}
