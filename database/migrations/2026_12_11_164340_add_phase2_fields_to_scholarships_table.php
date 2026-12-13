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
        // Corrective (idempotent): categories id must be UNSIGNED to match
        // scholarships.category_id for the FK below. Safe on fresh installs.
        \Illuminate\Support\Facades\DB::statement(
            'ALTER TABLE scholarship_categories MODIFY id INT UNSIGNED NOT NULL AUTO_INCREMENT'
        );

        $has = fn(string $col) => !Schema::hasColumn('scholarships', $col);
        $hasIndex = fn(string $name) => !Schema::hasIndex('scholarships', $name);

        Schema::table('scholarships', function (Blueprint $table) use ($has, $hasIndex) {
            if ($has('scholarship_code')) $table->string('scholarship_code', 50)->nullable()->unique()->after('id');
            if ($has('description')) $table->text('description')->nullable()->after('name');
            if ($has('category_id')) $table->unsignedInteger('category_id')->nullable()->after('description');
            if ($has('scholarship_type')) $table->string('scholarship_type', 100)->nullable()->after('category_id');
            if ($has('scholarship_amount')) $table->decimal('scholarship_amount', 12, 2)->nullable()->after('scholarship_type');
            if ($has('funding_type')) $table->enum('funding_type', ['full', 'partial'])->nullable()->after('scholarship_amount');
            if ($has('tuition_coverage')) $table->decimal('tuition_coverage', 5, 2)->nullable()->after('funding_type');
            if ($has('monthly_stipend')) $table->decimal('monthly_stipend', 10, 2)->nullable()->after('tuition_coverage');
            if ($has('duration')) $table->integer('duration')->nullable()->after('monthly_stipend');
            if ($has('available_seats')) $table->integer('available_seats')->nullable()->after('duration');
            if ($has('application_opening_date')) $table->date('application_opening_date')->nullable()->after('max_age');
            if ($has('application_closing_date')) $table->date('application_closing_date')->nullable()->after('application_opening_date');
            if ($has('status')) $table->enum('status', ['draft', 'published', 'unpublished', 'archived'])->default('draft')->after('application_closing_date');
            if ($has('required_documents')) $table->json('required_documents')->nullable()->after('status');
            if ($has('eligibility_strict')) $table->boolean('eligibility_strict')->default(true)->after('required_documents');

            if ($hasIndex('scholarships_category_id_index')) $table->index('category_id');
            if ($hasIndex('scholarships_status_index')) $table->index('status');
            if ($hasIndex('scholarships_funding_type_index')) $table->index('funding_type');
            if ($hasIndex('scholarships_application_closing_date_index')) $table->index('application_closing_date');
        });

        $fkExists = collect(Schema::getForeignKeys('scholarships'))
            ->contains(fn($fk) => ($fk['name'] ?? null) === 'scholarships_category_fk');
        if (!$fkExists) {
            Schema::table('scholarships', function (Blueprint $table) {
                $table->foreign('category_id', 'scholarships_category_fk')
                    ->references('id')->on('scholarship_categories')
                    ->nullOnDelete();
            });
        }

        // Preserve existing behaviour: scholarships created before Phase 2 were
        // publicly visible, so backfill them as published.
        \Illuminate\Support\Facades\DB::table('scholarships')
            ->whereNull('status')
            ->orWhere('status', 'draft')
            ->update(['status' => 'published']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropForeign('scholarships_category_fk');
            $table->dropIndex(['category_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['funding_type']);
            $table->dropIndex(['application_closing_date']);
            $table->dropColumn([
                'scholarship_code', 'description', 'category_id', 'scholarship_type',
                'scholarship_amount', 'funding_type', 'tuition_coverage', 'monthly_stipend',
                'duration', 'available_seats', 'application_opening_date',
                'application_closing_date', 'status', 'required_documents', 'eligibility_strict',
            ]);
        });
    }
};
