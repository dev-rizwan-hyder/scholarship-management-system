<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentHistory extends Model
{
    use HasFactory;

    protected $table = 'document_histories';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    public const ACTIONS = ['uploaded', 'verified', 'rejected', 'replaced', 'updated'];

    protected $fillable = [
        'document_id', 'action', 'actor_id',
        'old_file_path', 'new_file_path', 'old_doc_type', 'new_doc_type',
        'reason', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
