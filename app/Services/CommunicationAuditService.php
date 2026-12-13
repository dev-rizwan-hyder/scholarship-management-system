<?php

namespace App\Services;

use App\Models\CommunicationAudit;
use App\Models\User;

class CommunicationAuditService
{
    /**
     * Record a communication event. Content/bytes are never stored —
     * only actor, recipient, action and subject identifiers/metadata.
     */
    public function log(?User $actor, string $action, ?User $recipient = null, ?string $subjectType = null, ?int $subjectId = null, ?int $universityId = null, array $metadata = []): CommunicationAudit
    {
        return CommunicationAudit::create([
            'actor_id' => $actor?->id,
            'recipient_id' => $recipient?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'university_id' => $universityId ?? $recipient?->university_id ?? $actor?->university_id,
            'metadata' => $metadata ?: null,
        ]);
    }
}
