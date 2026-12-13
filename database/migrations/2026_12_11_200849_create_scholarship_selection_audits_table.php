<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_selection_audits', function (Blueprint $table) {
            $table->id();
            $table->integer('scholarship_id')->nullable();
            $table->unsignedBigInteger('university_id')->nullable();
            $table->unsignedBigInteger('merit_list_id')->nullable();
            $table->integer('application_id')->nullable();
            $table->unsignedBigInteger('merit_entry_id')->nullable();
            $table->integer('actor_id')->nullable();
            $table->string('action', 60)->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['scholarship_id', 'created_at']);
            $table->index(['merit_list_id', 'created_at']);
            $table->index('university_id');

            $table->foreign('scholarship_id')->references('id')->on('scholarships')->cascadeOnDelete();
            $table->foreign('university_id')->references('id')->on('universities')->nullOnDelete();
            $table->foreign('merit_list_id')->references('id')->on('scholarship_merit_lists')->cascadeOnDelete();
            $table->foreign('application_id')->references('id')->on('applications')->nullOnDelete();
            $table->foreign('merit_entry_id')->references('id')->on('scholarship_merit_entries')->nullOnDelete();
            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_selection_audits');
    }
};
