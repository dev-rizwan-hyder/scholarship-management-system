<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_merit_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merit_list_id');
            $table->integer('application_id');
            $table->integer('student_id');
            $table->decimal('academic_percentage', 6, 2)->nullable();
            $table->decimal('interview_percentage', 6, 2)->nullable();
            $table->decimal('academic_contribution', 6, 2)->nullable();
            $table->decimal('interview_contribution', 6, 2)->nullable();
            $table->decimal('final_merit_score', 6, 2)->nullable();
            $table->unsignedInteger('merit_rank')->nullable();
            $table->string('tie_group', 80)->nullable();
            $table->string('assessment_status', 20)->default('incomplete')->index();
            $table->timestamps();

            $table->unique(['merit_list_id', 'application_id'], 'merit_entry_unique');
            $table->index(['merit_list_id', 'merit_rank']);

            $table->foreign('merit_list_id')->references('id')->on('scholarship_merit_lists')->cascadeOnDelete();
            $table->foreign('application_id')->references('id')->on('applications')->cascadeOnDelete();
            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_merit_entries');
    }
};
