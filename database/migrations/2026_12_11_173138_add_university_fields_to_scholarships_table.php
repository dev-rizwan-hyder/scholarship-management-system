<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Existing scholarships stay unassigned (all nullable, no backfill
        // guessing) until an administrator assigns them in Phase 3 forms.
        Schema::table('scholarships', function (Blueprint $table) {
            $table->unsignedBigInteger('university_id')->nullable()->after('category_id');
            $table->unsignedBigInteger('department_id')->nullable()->after('university_id');
            $table->unsignedBigInteger('degree_program_id')->nullable()->after('department_id');
            $table->unsignedBigInteger('academic_session_id')->nullable()->after('degree_program_id');

            // Restrict: a university with scholarships cannot be hard-deleted.
            $table->foreign('university_id', 'scholarships_university_fk')->references('id')->on('universities')->restrictOnDelete();
            $table->foreign('department_id', 'scholarships_department_fk')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('degree_program_id', 'scholarships_program_fk')->references('id')->on('degree_programs')->nullOnDelete();
            $table->foreign('academic_session_id', 'scholarships_session_fk')->references('id')->on('academic_sessions')->nullOnDelete();

            $table->index('university_id');
            $table->index('department_id');
            $table->index('degree_program_id');
            $table->index('academic_session_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropForeign('scholarships_university_fk');
            $table->dropForeign('scholarships_department_fk');
            $table->dropForeign('scholarships_program_fk');
            $table->dropForeign('scholarships_session_fk');
            $table->dropColumn(['university_id', 'department_id', 'degree_program_id', 'academic_session_id']);
        });
    }
};
