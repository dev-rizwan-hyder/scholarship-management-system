<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification;

/**
 * Database notification record (Phase 5). Rows are created by
 * NotificationService with a per-recipient dedupe_key so the same
 * logical event is never delivered twice to the same user.
 */
class Notification extends DatabaseNotification
{
    protected $table = 'notifications';

    protected $fillable = [
        'id', 'type', 'notifiable_type', 'notifiable_id', 'data', 'dedupe_key', 'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
    ];

    public function title(): ?string
    {
        return $this->data['title'] ?? null;
    }

    public function body(): ?string
    {
        return $this->data['body'] ?? null;
    }

    public function url(): ?string
    {
        return $this->data['url'] ?? null;
    }
}
