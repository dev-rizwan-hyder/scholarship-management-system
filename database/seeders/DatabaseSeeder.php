<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ScholarshipCategorySeeder::class,
            UniversitySeeder::class,
            ScholarshipSeeder::class,
            UserSeeder::class,
        ]);
    }
}