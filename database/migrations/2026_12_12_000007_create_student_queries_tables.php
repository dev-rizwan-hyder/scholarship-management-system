<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Replace the Phase 5 messaging system with student queries.
 *
 * Historical preservation: any existing messages rows that carry a
 * student_id are migrated into one query per student (subject
 * "Scholarship inquiry" — legacy messages had no subject), with each
 * message becoming a reply in chronological order. Rows without a
 * student_id, or whose student no longer exists, cannot be migrated
 * and are dropped with the messages table. A pre-migration database
 * backup should be taken before running this migration in production
 * (down() recreates the messages table EMPTY and does not restore rows).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_queries', function (Blueprint $table) {
            $table->id();
            // users.id is a legacy INT column, so match its type exactly.
            $table->integer('student_id');
            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('subject', 150);
            $table->enum('status', ['open', 'replied', 'resolved'])->default('open');
            $table->timestamps();
            $table->index(['student_id', 'status']);
            $table->index('status');
        });

        Schema::create('student_query_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_query_id')->constrained('student_queries')->cascadeOnDelete();
            $table->integer('sender_id');
            $table->foreign('sender_id')->references('id')->on('users')->cascadeOnDelete();
            $table->text('message');
            $table->timestamp('created_at')->nullable();
            $table->index('student_query_id');
        });

        if (Schema::hasTable('messages')) {
            $messages = DB::table('messages')
                ->whereNotNull('student_id')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            foreach ($messages->groupBy('student_id') as $studentId => $thread) {
                if (!DB::table('users')->where('id', $studentId)->exists()) {
                    continue;
                }

                $last = $thread->last();
                // Legacy rows with a NULL sender were administration-to-student.
                $status = ($last->sender_id !== null && (int) $last->sender_id === (int) $studentId)
                    ? 'open'
                    : 'replied';

                $queryId = DB::table('student_queries')->insertGetId([
                    'student_id' => $studentId,
                    'subject' => 'Scholarship inquiry',
                    'status' => $status,
                    'created_at' => $thread->first()->created_at,
                    'updated_at' => $last->created_at,
                ]);

                foreach ($thread as $message) {
                    $senderId = $message->sender_id ?? $message->recipient_id ?? $studentId;
                    if (!DB::table('users')->where('id', $senderId)->exists()) {
                        $senderId = $studentId;
                    }

                    DB::table('student_query_replies')->insert([
                        'student_query_id' => $queryId,
                        'sender_id' => $senderId,
                        'message' => $message->content,
                        'created_at' => $message->created_at,
                    ]);
                }
            }

            Schema::dropIfExists('messages');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_query_replies');
        Schema::dropIfExists('student_queries');

        // Recreate the legacy messages table EMPTY (rows are not restored;
        // use the pre-migration backup for that).
        if (!Schema::hasTable('messages')) {
            Schema::create('messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->nullable();
                $table->unsignedBigInteger('sender_id')->nullable();
                $table->unsignedBigInteger('recipient_id')->nullable();
                $table->text('content');
                $table->boolean('read_status')->default(false);
                $table->timestamps();
                $table->index('sender_id');
                $table->index('recipient_id');
            });
        }
    }
};
