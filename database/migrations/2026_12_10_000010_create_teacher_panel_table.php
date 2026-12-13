<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('teacher_panel', function (Blueprint $table) {
            $table->integer('id')->autoIncrement()->primary();
            $table->integer('teacher_id');
            $table->integer('panel_id');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['teacher_id', 'panel_id'], 'teacher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_panel');
    }
};
