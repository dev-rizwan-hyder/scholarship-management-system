<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Complete removal of the Campus / Faculty / Department / DegreeProgram
 * academic-structure entities. Final structure: University -> Student
 * (users.university_id / student_profiles.university_id), with academic
 * sessions retained.
 *
 * Data impact: the four structure tables and the *_id columns on
 * student_profiles / scholarships are dropped. Universities, users,
 * student profiles (university links), scholarships and all unrelated
 * records are preserved. Scholarship rows that carried a department or
 * degree-program restriction simply lose that restriction (the columns
 * are dropped); no other eligibility rule changes.
 *
 * Rollback limitation: down() recreates the four tables EMPTY with their
 * original basic schema plus the original profile/scholarship columns and
 * foreign keys. Deleted structure records and per-row column values are
 * NOT restored — restore from the pre-migration database backup for that.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Scholarships: drop restriction FKs, then the columns (their
        //    indexes go with the columns in MySQL).
        if (Schema::hasColumn('scholarships', 'department_id')) {
            Schema::table('scholarships', function (Blueprint $table) {
                $table->dropForeign('scholarships_department_fk');
            });
        }
        if (Schema::hasColumn('scholarships', 'degree_program_id')) {
            Schema::table('scholarships', function (Blueprint $table) {
                $table->dropForeign('scholarships_program_fk');
            });
        }
        $scholarshipColumns = array_values(array_filter(
            ['department_id', 'degree_program_id'],
            fn ($column) => Schema::hasColumn('scholarships', $column)
        ));
        if ($scholarshipColumns !== []) {
            Schema::table('scholarships', function (Blueprint $table) use ($scholarshipColumns) {
                $table->dropColumn($scholarshipColumns);
            });
        }

        // 2) Student profiles: drop FKs, then the columns. university_id
        //    and academic_session_id are preserved untouched.
        foreach ([
            'campus_id' => 'profiles_campus_fk',
            'faculty_id' => 'profiles_faculty_fk',
            'department_id' => 'profiles_department_fk',
            'degree_program_id' => 'profiles_program_fk',
        ] as $column => $foreign) {
            if (Schema::hasColumn('student_profiles', $column)) {
                Schema::table('student_profiles', function (Blueprint $table) use ($foreign) {
                    $table->dropForeign($foreign);
                });
            }
        }
        $profileColumns = array_values(array_filter(
            ['campus_id', 'faculty_id', 'department_id', 'degree_program_id'],
            fn ($column) => Schema::hasColumn('student_profiles', $column)
        ));
        if ($profileColumns !== []) {
            Schema::table('student_profiles', function (Blueprint $table) use ($profileColumns) {
                $table->dropColumn($profileColumns);
            });
        }

        // 3) Drop the structure tables, children before parents
        //    (degree_programs -> departments -> faculties <- campuses).
        foreach (['degree_programs', 'departments', 'faculties', 'campuses'] as $table) {
            Schema::dropIfExists($table);
        }

        // Defensive: remove any leftover indexes referencing dropped
        // columns on other tables (none expected in the audited schema).
        foreach (['scholarships', 'student_profiles'] as $table) {
            $this->dropIndexesOnColumns($table, ['campus_id', 'faculty_id', 'department_id', 'degree_program_id']);
        }
    }

    public function down(): void
    {
        // Recreate EMPTY structure tables with the original basic schema.
        // Records deleted by up() are not (and cannot be) restored here.
        if (!Schema::hasTable('faculties')) {
            Schema::create('faculties', function (Blueprint $table) {
                $table->id();
                $table->foreignId('university_id')->constrained()->cascadeOnDelete();
                $table->string('name', 150);
                $table->string('code', 50);
                $table->text('description')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
                $table->unique(['university_id', 'code']);
                $table->unique(['university_id', 'id']);
                $table->index('status');
            });
        }

        if (!Schema::hasTable('campuses')) {
            Schema::create('campuses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('university_id')->constrained()->cascadeOnDelete();
                $table->string('name', 150);
                $table->string('code', 50);
                $table->text('address')->nullable();
                $table->string('city', 100)->nullable();
                $table->string('contact_number', 50)->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
                $table->unique(['university_id', 'code']);
                $table->index('status');
            });
        }

        if (!Schema::hasTable('departments')) {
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
                $table->foreign(['university_id', 'faculty_id'], 'departments_faculty_university_fk')
                    ->references(['university_id', 'id'])->on('faculties')
                    ->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('degree_programs')) {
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
                $table->foreign(['university_id', 'faculty_id', 'department_id'], 'degree_programs_department_university_fk')
                    ->references(['university_id', 'faculty_id', 'id'])->on('departments')
                    ->cascadeOnDelete();
            });
        }

        if (!Schema::hasColumn('student_profiles', 'campus_id')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->unsignedBigInteger('campus_id')->nullable()->after('university_id');
                $table->unsignedBigInteger('faculty_id')->nullable()->after('campus_id');
                $table->unsignedBigInteger('department_id')->nullable()->after('faculty_id');
                $table->unsignedBigInteger('degree_program_id')->nullable()->after('department_id');
                $table->foreign('campus_id', 'profiles_campus_fk')->references('id')->on('campuses')->nullOnDelete();
                $table->foreign('faculty_id', 'profiles_faculty_fk')->references('id')->on('faculties')->nullOnDelete();
                $table->foreign('department_id', 'profiles_department_fk')->references('id')->on('departments')->nullOnDelete();
                $table->foreign('degree_program_id', 'profiles_program_fk')->references('id')->on('degree_programs')->nullOnDelete();
                $table->index('department_id');
                $table->index('degree_program_id');
            });
        }

        if (!Schema::hasColumn('scholarships', 'department_id')) {
            Schema::table('scholarships', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable()->after('university_id');
                $table->unsignedBigInteger('degree_program_id')->nullable()->after('department_id');
                $table->foreign('department_id', 'scholarships_department_fk')->references('id')->on('departments')->nullOnDelete();
                $table->foreign('degree_program_id', 'scholarships_program_fk')->references('id')->on('degree_programs')->nullOnDelete();
                $table->index('department_id');
                $table->index('degree_program_id');
            });
        }
    }

    private function dropIndexesOnColumns(string $table, array $columns): void
    {
        $rows = DB::select(
            'SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN (' . implode(',', array_fill(0, count($columns), '?')) . ')',
            array_merge([$table], $columns)
        );

        foreach ($rows as $row) {
            // Primary keys and FK-backed indexes must never be dropped here.
            if ($row->INDEX_NAME === 'PRIMARY') {
                continue;
            }
            DB::statement('ALTER TABLE `' . $table . '` DROP INDEX `' . $row->INDEX_NAME . '`');
        }
    }
};
