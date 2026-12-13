<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Extend the session lifecycle with draft/archived states. Existing
        // values (upcoming/active/completed) are preserved unchanged.
        DB::statement(
            "ALTER TABLE academic_sessions MODIFY session_status ENUM('draft','upcoming','active','completed','archived') NOT NULL DEFAULT 'upcoming'"
        );

        Schema::table('academic_sessions', function (Blueprint $table) {
            // Scholarship application window for this session (nullable =
            // unbounded, matching the existing scholarship date semantics).
            $table->date('application_open_date')->nullable()->after('end_date');
            $table->date('application_close_date')->nullable()->after('application_open_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->dropColumn(['application_open_date', 'application_close_date']);
        });

        DB::statement(
            "ALTER TABLE academic_sessions MODIFY session_status ENUM('upcoming','active','completed') NOT NULL DEFAULT 'upcoming'"
        );
    }
};
