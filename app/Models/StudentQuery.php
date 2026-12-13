<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentQuery extends Model
{
    use HasFactory;

    protected $table = 'student_queries';

    public const STATUSES = ['open', 'replied', 'resolved'];

    protected $fillable = [
        'student_id',
        'subject',
        'status',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function replies()
    {
        return $this->hasMany(StudentQueryReply::class, 'student_query_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved';
    }
}
