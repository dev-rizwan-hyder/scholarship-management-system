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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('faculty_id');
            $table->string('name', 150);
            $table->string('code', 50);
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->unique(['university_id', 'code']);
            $table->unique(['university_id', 'faculty_id', 'id']);
            $table->index('faculty_id');
            $table->index('status');

            // Composite FK: faculty must belong to this department's university.
            $table->foreign(['university_id', 'faculty_id'], 'departments_faculty_university_fk')
                ->references(['university_id', 'id'])->on('faculties')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
