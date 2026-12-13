<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            // Existing documents default to 'pending' — they are NOT
            // implicitly verified.
            $table->string('status', 20)->default('pending')->after('file_path');
            $table->integer('reviewed_by')->nullable()->after('status');
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->string('rejection_reason', 500)->nullable()->after('reviewed_at');
            $table->timestamp('updated_at')->nullable()->after('rejection_reason');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'reviewed_by', 'reviewed_at', 'rejection_reason', 'updated_at']);
        });
    }
};
