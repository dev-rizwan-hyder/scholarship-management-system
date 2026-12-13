<?php

namespace Database\Seeders;

use App\Models\ScholarshipCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ScholarshipCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Merit-Based Scholarship', 'description' => 'Awarded for outstanding academic achievement.'],
            ['name' => 'Need-Based Scholarship', 'description' => 'Awarded based on financial need.'],
            ['name' => 'Undergraduate Scholarship', 'description' => 'For bachelor degree students.'],
            ['name' => 'Postgraduate Scholarship', 'description' => 'For masters and doctoral students.'],
            ['name' => 'Fully Funded Scholarship', 'description' => 'Covers full tuition and stipend.'],
            ['name' => 'Partial Scholarship', 'description' => 'Covers part of tuition or expenses.'],
            ['name' => 'Special Quota Scholarship', 'description' => 'Reserved quota categories such as sports or minorities.'],
        ];

        foreach ($categories as $category) {
            ScholarshipCategory::firstOrCreate(
                ['slug' => Str::slug($category['name'])],
                $category + ['slug' => Str::slug($category['name'])]
            );
        }

        $this->command->info('Scholarship categories seeded successfully!');
    }
}
