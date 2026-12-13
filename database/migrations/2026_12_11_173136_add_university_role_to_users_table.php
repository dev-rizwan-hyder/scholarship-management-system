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
        // Extend the role enum with university_admin (existing values preserved).
        \Illuminate\Support\Facades\DB::statement(
            "ALTER TABLE users MODIFY role ENUM('admin','university_admin','teacher','student') NULL"
        );

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('university_id')->nullable()->after('role');
            $table->foreign('university_id', 'users_university_fk')
                ->references('id')->on('universities')
                ->nullOnDelete();
            $table->index('university_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('users_university_fk');
            $table->dropIndex(['university_id']);
            $table->dropColumn('university_id');
        });

        \Illuminate\Support\Facades\DB::statement(
            "ALTER TABLE users MODIFY role ENUM('admin','teacher','student') NULL"
        );
    }
};
