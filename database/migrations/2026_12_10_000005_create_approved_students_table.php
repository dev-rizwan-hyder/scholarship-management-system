<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('approved_students', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->integer('application_id');
            $table->integer('student_id');
            $table->integer('scholarship_id');
            $table->timestamp('approved_at')->useCurrent();

            $table->index('application_id');
            $table->index('student_id');
            $table->index('scholarship_id');

            $table->foreign('application_id', 'approved_students_ibfk_1')
                ->references('id')->on('applications');
            $table->foreign('student_id', 'approved_students_ibfk_2')
                ->references('id')->on('users');
            $table->foreign('scholarship_id', 'approved_students_ibfk_3')
                ->references('id')->on('scholarships');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approved_students');
    }
};
