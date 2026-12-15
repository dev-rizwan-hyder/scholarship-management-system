<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Panel;
use App\Models\Scholarship;
use App\Models\TeacherPanel;
use App\Models\TeacherStudent;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * UI completion: scrollable shared sidebar on every portal page,
 * working My Profile for students (academic) and other roles (account),
 * and legacy standalone pages converted to layouts.app.
 */
class ProfileAndLayoutUiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdmin;
    private User $teacher;
    private User $student;
    private University $university;
    private Scholarship $scholarship;
    private Application $application;
    private Panel $panel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->university = University::create(['name' => 'UI University', 'code' => 'UIU', 'type' => 'public', 'status' => 'active']);
        $this->admin = $this->makeUser('admin@ui.test', 'admin');
        $this->uniAdmin = $this->makeUser('uni@ui.test', 'university_admin', $this->university->id);
        $this->teacher = $this->makeUser('teacher@ui.test', 'teacher');
        $this->student = $this->makeUser('student@ui.test', 'student');
        $this->scholarship = Scholarship::create([
            'name' => 'UI Scholarship', 'scholarship_code' => 'UI-1', 'status' => 'published',
            'eligibility_strict' => false, 'available_seats' => 5, 'university_id' => $this->university->id,
            'required_documents' => ['transcript'],
        ]);
        $this->application = Application::create([
            'student_id' => $this->student->id, 'scholarship_id' => $this->scholarship->id, 'status' => 'Pending',
        ]);
        $this->panel = Panel::create([
            'panel_name' => 'Panel UI', 'panel_date' => '2026-12-20', 'panel_start' => '09:00', 'panel_end' => '11:00',
        ]);
        TeacherPanel::create(['teacher_id' => $this->teacher->id, 'panel_id' => $this->panel->id]);
        TeacherStudent::create(['teacher_id' => $this->teacher->id, 'student_id' => $this->student->id]);
    }

    private function makeUser(string $email, string $role, ?int $universityId = null): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email,
            'password' => Hash::make('password123'), 'role' => $role, 'university_id' => $universityId,
        ]);
    }

    private function assertPageHasSidebar($response): void
    {
        $response->assertOk()->assertSee('id="appSidebar"', false)->assertSee('My Profile');
    }

    public function test_student_profile_page_and_save(): void
    {
        $this->actingAs($this->student)->get('/profile')
            ->assertOk()->assertSee('Academic Profile')->assertSee('student/profile', false)
            ->assertSee('Profile incomplete')
            ->assertSee('name="university_student_id"', false)
            ->assertDontSee('name="academic_session_id"', false)
            ->assertDontSee('name="academic_year"', false);

        $this->actingAs($this->student)->post('/student/profile', [
            'cgpa' => 3.25, 'academic_percentage' => 80, 'semester' => 4, 'age' => 21,
            'father_income' => 500000, 'university_id' => $this->university->id,
            'university_student_id' => '2024-CS-115',
        ])->assertRedirect(route('profile.index'));

        $this->assertDatabaseHas('student_profiles', ['user_id' => $this->student->id, 'cgpa' => 3.25, 'university_student_id' => '2024-CS-115']);

        $this->actingAs($this->student)->get('/profile')->assertSee('University verification: Pending Verification')->assertSee('3.25');
        $this->actingAs($this->student)->get('/student/dashboard')->assertDontSee('Complete your profile');
    }

    public function test_student_dashboard_prompts_when_profile_missing(): void
    {
        $this->actingAs($this->student)->get('/student/dashboard')
            ->assertOk()->assertSee('data-testid="onboarding-card"', false)->assertSee('Complete Profile')->assertSee(route('profile.index'), false);
    }

    public function test_account_update_for_all_roles_and_password_guard(): void
    {
        foreach ([$this->teacher, $this->admin, $this->uniAdmin] as $user) {
            $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Account Details');
            $this->actingAs($user)->post('/profile', [
                'name' => 'Renamed ' . $user->role, 'email' => $user->email,
            ])->assertRedirect(route('profile.index'));
            $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Renamed ' . $user->role]);
        }

        $this->actingAs($this->teacher)->post('/profile', [
            'name' => $this->teacher->name, 'email' => $this->teacher->email,
            'current_password' => 'wrong-password', 'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_converted_student_and_teacher_pages_have_sidebar(): void
    {
        $this->assertPageHasSidebar($this->actingAs($this->student)->get('/student/dashboard'));
        $this->assertPageHasSidebar($this->actingAs($this->teacher)->get('/teacher/dashboard'));
        $this->assertPageHasSidebar($this->actingAs($this->teacher)->get('/teacher/panels'));
        $this->assertPageHasSidebar($this->actingAs($this->teacher)->get('/teacher/marks'));
        $this->assertPageHasSidebar($this->actingAs($this->teacher)->get('/teacher/marks/create/' . $this->student->id));
        $this->actingAs($this->teacher)->get('/teacher/total-marks')->assertRedirect(route('teacher.marks.index'));
        $this->assertPageHasSidebar($this->actingAs($this->teacher)->get('/teacher/upcoming-interviews'));
        $this->assertPageHasSidebar($this->actingAs($this->teacher)->get('/teacher/panels/' . $this->panel->id . '/students'));
    }

    public function test_converted_admin_pages_have_sidebar(): void
    {
        foreach ([
            '/admin/applications',
            '/admin/applications/' . $this->application->id,
            '/admin/teachers',
            '/admin/teachers/' . $this->teacher->id,
            '/admin/teachers/create',
            '/admin/panels',
            '/admin/panels/create',
            '/admin/assign-teacher',
            '/admin/dashboard',
        ] as $uri) {
            $this->assertPageHasSidebar($this->actingAs($this->admin)->get($uri));
        }

        $this->assertPageHasSidebar($this->actingAs($this->uniAdmin)->get('/university-admin/applications'));
        $this->assertPageHasSidebar($this->actingAs($this->uniAdmin)->get('/university-admin/applications/' . $this->application->id));
    }

    public function test_public_and_auth_pages_use_poster_design(): void
    {
        $this->get('/')->assertOk()->assertSee('hero-photo-card', false)->assertSee('Featured')->assertSee('public.css', false);
        $this->get('/scholarships')->assertOk()->assertSee('Available')->assertSee('public.css', false);
        $this->get('/login')->assertOk()->assertSee('auth-shell', false)->assertSee('auth-poster', false)->assertSee('Login to your account');
        $this->get('/signup')->assertOk()->assertSee('auth-shell', false)->assertSee('Create your account');
        $this->get('/forgot-password')->assertOk()->assertSee('auth-shell', false)->assertSee('Forgot Password');
    }

    public function test_sidebar_css_is_scrollable(): void
    {
        $html = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('overflow-y: auto !important', $html);
        $this->assertStringContainsString('100dvh', $html);
        $this->assertStringContainsString('has-more-below', $html);
    }
}
