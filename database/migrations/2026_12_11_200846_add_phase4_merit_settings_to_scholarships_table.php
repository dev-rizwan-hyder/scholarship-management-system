<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            // Merit settings (Phase 4). Existing scholarships receive the
            // documented defaults: 60 academic / 40 interview.
            $table->unsignedTinyInteger('academic_weight')->default(60)->after('available_seats');
            $table->unsignedTinyInteger('interview_weight')->default(40)->after('academic_weight');
            $table->string('academic_scoring_method', 30)->default('cgpa_linear')->after('interview_weight');
            $table->decimal('cgpa_scale_max', 4, 2)->default(4.00)->after('academic_scoring_method');
            $table->unsignedSmallInteger('interview_max_per_question')->default(100)->after('cgpa_scale_max');
            $table->string('tie_breaking_method', 40)->default('academic_then_interview')->after('interview_max_per_question');
        });
    }

    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn([
                'academic_weight', 'interview_weight', 'academic_scoring_method',
                'cgpa_scale_max', 'interview_max_per_question', 'tie_breaking_method',
            ]);
        });
    }
};
