<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('interview_marks', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->integer('student_id')->nullable();
            $table->integer('panel_id')->nullable();
            $table->integer('marks')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_marks');
    }
};
