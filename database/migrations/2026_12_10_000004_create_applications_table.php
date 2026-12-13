<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->integer('student_id')->nullable();
            $table->integer('scholarship_id')->nullable();
            $table->enum('status', ['Pending', 'Approved', 'Rejected'])->nullable()->default('Pending');
            $table->string('payslip', 255)->nullable();
            $table->string('marksheet', 255)->nullable();

            $table->unique(['student_id', 'scholarship_id'], 'student_id');
            $table->index('scholarship_id');

            $table->foreign('student_id', 'applications_ibfk_1')
                ->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('scholarship_id', 'applications_ibfk_2')
                ->references('id')->on('scholarships')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
