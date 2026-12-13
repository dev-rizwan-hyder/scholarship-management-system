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
        Schema::table('users', function (Blueprint $table) {
            // Account activation flag. Default true so every existing account
            // (admins, teachers, students, university admins) stays usable.
            $table->boolean('is_active')->default(true)->after('university_id');
            $table->index(['role', 'university_id'], 'users_role_university_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_university_idx');
            $table->dropColumn('is_active');
        });
    }
};
