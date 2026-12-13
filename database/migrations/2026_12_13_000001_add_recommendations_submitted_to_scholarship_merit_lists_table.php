<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stage 7 (University Admin review): records when the university admin
 * finished recommending decisions for a merit list under review, so the
 * workflow can distinguish "under university review" from
 * "recommendations submitted — final decision pending".
 *
 * Forward-only and additive: two nullable columns, existing rows keep
 * NULL (= recommendations not yet submitted). No data is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarship_merit_lists', function (Blueprint $table) {
            if (!Schema::hasColumn('scholarship_merit_lists', 'recommendations_submitted_by')) {
                $table->integer('recommendations_submitted_by')->nullable()->after('approved_at');
                $table->foreign('recommendations_submitted_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('scholarship_merit_lists', 'recommendations_submitted_at')) {
                $table->timestamp('recommendations_submitted_at')->nullable()->after('recommendations_submitted_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('scholarship_merit_lists', function (Blueprint $table) {
            if (Schema::hasColumn('scholarship_merit_lists', 'recommendations_submitted_by')) {
                $table->dropForeign(['recommendations_submitted_by']);
                $table->dropColumn('recommendations_submitted_by');
            }
            if (Schema::hasColumn('scholarship_merit_lists', 'recommendations_submitted_at')) {
                $table->dropColumn('recommendations_submitted_at');
            }
        });
    }
};
