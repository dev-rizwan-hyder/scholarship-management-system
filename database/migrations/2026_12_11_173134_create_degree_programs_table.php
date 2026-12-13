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
        Schema::create('degree_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('faculty_id');
            $table->unsignedBigInteger('department_id');
            $table->string('name', 150);
            $table->string('code', 50);
            $table->enum('degree_level', ['Associate', 'Bachelor', 'Master', 'MPhil', 'PhD']);
            $table->unsignedInteger('duration')->nullable();
            $table->unsignedInteger('total_semesters')->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->unique(['university_id', 'code']);
            $table->index('faculty_id');
            $table->index('department_id');
            $table->index('status');

            // Composite FK: department (and its faculty) must belong to this
            // program's university.
            $table->foreign(['university_id', 'faculty_id', 'department_id'], 'degree_programs_department_university_fk')
                ->references(['university_id', 'faculty_id', 'id'])->on('departments')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('degree_programs');
    }
};
