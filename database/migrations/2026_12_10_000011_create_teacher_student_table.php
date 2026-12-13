<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('teacher_student', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->integer('teacher_id');
            $table->integer('student_id');
            $table->dateTime('assigned_at')->nullable()->useCurrent();

            $table->unique(['teacher_id', 'student_id'], 'unique_teacher_student');
            $table->index('student_id');

            $table->foreign('teacher_id', 'teacher_student_ibfk_1')
                ->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('student_id', 'teacher_student_ibfk_2')
                ->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_student');
    }
};
