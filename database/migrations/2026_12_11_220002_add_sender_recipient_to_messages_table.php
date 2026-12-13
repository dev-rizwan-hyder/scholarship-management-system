<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // Legacy rows have no reconstructable sender: sender_id/recipient_id
            // stay NULL for them and the student party is student_id.
            $table->integer('sender_id')->nullable()->after('student_id');
            $table->integer('recipient_id')->nullable()->after('sender_id');
            $table->timestamp('updated_at')->nullable()->after('created_at');
            $table->index('sender_id');
            $table->index('recipient_id');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->integer('student_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Legacy rows that rely on sender/recipient cannot be represented
        // without student_id; restore the column shape first.
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['sender_id']);
            $table->dropIndex(['recipient_id']);
            $table->dropColumn(['sender_id', 'recipient_id', 'updated_at']);
        });
    }
};
