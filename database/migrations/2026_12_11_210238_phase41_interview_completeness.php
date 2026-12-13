<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 4.1: reliably distinguish an unassessed question from an
     * explicitly awarded zero.
     *
     * Representation chosen: q1/q2/q3 are nullable with NO default.
     * - NULL  = question not assessed yet (blank form field)
     * - 0     = teacher explicitly awarded zero
     * - 1..N  = awarded marks
     *
     * Legacy rows were written with blank inputs coerced to 0 and a
     * column DEFAULT of 0, so a stored legacy 0 is ambiguous (genuine
     * zero vs never assessed). Those zeros are converted to NULL
     * (conservative: treated as unassessed; a teacher can re-enter an
     * explicit zero). Positive legacy values could only come from real
     * entry and are preserved. Nothing is deleted.
     */
    public function up(): void
    {
        Schema::table('teacher_student_marks', function (Blueprint $table) {
            $table->integer('q1')->nullable()->default(null)->change();
            $table->integer('q2')->nullable()->default(null)->change();
            $table->integer('q3')->nullable()->default(null)->change();
        });

        DB::table('teacher_student_marks')
            ->where('q1', 0)->update(['q1' => null]);
        DB::table('teacher_student_marks')
            ->where('q2', 0)->update(['q2' => null]);
        DB::table('teacher_student_marks')
            ->where('q3', 0)->update(['q3' => null]);

        DB::statement('UPDATE teacher_student_marks SET total = COALESCE(q1, 0) + COALESCE(q2, 0) + COALESCE(q3, 0)');

        Schema::table('scholarship_merit_entries', function (Blueprint $table) {
            $table->json('assessment_details')->nullable()->after('assessment_status');
        });
    }

    public function down(): void
    {
        Schema::table('scholarship_merit_entries', function (Blueprint $table) {
            $table->dropColumn('assessment_details');
        });

        // Restore legacy shape: unassessed questions read back as 0.
        DB::table('teacher_student_marks')
            ->whereNull('q1')->update(['q1' => 0]);
        DB::table('teacher_student_marks')
            ->whereNull('q2')->update(['q2' => 0]);
        DB::table('teacher_student_marks')
            ->whereNull('q3')->update(['q3' => 0]);

        Schema::table('teacher_student_marks', function (Blueprint $table) {
            $table->integer('q1')->nullable()->default(0)->change();
            $table->integer('q2')->nullable()->default(0)->change();
            $table->integer('q3')->nullable()->default(0)->change();
        });
    }
};
