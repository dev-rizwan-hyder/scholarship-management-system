<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            // Optional 100-point academic percentage, used only when a
            // scholarship configures academic_scoring_method = percentage.
            $table->decimal('academic_percentage', 5, 2)->nullable()->after('cgpa');
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn('academic_percentage');
        });
    }
};
