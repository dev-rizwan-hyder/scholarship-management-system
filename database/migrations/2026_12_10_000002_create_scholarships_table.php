<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('scholarships', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->string('name', 100)->nullable();
            $table->decimal('min_cgpa', 3, 2)->nullable();
            $table->integer('max_income')->nullable();
            $table->integer('min_semester')->nullable();
            $table->integer('max_age')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarships');
    }
};
