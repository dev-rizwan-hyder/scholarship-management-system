<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('panels', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->string('panel_name', 50)->nullable();
            $table->time('panel_start');
            $table->time('panel_end');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panels');
    }
};
