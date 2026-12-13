<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScholarshipBudgetAllocation extends Model
{
    use HasFactory;

    protected $table = 'scholarship_budget_allocations';

    protected $fillable = [
        'scholarship_budget_id',
        'university_id',
        'allocated_amount',
        'description',
    ];

    protected $casts = [
        'allocated_amount' => 'decimal:2',
    ];

    public function budget()
    {
        return $this->belongsTo(ScholarshipBudget::class, 'scholarship_budget_id');
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }
}
