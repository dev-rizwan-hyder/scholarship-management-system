<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_budget_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholarship_budget_id')->constrained('scholarship_budgets')->cascadeOnDelete();
            $table->foreignId('university_id')->constrained('universities')->cascadeOnDelete();
            $table->decimal('allocated_amount', 15, 2);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['scholarship_budget_id', 'university_id'], 'budget_university_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_budget_allocations');
    }
};
