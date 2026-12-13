<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\University;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo multi-university data: two universities (students belong directly
 * to a university, with no intermediate academic-structure layer),
 * plus one university administrator scoped to the first university.
 * Safe to re-run (updateOrCreate / firstOrCreate throughout).
 */
class UniversitySeeder extends Seeder
{
    public function run(): void
    {
        $dut = University::updateOrCreate(['code' => 'DUT'], [
            'name' => 'Demo University of Technology',
            'type' => 'public',
            'description' => 'Demo university used to illustrate multi-university scholarship management.',
            'city' => 'Lahore',
            'province' => 'Punjab',
            'country' => 'Pakistan',
            'status' => 'active',
        ]);

        $duhs = University::updateOrCreate(['code' => 'DUHS'], [
            'name' => 'Demo University of Health Sciences',
            'type' => 'private',
            'description' => 'Second demo university used to verify university-level data isolation.',
            'city' => 'Karachi',
            'province' => 'Sindh',
            'country' => 'Pakistan',
            'status' => 'active',
        ]);

        AcademicSession::updateOrCreate(['university_id' => $dut->id, 'name' => 'Fall 2026'], [
            'academic_year' => '2026-27',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-20',
            'application_status' => 'open',
            'session_status' => 'active',
        ]);

        AcademicSession::updateOrCreate(['university_id' => $duhs->id, 'name' => 'Fall 2026'], [
            'academic_year' => '2026-27',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-20',
            'application_status' => 'open',
            'session_status' => 'active',
        ]);

        // --- Demo university administrator (scoped to DUT) ------------------
        User::firstOrCreate(
            ['email' => 'uniadmin@dut.test'],
            [
                'name' => 'DUT University Admin',
                'email' => 'uniadmin@dut.test',
                'password' => Hash::make('password123'),
                'role' => 'university_admin',
                'university_id' => $dut->id,
            ]
        );

        $this->command->info('Universities seeded: DUT, DUHS');
        $this->command->info('University Admin: uniadmin@dut.test / password123 (scoped to DUT)');
    }
}
