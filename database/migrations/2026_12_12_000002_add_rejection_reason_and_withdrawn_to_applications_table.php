<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('rejection_reason', 500)->nullable()->after('status');
        });

        // Phase 5.1 withdrawal keeps the row (history preserved) with a
        // terminal Withdrawn status instead of deleting the application.
        Schema::table('applications', function (Blueprint $table) {
            $table->enum('status', ['Pending', 'Approved', 'Rejected', 'Withdrawn'])
                ->nullable()->default('Pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('rejection_reason');
        });
    }
};
