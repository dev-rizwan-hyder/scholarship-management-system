<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One scholarship may be assigned to several universities (Super Admin).
 *
 * - scholarship_university: the assignment, with a seat count per
 *   university (null = unlimited). This is now the source of truth.
 * - applications.university_id: the university the student applied
 *   through, fixed at submission; drives per-university review, merit
 *   lists and seats.
 * - merit list version uniqueness now includes the university, because a
 *   shared scholarship has a separate merit list per university.
 *
 * scholarships.university_id / available_seats stay as summary mirrors
 * (first assigned university / total seats) for backward compatibility.
 * Forward-only, additive; existing single-university data is copied, never
 * removed.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('scholarship_university')) {
            Schema::create('scholarship_university', function (Blueprint $table) {
                $table->id();
                $table->integer('scholarship_id');
                $table->unsignedBigInteger('university_id');
                $table->unsignedInteger('available_seats')->nullable();
                $table->timestamps();

                $table->unique(['scholarship_id', 'university_id'], 'scholarship_university_unique');
                $table->index('university_id');
                $table->foreign('scholarship_id')->references('id')->on('scholarships')->cascadeOnDelete();
                $table->foreign('university_id')->references('id')->on('universities');
            });
        }

        // Copy existing single-university assignments with their seats.
        DB::statement('INSERT INTO scholarship_university (scholarship_id, university_id, available_seats, created_at, updated_at)
            SELECT s.id, s.university_id, s.available_seats, NOW(), NOW()
            FROM scholarships s
            WHERE s.university_id IS NOT NULL
              AND NOT EXISTS (SELECT 1 FROM scholarship_university su WHERE su.scholarship_id = s.id AND su.university_id = s.university_id)');

        if (!Schema::hasColumn('applications', 'university_id')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->unsignedBigInteger('university_id')->nullable()->after('scholarship_id');
                $table->index('university_id');
                $table->foreign('university_id')->references('id')->on('universities')->nullOnDelete();
            });
        }

        // Existing applications were made to single-university scholarships.
        DB::statement('UPDATE applications a JOIN scholarships s ON s.id = a.scholarship_id
            SET a.university_id = s.university_id
            WHERE a.university_id IS NULL AND s.university_id IS NOT NULL');

        // Merit lists / selection records created before this change belong
        // to the scholarship's single university; record it explicitly so
        // per-university lists, seats and scoping stay consistent.
        foreach (['scholarship_merit_lists', 'scholarship_selection_decisions', 'scholarship_selection_audits'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'university_id')) {
                DB::statement("UPDATE {$table} t JOIN scholarships s ON s.id = t.scholarship_id
                    SET t.university_id = s.university_id
                    WHERE t.university_id IS NULL AND s.university_id IS NOT NULL");
            }
        }

        $indexes = collect(DB::select('SHOW INDEX FROM scholarship_merit_lists'))->pluck('Key_name')->unique();
        if (!$indexes->contains('merit_list_university_version_unique')) {
            Schema::table('scholarship_merit_lists', function (Blueprint $table) {
                $table->unique(['scholarship_id', 'university_id', 'academic_session_id', 'version'], 'merit_list_university_version_unique');
            });
        }
        if ($indexes->contains('merit_list_version_unique')) {
            Schema::table('scholarship_merit_lists', function (Blueprint $table) {
                $table->dropUnique('merit_list_version_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::table('scholarship_merit_lists', function (Blueprint $table) {
            $table->unique(['scholarship_id', 'academic_session_id', 'version'], 'merit_list_version_unique');
            $table->dropUnique('merit_list_university_version_unique');
        });
        Schema::table('applications', function (Blueprint $table) {
            $table->dropForeign(['university_id']);
            $table->dropColumn('university_id');
        });
        Schema::dropIfExists('scholarship_university');
    }
};
