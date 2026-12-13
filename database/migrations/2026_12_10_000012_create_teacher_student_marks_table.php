<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('teacher_student_marks', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->integer('teacher_id');
            $table->integer('student_id');
            $table->integer('q1')->nullable()->default(0);
            $table->integer('q2')->nullable()->default(0);
            $table->integer('q3')->nullable()->default(0);
            $table->integer('total')->nullable()->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['teacher_id', 'student_id'], 'teacher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_student_marks');
    }
};
