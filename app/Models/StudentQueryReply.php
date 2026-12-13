<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentQueryReply extends Model
{
    use HasFactory;

    protected $table = 'student_query_replies';

    public $timestamps = false;

    protected $fillable = [
        'student_query_id',
        'sender_id',
        'message',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function studentQuery()
    {
        return $this->belongsTo(StudentQuery::class, 'student_query_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
