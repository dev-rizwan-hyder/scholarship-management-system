<?php

namespace Database\Seeders;

use App\Models\Scholarship;
use App\Models\ScholarshipCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ScholarshipSeeder extends Seeder
{
    public function run(): void
    {
        $categoryBySlug = ScholarshipCategory::pluck('id', 'slug');

        $scholarships = [
            [
                'name' => 'SEEF Scholarship',
                'scholarship_code' => 'SEEF',
                'description' => 'Sindh Endowment Education Fund scholarship for needy and meritorious students.',
                'category_slug' => 'need-based-scholarship',
                'funding_type' => 'partial',
                'scholarship_amount' => 50000,
                'tuition_coverage' => 50,
                'duration' => 48,
                'available_seats' => 100,
                'min_cgpa' => 2.80,
                'max_income' => 1400000,
                'min_semester' => 3,
                'max_age' => 24,
                'required_documents' => ['payslip', 'marksheet'],
            ],
            [
                'name' => 'Need Based Scholarship',
                'scholarship_code' => 'NBS',
                'description' => 'Financial assistance for students from low-income families.',
                'category_slug' => 'need-based-scholarship',
                'funding_type' => 'partial',
                'scholarship_amount' => 40000,
                'tuition_coverage' => 40,
                'duration' => 48,
                'available_seats' => 150,
                'min_cgpa' => 2.40,
                'max_income' => 800000,
                'min_semester' => 3,
                'max_age' => 23,
                'required_documents' => ['payslip', 'marksheet'],
            ],
            [
                'name' => 'Zakat Scholarship',
                'scholarship_code' => 'ZKT',
                'description' => 'Zakat-funded assistance for deserving students.',
                'category_slug' => 'need-based-scholarship',
                'funding_type' => 'partial',
                'scholarship_amount' => 30000,
                'tuition_coverage' => 30,
                'duration' => 48,
                'available_seats' => 200,
                'min_cgpa' => 2.40,
                'max_income' => 800000,
                'min_semester' => 2,
                'max_age' => 24,
                'required_documents' => ['payslip', 'marksheet'],
            ],
            [
                'name' => 'Merit Scholarship',
                'scholarship_code' => 'MERIT',
                'description' => 'Awarded to students with outstanding academic records.',
                'category_slug' => 'merit-based-scholarship',
                'funding_type' => 'full',
                'scholarship_amount' => 100000,
                'tuition_coverage' => 100,
                'monthly_stipend' => 5000,
                'duration' => 48,
                'available_seats' => 50,
                'min_cgpa' => 3.50,
                'max_income' => 2000000,
                'min_semester' => 1,
                'max_age' => 25,
                'required_documents' => ['marksheet'],
            ],
            [
                'name' => 'Sports Scholarship',
                'scholarship_code' => 'SPS',
                'description' => 'Special quota scholarship for outstanding athletes.',
                'category_slug' => 'special-quota-scholarship',
                'funding_type' => 'partial',
                'scholarship_amount' => 35000,
                'tuition_coverage' => 35,
                'duration' => 48,
                'available_seats' => 25,
                'min_cgpa' => 2.50,
                'max_income' => 1500000,
                'min_semester' => 1,
                'max_age' => 26,
                'required_documents' => ['marksheet'],
            ],
        ];

        foreach ($scholarships as $scholarship) {
            $slug = $scholarship['category_slug'];
            unset($scholarship['category_slug']);
            $scholarship['category_id'] = $categoryBySlug[$slug] ?? null;
            $scholarship['status'] = 'published';

            Scholarship::firstOrCreate(
                ['name' => $scholarship['name']],
                $scholarship
            );
            // Keep seeded rows current on re-seed.
            Scholarship::where('name', $scholarship['name'])->update($scholarship);
        }

        $this->command->info('Scholarships seeded successfully!');
    }
}