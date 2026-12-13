<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScholarshipBudget extends Model
{
    use HasFactory;

    protected $table = 'scholarship_budgets';

    protected $fillable = [
        'academic_year',
        'total_amount',
        'currency',
        'description',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
    ];

    public function allocations()
    {
        return $this->hasMany(ScholarshipBudgetAllocation::class, 'scholarship_budget_id');
    }

    /** The budget of the most recent academic year (e.g. '2026-27'). */
    public function scopeCurrent($query)
    {
        return $query->orderByDesc('academic_year')->orderByDesc('id');
    }

    public static function currentBudget(): ?self
    {
        return static::current()->first();
    }
}
