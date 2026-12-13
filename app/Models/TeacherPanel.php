<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherPanel extends Model
{
    use HasFactory;

    protected $table = 'teacher_panel';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    protected $fillable = [
        'teacher_id',
        'panel_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function panel()
    {
        return $this->belongsTo(Panel::class, 'panel_id');
    }
}