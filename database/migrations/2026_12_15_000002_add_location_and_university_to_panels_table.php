<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Interview panels get a location (venue / room / online link) and the
 * university hosting the interviews. Both are optional; deleting a
 * university only clears it from its panels.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('panels', function (Blueprint $table) {
            if (!Schema::hasColumn('panels', 'interview_location')) {
                $table->string('interview_location', 255)->nullable()->after('panel_end');
            }
            if (!Schema::hasColumn('panels', 'university_id')) {
                $table->unsignedBigInteger('university_id')->nullable()->after('panel_name');
                $table->foreign('university_id', 'panels_university_fk')->references('id')->on('universities')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('panels', function (Blueprint $table) {
            if (Schema::hasColumn('panels', 'university_id')) {
                $table->dropForeign('panels_university_fk');
                $table->dropColumn('university_id');
            }
            if (Schema::hasColumn('panels', 'interview_location')) {
                $table->dropColumn('interview_location');
            }
        });
    }
};
