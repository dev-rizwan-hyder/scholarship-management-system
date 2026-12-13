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
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('university_id')->nullable()->after('user_id');
            $table->unsignedBigInteger('campus_id')->nullable()->after('university_id');
            $table->unsignedBigInteger('faculty_id')->nullable()->after('campus_id');
            $table->unsignedBigInteger('department_id')->nullable()->after('faculty_id');
            $table->unsignedBigInteger('degree_program_id')->nullable()->after('department_id');
            $table->unsignedBigInteger('academic_session_id')->nullable()->after('degree_program_id');
            $table->string('academic_year', 50)->nullable()->after('semester');

            $table->foreign('university_id', 'profiles_university_fk')->references('id')->on('universities')->nullOnDelete();
            $table->foreign('campus_id', 'profiles_campus_fk')->references('id')->on('campuses')->nullOnDelete();
            $table->foreign('faculty_id', 'profiles_faculty_fk')->references('id')->on('faculties')->nullOnDelete();
            $table->foreign('department_id', 'profiles_department_fk')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('degree_program_id', 'profiles_program_fk')->references('id')->on('degree_programs')->nullOnDelete();
            $table->foreign('academic_session_id', 'profiles_session_fk')->references('id')->on('academic_sessions')->nullOnDelete();

            $table->index('university_id');
            $table->index('department_id');
            $table->index('degree_program_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropForeign('profiles_university_fk');
            $table->dropForeign('profiles_campus_fk');
            $table->dropForeign('profiles_faculty_fk');
            $table->dropForeign('profiles_department_fk');
            $table->dropForeign('profiles_program_fk');
            $table->dropForeign('profiles_session_fk');
            $table->dropColumn([
                'university_id', 'campus_id', 'faculty_id', 'department_id',
                'degree_program_id', 'academic_session_id', 'academic_year',
            ]);
        });
    }
};
