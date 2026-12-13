<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin user
        User::firstOrCreate(
            ['email' => 'admin@scholarship.test'],
            [
                'name' => 'Admin User',
                'email' => 'admin@scholarship.test',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        // Teacher user
        $teacher = User::firstOrCreate(
            ['email' => 'teacher@scholarship.test'],
            [
                'name' => 'Teacher User',
                'email' => 'teacher@scholarship.test',
                'password' => Hash::make('password123'),
                'role' => 'teacher',
            ]
        );

        // Student user
        $student = User::firstOrCreate(
            ['email' => 'student@scholarship.test'],
            [
                'name' => 'Student User',
                'email' => 'student@scholarship.test',
                'password' => Hash::make('password123'),
                'role' => 'student',
            ]
        );

        // Additional teacher users
        User::firstOrCreate(
            ['email' => 'teacher2@scholarship.test'],
            [
                'name' => 'Teacher Two',
                'email' => 'teacher2@scholarship.test',
                'password' => Hash::make('password123'),
                'role' => 'teacher',
            ]
        );

        User::firstOrCreate(
            ['email' => 'teacher3@scholarship.test'],
            [
                'name' => 'Teacher Three',
                'email' => 'teacher3@scholarship.test',
                'password' => Hash::make('password123'),
                'role' => 'teacher',
            ]
        );

        // Additional student users
        $students = [
            ['name' => 'Student Two', 'email' => 'student2@scholarship.test'],
            ['name' => 'Student Three', 'email' => 'student3@scholarship.test'],
            ['name' => 'Student Four', 'email' => 'student4@scholarship.test'],
            ['name' => 'Student Five', 'email' => 'student5@scholarship.test'],
        ];

        foreach ($students as $s) {
            User::firstOrCreate(
                ['email' => $s['email']],
                [
                    'name' => $s['name'],
                    'email' => $s['email'],
                    'password' => Hash::make('password123'),
                    'role' => 'student',
                ]
            );
        }

        $this->command->info('Users seeded successfully!');
        $this->command->info('Admin: admin@scholarship.test / password123');
        $this->command->info('Teacher: teacher@scholarship.test / password123');
        $this->command->info('Student: student@scholarship.test / password123');
    }
}