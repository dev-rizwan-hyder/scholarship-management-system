<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_merit_lists', function (Blueprint $table) {
            $table->id();
            $table->integer('scholarship_id');
            $table->unsignedBigInteger('university_id')->nullable();
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->unsignedSmallInteger('version');
            $table->unsignedTinyInteger('academic_weight');
            $table->unsignedTinyInteger('interview_weight');
            $table->json('scoring_configuration_snapshot')->nullable();
            $table->string('status', 20)->default('generated')->index();
            $table->unsignedInteger('total_candidates')->default(0);
            $table->unsignedInteger('ranked_candidates')->default(0);
            $table->integer('generated_by')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->integer('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->integer('published_by')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['scholarship_id', 'academic_session_id', 'version'], 'merit_list_version_unique');
            $table->index(['scholarship_id', 'status']);
            $table->index('university_id');

            $table->foreign('scholarship_id')->references('id')->on('scholarships')->cascadeOnDelete();
            $table->foreign('university_id')->references('id')->on('universities')->nullOnDelete();
            $table->foreign('academic_session_id')->references('id')->on('academic_sessions')->nullOnDelete();
            $table->foreign('generated_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('published_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_merit_lists');
    }
};
