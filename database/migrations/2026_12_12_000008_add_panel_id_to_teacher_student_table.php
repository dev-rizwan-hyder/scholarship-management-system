<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Interview assignment workflow repair: teacher_student linked a
 * student to a teacher, but not to the selected interview panel.
 * Schedules live on the panel, so without this column the assigned
 * panel had to be guessed as the teacher's first panel — wrong when
 * a teacher serves on multiple panels. Nullable + nullOnDelete keeps
 * every existing row valid (code falls back to the teacher's first
 * panel for legacy rows with a null panel_id).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('teacher_student', function (Blueprint $table) {
            $table->integer('panel_id')->nullable()->after('student_id');
            $table->index('panel_id', 'teacher_student_panel_index');
            $table->foreign('panel_id', 'teacher_student_panel_fk')
                ->references('id')->on('panels')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('teacher_student', function (Blueprint $table) {
            $table->dropForeign('teacher_student_panel_fk');
            $table->dropIndex('teacher_student_panel_index');
            $table->dropColumn('panel_id');
        });
    }
};
