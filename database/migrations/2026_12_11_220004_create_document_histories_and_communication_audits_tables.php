<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_histories', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->integer('document_id');
            $table->string('action', 30);
            $table->integer('actor_id')->nullable();
            $table->string('old_file_path', 255)->nullable();
            $table->string('new_file_path', 255)->nullable();
            $table->string('old_doc_type', 50)->nullable();
            $table->string('new_doc_type', 50)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('document_id');
            $table->index('actor_id');
        });

        Schema::create('communication_audits', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->integer('actor_id')->nullable();
            $table->integer('recipient_id')->nullable();
            $table->string('action', 60);
            $table->string('subject_type', 60)->nullable();
            $table->integer('subject_id')->nullable();
            $table->integer('university_id')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('action');
            $table->index(['subject_type', 'subject_id']);
            $table->index('actor_id');
            $table->index('recipient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communication_audits');
        Schema::dropIfExists('document_histories');
    }
};
