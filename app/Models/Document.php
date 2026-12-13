<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $table = 'documents';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    public const STATUSES = ['pending', 'verified', 'rejected'];

    protected $fillable = [
        'application_id',
        'doc_type',
        'file_path',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'updated_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function histories()
    {
        return $this->hasMany(DocumentHistory::class, 'document_id')->orderByDesc('id');
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isPending(): bool
    {
        return ($this->status ?? 'pending') === 'pending';
    }
}
