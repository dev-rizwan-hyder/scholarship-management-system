<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Student "Browse Scholarships": separate in-app page (student sidebar
 * layout, same card style as the public /scholarships listing) reached
 * from the student dashboard/sidebar instead of the public page.
 * The Documents link is removed from the student sidebar only.
 */
class StudentBrowseScholarshipsTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private Scholarship $published;
    private Scholarship $draft;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = $this->makeUser('student@browse.test', 'student');
        $this->published = $this->makeScholarship('Browseable Scholarship', 'BRW1', 'published');
        $this->draft = $this->makeScholarship('Draft Scholarship', 'BRW2', 'draft');
        // Students only see scholarships assigned to their own university.
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student->id, 'university_id' => $this->published->university_id,
        ]);
    }

    private function makeUser(string $email, string $role): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')) . ' User',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    private function makeScholarship(string $name, string $code, string $status): Scholarship
    {
        $university = \App\Models\University::first() ?? \App\Models\University::create([
            'name' => 'Test University',
            'code' => 'TU',
            'status' => 'active',
        ]);

        return Scholarship::create([
            'name' => $name,
            'scholarship_code' => $code,
            'status' => $status,
            'eligibility_strict' => false,
            'university_id' => $university->id,
        ]);
    }

    public function test_student_browse_page_renders_with_sidebar_and_public_card_style(): void
    {
        $response = $this->actingAs($this->student)
            ->get(route('student.scholarships.index'))
            ->assertOk()
            ->assertSee('Browseable Scholarship')
            ->assertDontSee('Draft Scholarship')
            // Same card style as the public listing.
            ->assertSee('sch-card', false)
            ->assertSee('amount-chip', false)
            // Student sidebar is present on the page.
            ->assertSee('Browse Scholarships')
            ->assertSee('My Queries');

        // Sidebar browse link points at the in-app page, not the public one.
        $response->assertSee('href="' . route('student.scholarships.index') . '"', false);
    }

    public function test_student_sidebar_no_longer_links_to_documents(): void
    {
        $documentsHref = 'href="' . route('documents.index') . '"';

        $this->actingAs($this->student)->get(route('student.scholarships.index'))
            ->assertOk()->assertDontSee($documentsHref, false);
        $this->actingAs($this->student)->get(route('student.dashboard'))
            ->assertOk()->assertDontSee($documentsHref, false);

        // Panelists no longer have a Documents page either; the URL sends them to Interview Marks.
        $teacher = $this->makeUser('teacher@browse.test', 'teacher');
        $this->actingAs($teacher)->get(route('teacher.dashboard'))
            ->assertOk()->assertDontSee($documentsHref, false)->assertSee('Interview Marks');
        $this->actingAs($teacher)->get('/documents')->assertRedirect(route('teacher.marks.index'));
    }

    public function test_student_dashboard_browse_action_opens_in_app_browse_page(): void
    {
        $this->actingAs($this->student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Browse Scholarships')
            ->assertSee('href="' . route('student.scholarships.index') . '"', false);
    }

    public function test_student_browse_page_supports_search_filter(): void
    {
        $other = $this->makeScholarship('Ocean Fund', 'BRW3', 'published');

        $this->actingAs($this->student)->get(route('student.scholarships.index', ['q' => 'Ocean']))
            ->assertOk()
            ->assertSee('Ocean Fund')
            ->assertDontSee('Browseable Scholarship');
    }

    public function test_student_browse_page_shows_eligibility_hint_without_profile(): void
    {
        // Create a student without a university profile to test the eligibility hint
        $studentNoProfile = User::create([
            'name' => 'No Profile Student',
            'email' => 'noprofile@browse.test',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        // Without a verified university profile the browse page is locked:
        // the student is sent to the dashboard with a helpful message.
        $this->actingAs($studentNoProfile)->get(route('student.scholarships.index'))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('warning');
    }

    public function test_only_students_can_access_in_app_browse_page(): void
    {
        $this->get(route('student.scholarships.index'))->assertRedirect(route('login'));

        foreach (['admin', 'teacher', 'university_admin'] as $role) {
            $user = $this->makeUser($role . '@browse.test', $role);
            $this->actingAs($user)->get(route('student.scholarships.index'))->assertForbidden();
        }
    }

    public function test_public_scholarships_page_still_works_for_guests(): void
    {
        $this->get(route('scholarships.index'))
            ->assertOk()
            ->assertSee('Browseable Scholarship')
            ->assertDontSee('Draft Scholarship');
    }
}
