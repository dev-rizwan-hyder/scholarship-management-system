<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * University profile verification for students.
 *
 * verification_status: NULL = not submitted (no university selected yet),
 * 'pending' = awaiting the university admin, 'approved', 'rejected'.
 * Independent of users.is_active (account), applications.status and
 * selection decisions.
 *
 * Backfill (no automatic approvals): existing profiles that already name a
 * university become 'pending' so their university admin reviews them;
 * profiles without a university stay NULL (not submitted). Existing
 * applications, interviews and merit records are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('student_profiles', 'verification_status')) {
                $table->enum('verification_status', ['pending', 'approved', 'rejected'])->nullable()->after('academic_year');
                $table->index('verification_status');
            }
            if (!Schema::hasColumn('student_profiles', 'verification_submitted_at')) {
                $table->timestamp('verification_submitted_at')->nullable()->after('verification_status');
            }
            if (!Schema::hasColumn('student_profiles', 'verified_by')) {
                $table->integer('verified_by')->nullable()->after('verification_submitted_at');
                $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('student_profiles', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verified_by');
            }
            if (!Schema::hasColumn('student_profiles', 'verification_rejection_reason')) {
                $table->string('verification_rejection_reason', 500)->nullable()->after('verified_at');
            }
        });

        DB::table('student_profiles')
            ->whereNotNull('university_id')
            ->whereNull('verification_status')
            ->update(['verification_status' => 'pending', 'verification_submitted_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('student_profiles', 'verified_by')) {
                $table->dropForeign(['verified_by']);
            }
            foreach (['verification_rejection_reason', 'verified_at', 'verified_by', 'verification_submitted_at'] as $column) {
                if (Schema::hasColumn('student_profiles', $column)) {
                    $table->dropColumn($column);
                }
            }
            if (Schema::hasColumn('student_profiles', 'verification_status')) {
                $table->dropIndex(['verification_status']);
                $table->dropColumn('verification_status');
            }
        });
    }
};
