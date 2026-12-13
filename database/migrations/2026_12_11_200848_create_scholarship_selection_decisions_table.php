<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_selection_decisions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merit_entry_id');
            $table->integer('application_id');
            $table->integer('scholarship_id');
            $table->unsignedBigInteger('university_id')->nullable();
            $table->string('decision', 20)->index();
            $table->text('decision_reason')->nullable();
            $table->integer('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            // pending = recommendation (university admin); final = approved (seat-consuming when selected)
            $table->string('committee_approval_status', 20)->default('pending')->index();
            $table->boolean('is_current')->default(true)->index();
            $table->timestamps();

            $table->index(['scholarship_id', 'decision', 'committee_approval_status', 'is_current'], 'selection_seat_idx');
            $table->index('merit_entry_id');

            $table->foreign('merit_entry_id')->references('id')->on('scholarship_merit_entries')->cascadeOnDelete();
            $table->foreign('application_id')->references('id')->on('applications')->cascadeOnDelete();
            $table->foreign('scholarship_id')->references('id')->on('scholarships')->cascadeOnDelete();
            $table->foreign('university_id')->references('id')->on('universities')->nullOnDelete();
            $table->foreign('decided_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_selection_decisions');
    }
};
