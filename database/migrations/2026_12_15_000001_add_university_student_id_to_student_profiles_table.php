<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The ID the student's university issued them (roll / registration number),
 * entered on the student's profile and checked during university verification.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('student_profiles', 'university_student_id')) {
                $table->string('university_student_id', 50)->nullable()->after('university_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('student_profiles', 'university_student_id')) {
                $table->dropColumn('university_student_id');
            }
        });
    }
};
