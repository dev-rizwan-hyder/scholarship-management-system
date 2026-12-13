<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_budgets', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year', 20)->unique();
            $table->decimal('total_amount', 15, 2);
            $table->string('currency', 3)->default('PKR');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_budgets');
    }
};
