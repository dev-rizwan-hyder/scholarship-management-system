<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Scholarship;
use App\Models\ScholarshipCategory;
use App\Models\StudentProfile;
use App\Models\University;
use App\Models\User;
use App\Services\ScholarshipEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2ScholarshipsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $teacher;
    private User $student;
    private University $university;
    private ScholarshipCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.test',
            'password' => Hash::make('password123'), 'role' => 'admin',
        ]);
        $this->teacher = User::create([
            'name' => 'Teacher', 'email' => 'teacher@test.test',
            'password' => Hash::make('password123'), 'role' => 'teacher',
        ]);
        $this->student = User::create([
            'name' => 'Student', 'email' => 'student@test.test',
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);
        $this->category = ScholarshipCategory::create([
            'name' => 'Merit-Based Scholarship',
            'slug' => 'merit-based-scholarship',
        ]);
        $this->university = University::create([
            'name' => 'Phase2 University', 'code' => 'P2U', 'type' => 'public', 'status' => 'active',
        ]);
    }

    private function makeScholarship(array $overrides = []): Scholarship
    {
        static $seq = 0;
        $seq++;

        return Scholarship::create(array_merge([
            'name' => 'Scholarship ' . $seq,
            'scholarship_code' => 'CODE' . $seq,
            'category_id' => $this->category->id,
            'funding_type' => 'partial',
            'scholarship_amount' => 50000,
            'status' => 'published',
            'eligibility_strict' => true,
            'university_id' => $this->university->id,
        ], $overrides));
    }

    private function giveProfile(array $overrides = []): StudentProfile
    {
        return StudentProfile::create(array_merge(['verification_status' => 'approved', 
            'user_id' => $this->student->id,
            'university_id' => $this->university->id,
            'father_income' => 600000,
            'cgpa' => 3.20,
            'semester' => 4,
            'age' => 21,
        ], $overrides));
    }

    private function fakeFile(string $name = 'file.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    private function applyPayload(Scholarship $scholarship, array $extra = []): array
    {
        return array_merge([
            'scholarship_id' => $scholarship->id,
            'payslip' => $this->fakeFile('payslip.pdf'),
            'marksheet' => $this->fakeFile('marksheet.pdf'),
            'cgpa' => 3.20,
            'semester' => 4,
            'age' => 21,
            'income' => 600000,
        ], $extra);
    }

    public function test_scholarship_creation_persists_expanded_fields(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/scholarships', [
            'name' => 'PEEF Scholarship',
            'scholarship_code' => 'PEEF-2026',
            'description' => 'For deserving students of Punjab.',
            'category_id' => $this->category->id,
            'scholarship_type' => 'Provincial Government',
            'scholarship_amount' => 75000,
            'funding_type' => 'partial',
            'tuition_coverage' => 60,
            'monthly_stipend' => 3000,
            'duration' => 48,
            'available_seats' => 80,
            'min_cgpa' => 2.50,
            'max_income' => 900000,
            'min_semester' => 2,
            'max_age' => 23,
            'application_opening_date' => '2026-01-01',
            'application_closing_date' => '2026-12-31',
            'status' => 'published',
            'required_documents' => ['payslip', 'marksheet'],
            'eligibility_strict' => '1',
        ]);

        $response->assertRedirect(route('admin.scholarships.index'));
        $this->assertDatabaseHas('scholarships', [
            'name' => 'PEEF Scholarship',
            'scholarship_code' => 'PEEF-2026',
            'category_id' => $this->category->id,
            'funding_type' => 'partial',
            'available_seats' => 80,
            'status' => 'published',
        ]);
        $this->assertSame(['payslip', 'marksheet'], Scholarship::where('name', 'PEEF Scholarship')->first()->required_documents);
    }

    public function test_scholarship_validation_rejects_bad_window_and_category(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/scholarships', [
                'name' => 'Bad Window',
                'application_opening_date' => '2026-06-01',
                'application_closing_date' => '2026-01-01',
                'category_id' => 9999,
            ])
            ->assertSessionHasErrors(['application_closing_date', 'category_id']);

        $this->assertDatabaseMissing('scholarships', ['name' => 'Bad Window']);
    }

    public function test_scholarship_update_and_delete(): void
    {
        $scholarship = $this->makeScholarship(['name' => 'Updatable']);

        $this->actingAs($this->admin)
            ->put('/admin/scholarships/' . $scholarship->id, [
                'name' => 'Updated Name',
                'scholarship_amount' => 123456,
            ])
            ->assertRedirect(route('admin.scholarships.index'));

        $this->assertDatabaseHas('scholarships', ['id' => $scholarship->id, 'name' => 'Updated Name', 'scholarship_amount' => 123456]);

        $this->actingAs($this->admin)
            ->delete('/admin/scholarships/' . $scholarship->id)
            ->assertRedirect(route('admin.scholarships.index'));

        $this->assertDatabaseMissing('scholarships', ['id' => $scholarship->id]);
    }

    public function test_publish_unpublish_archive_transitions(): void
    {
        $scholarship = $this->makeScholarship(['status' => 'draft']);

        $this->actingAs($this->admin)
            ->post('/admin/scholarships/' . $scholarship->id . '/publish')
            ->assertRedirect();
        $this->assertSame('published', $scholarship->fresh()->status);

        $this->actingAs($this->admin)
            ->post('/admin/scholarships/' . $scholarship->id . '/unpublish')
            ->assertRedirect();
        $this->assertSame('unpublished', $scholarship->fresh()->status);

        $this->actingAs($this->admin)
            ->post('/admin/scholarships/' . $scholarship->id . '/archive')
            ->assertRedirect();
        $this->assertSame('archived', $scholarship->fresh()->status);
    }

    public function test_admin_search_filter_sort_and_pagination(): void
    {
        $otherCategory = ScholarshipCategory::create(['name' => 'Need-Based Scholarship', 'slug' => 'need-based-scholarship']);

        $this->makeScholarship(['name' => 'Alpha Merit Award', 'scholarship_amount' => 10000]);
        $this->makeScholarship(['name' => 'Beta Need Grant', 'scholarship_amount' => 99999, 'category_id' => $otherCategory->id, 'funding_type' => 'full']);
        $this->makeScholarship(['name' => 'Gamma Draft', 'status' => 'draft']);
        for ($i = 0; $i < 16; $i++) {
            $this->makeScholarship(['name' => 'Filler ' . $i]);
        }

        // Search
        $this->actingAs($this->admin)->get('/admin/scholarships?q=Alpha')
            ->assertOk()->assertSee('Alpha Merit Award')->assertDontSee('Beta Need Grant');

        // Category filter
        $this->actingAs($this->admin)->get('/admin/scholarships?category_id=' . $otherCategory->id)
            ->assertOk()->assertSee('Beta Need Grant')->assertDontSee('Alpha Merit Award');

        // Status filter
        $this->actingAs($this->admin)->get('/admin/scholarships?status=draft')
            ->assertOk()->assertSee('Gamma Draft')->assertDontSee('Alpha Merit Award');

        // Funding filter
        $this->actingAs($this->admin)->get('/admin/scholarships?funding_type=full')
            ->assertOk()->assertSee('Beta Need Grant')->assertDontSee('Alpha Merit Award');

        // Sort by amount desc
        $response = $this->actingAs($this->admin)->get('/admin/scholarships?sort=amount_desc');
        $response->assertOk();
        $this->assertSame('Beta Need Grant', $response->viewData('scholarships')->first()->name);

        // Pagination: 19 total, 15 per page
        $response = $this->actingAs($this->admin)->get('/admin/scholarships');
        $paginator = $response->viewData('scholarships');
        $this->assertSame(19, $paginator->total());
        $this->assertCount(15, $paginator->items());
        $this->assertSame(2, $paginator->lastPage());
    }

    public function test_public_listing_only_published_and_open(): void
    {
        $this->makeScholarship(['name' => 'Visible Open Scholarship']);
        $this->makeScholarship(['name' => 'Hidden Draft Scholarship', 'status' => 'draft']);
        $this->makeScholarship(['name' => 'Hidden Future Scholarship', 'application_opening_date' => now()->addDays(5)->toDateString(), 'application_closing_date' => now()->addDays(30)->toDateString()]);
        $this->makeScholarship(['name' => 'Hidden Closed Scholarship', 'application_opening_date' => now()->subDays(30)->toDateString(), 'application_closing_date' => now()->subDay()->toDateString()]);
        $this->makeScholarship(['name' => 'Hidden Archived Scholarship', 'status' => 'archived']);

        foreach (['/', '/scholarships'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Visible Open Scholarship')
                ->assertDontSee('Hidden Draft Scholarship')
                ->assertDontSee('Hidden Future Scholarship')
                ->assertDontSee('Hidden Closed Scholarship')
                ->assertDontSee('Hidden Archived Scholarship');
        }
    }

    public function test_public_detail_shows_requirements_and_hides_draft(): void
    {
        $scholarship = $this->makeScholarship([
            'name' => 'Detailed Scholarship',
            'description' => 'A detailed description for testing.',
            'min_cgpa' => 2.75,
            'scholarship_amount' => 88000,
        ]);
        $draft = $this->makeScholarship(['name' => 'Secret Draft', 'status' => 'draft']);

        $this->get('/scholarships/' . $scholarship->id)
            ->assertOk()
            ->assertSee('Detailed Scholarship')
            ->assertSee('A detailed description for testing.')
            ->assertSee('Eligibility Requirements')
            ->assertSee('Rs. 88,000');

        $this->get('/scholarships/' . $draft->id)->assertNotFound();
    }

    public function test_eligibility_service_criteria(): void
    {
        $service = app(ScholarshipEligibilityService::class);
        $scholarship = $this->makeScholarship([
            'min_cgpa' => 3.00, 'max_income' => 1000000, 'min_semester' => 3, 'max_age' => 25,
        ]);

        // Eligible profile
        $this->giveProfile(['cgpa' => 3.50, 'father_income' => 500000, 'semester' => 5, 'age' => 20]);
        $result = $service->evaluate($this->student, $scholarship);
        $this->assertTrue($result['eligible']);
        $this->assertSame([], $result['reasons']);

        // Low CGPA
        $this->student->studentProfile->update(['cgpa' => 2.50]);
        $result = $service->evaluate($this->student->fresh(), $scholarship);
        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('CGPA', implode(' ', $result['reasons']));

        // Income too high
        $this->student->studentProfile->update(['cgpa' => 3.50, 'father_income' => 2000000]);
        $result = $service->evaluate($this->student->fresh(), $scholarship);
        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('income', strtolower(implode(' ', $result['reasons'])));

        // Semester too low
        $this->student->studentProfile->update(['father_income' => 500000, 'semester' => 1]);
        $result = $service->evaluate($this->student->fresh(), $scholarship);
        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('semester', strtolower(implode(' ', $result['reasons'])));

        // Age too high
        $this->student->studentProfile->update(['semester' => 5, 'age' => 30]);
        $result = $service->evaluate($this->student->fresh(), $scholarship);
        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('Age', implode(' ', $result['reasons']));

        // Missing profile entirely
        $orphan = User::create(['name' => 'NoProfile', 'email' => 'noprofile@test.test', 'password' => Hash::make('password123'), 'role' => 'student']);
        $result = $service->evaluate($orphan, $scholarship);
        $this->assertFalse($result['eligible']);
        $this->assertTrue($result['missing_profile']);
    }

    public function test_ineligible_student_blocked_when_strict(): void
    {
        Storage::fake('local');
        $this->giveProfile(['cgpa' => 2.00]);
        $scholarship = $this->makeScholarship(['min_cgpa' => 3.00, 'eligibility_strict' => true]);

        $this->actingAs($this->student)
            ->post('/student/apply', $this->applyPayload($scholarship, ['cgpa' => 2.00]))
            ->assertSessionHasErrors(['message'])
            ->assertSessionHas('eligibility');

        $this->assertDatabaseMissing('applications', ['scholarship_id' => $scholarship->id]);
    }

    public function test_missing_profile_blocks_when_no_data_supplied(): void
    {
        Storage::fake('local');
        $scholarship = $this->makeScholarship(['min_cgpa' => 2.50]);

        // University profile verification runs first: a student with no
        // profile has no verified university and is blocked (403) before
        // eligibility evaluation. Still blocked, no application created.
        $this->actingAs($this->student)->postJson('/api/applications', [
            'scholarship_id' => $scholarship->id,
            'payslip' => $this->fakeFile('p.pdf'),
            'marksheet' => $this->fakeFile('m.pdf'),
        ])
            ->assertStatus(403)
            ->assertJsonPath('verification_status', 'not_submitted');

        $this->assertDatabaseMissing('applications', ['scholarship_id' => $scholarship->id]);
    }

    public function test_apply_with_form_data_creates_profile_and_succeeds(): void
    {
        Storage::fake('local');
        $scholarship = $this->makeScholarship(['min_cgpa' => 2.50, 'max_income' => 1000000, 'min_semester' => 2, 'max_age' => 25]);

        // University affiliation must exist before applying; the academic
        // details below are supplied (and persisted) by the form itself.
        StudentProfile::create(['verification_status' => 'approved', 'user_id' => $this->student->id, 'university_id' => $this->university->id]);

        $payload = $this->applyPayload($scholarship, [
            'cgpa' => 3.10, 'semester' => 3, 'age' => 20, 'income' => 750000,
        ]);
        $this->actingAs($this->student)->post('/student/apply', $payload)
            ->assertRedirect(route('student.dashboard'));

        // Academic details the university never verified were added, so the
        // profile goes back to Pending and the application waits.
        $this->assertSame('pending', $this->student->fresh()->studentProfile->verification_status);
        $this->assertDatabaseMissing('applications', ['scholarship_id' => $scholarship->id]);

        // After the university re-approves, the same application succeeds.
        $this->student->fresh()->studentProfile->update(['verification_status' => 'approved']);
        $this->actingAs($this->student->fresh())->post('/student/apply', $this->applyPayload($scholarship, [
            'cgpa' => 3.10, 'semester' => 3, 'age' => 20, 'income' => 750000,
        ]))->assertRedirect(route('student.dashboard'));

        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $this->student->id,
            'cgpa' => 3.10,
            'semester' => 3,
            'age' => 20,
            'father_income' => 750000,
        ]);
        $this->assertDatabaseHas('applications', [
            'student_id' => $this->student->id,
            'scholarship_id' => $scholarship->id,
            'status' => 'Pending',
        ]);
        $this->assertSame(2, Application::first()->documents()->count());
    }

    public function test_non_strict_scholarship_allows_ineligible_student(): void
    {
        Storage::fake('local');
        $this->giveProfile(['cgpa' => 2.00]);
        $scholarship = $this->makeScholarship(['min_cgpa' => 3.50, 'eligibility_strict' => false]);

        $this->actingAs($this->student)
            ->post('/student/apply', $this->applyPayload($scholarship, ['cgpa' => 2.00]))
            ->assertRedirect(route('student.dashboard'));

        $this->assertDatabaseHas('applications', ['scholarship_id' => $scholarship->id]);
    }

    public function test_opening_and_closing_date_restrictions_block_application(): void
    {
        Storage::fake('local');
        $this->giveProfile();

        $future = $this->makeScholarship([
            'name' => 'Future Scholarship',
            'application_opening_date' => now()->addDays(5)->toDateString(),
            'application_closing_date' => now()->addDays(30)->toDateString(),
        ]);
        $this->actingAs($this->student)
            ->post('/student/apply', $this->applyPayload($future))
            ->assertSessionHasErrors(['message']);
        $this->assertDatabaseMissing('applications', ['scholarship_id' => $future->id]);

        $closed = $this->makeScholarship([
            'name' => 'Closed Scholarship',
            'application_opening_date' => now()->subDays(10)->toDateString(),
            'application_closing_date' => now()->subDay()->toDateString(),
        ]);
        $this->actingAs($this->student)
            ->post('/student/apply', $this->applyPayload($closed))
            ->assertSessionHasErrors(['message']);
        $this->assertDatabaseMissing('applications', ['scholarship_id' => $closed->id]);
    }

    public function test_unpublished_scholarship_application_blocked(): void
    {
        Storage::fake('local');
        $this->giveProfile();
        $draft = $this->makeScholarship(['status' => 'draft']);

        $this->actingAs($this->student)
            ->post('/student/apply', $this->applyPayload($draft))
            ->assertSessionHasErrors(['message']);

        $this->assertDatabaseMissing('applications', ['scholarship_id' => $draft->id]);
    }

    public function test_required_documents_enforced(): void
    {
        Storage::fake('local');
        $this->giveProfile();
        $scholarship = $this->makeScholarship(['required_documents' => ['payslip']]);

        // Missing payslip -> blocked
        $payload = $this->applyPayload($scholarship);
        unset($payload['payslip']);
        $this->actingAs($this->student)
            ->post('/student/apply', $payload)
            ->assertSessionHasErrors(['message']);
        $this->assertDatabaseMissing('applications', ['scholarship_id' => $scholarship->id]);

        // With payslip -> succeeds
        $this->actingAs($this->student)
            ->post('/student/apply', $this->applyPayload($scholarship))
            ->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseHas('applications', ['scholarship_id' => $scholarship->id]);
    }

    public function test_duplicate_application_prevention_still_works(): void
    {
        Storage::fake('local');
        $this->giveProfile();
        $scholarship = $this->makeScholarship();

        $this->actingAs($this->student)
            ->post('/student/apply', $this->applyPayload($scholarship))
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($this->student)
            ->post('/student/apply', $this->applyPayload($scholarship))
            ->assertSessionHasErrors(['scholarship_id']);

        $this->assertSame(1, Application::where('scholarship_id', $scholarship->id)->count());
    }

    public function test_apply_page_lists_only_open_and_prefills_profile(): void
    {
        $this->giveProfile(['cgpa' => 3.33]);
        $this->makeScholarship(['name' => 'Applyable Scholarship']);
        $this->makeScholarship(['name' => 'Not Applyable Draft', 'status' => 'draft']);

        $this->actingAs($this->student)
            ->get('/student/apply')
            ->assertOk()
            ->assertSee('Applyable Scholarship')
            ->assertDontSee('Not Applyable Draft')
            ->assertSee('3.33');
    }

    public function test_students_and_teachers_cannot_manage_scholarships(): void
    {
        $this->actingAs($this->student)
            ->post('/admin/scholarships', ['name' => 'Student Created'])
            ->assertForbidden();
        $this->assertDatabaseMissing('scholarships', ['name' => 'Student Created']);

        $scholarship = $this->makeScholarship();
        $this->actingAs($this->teacher)
            ->post('/admin/scholarships/' . $scholarship->id . '/publish')
            ->assertForbidden();
        $this->assertSame('published', $scholarship->fresh()->status);
    }

    public function test_category_crud_and_scholarship_assignment(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/categories', ['name' => 'Test Category', 'description' => 'For tests'])
            ->assertRedirect(route('admin.categories.index'));

        $category = ScholarshipCategory::where('name', 'Test Category')->firstOrFail();
        $this->assertSame('test-category', $category->slug);

        $scholarship = $this->makeScholarship(['category_id' => $category->id]);

        $this->actingAs($this->admin)
            ->put('/admin/categories/' . $category->id, ['name' => 'Renamed Category'])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('scholarship_categories', ['id' => $category->id, 'name' => 'Renamed Category']);

        // Deleting a category must not delete its scholarships (FK nullOnDelete).
        $this->actingAs($this->admin)
            ->delete('/admin/categories/' . $category->id)
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('scholarship_categories', ['id' => $category->id]);
        $this->assertNull($scholarship->fresh()->category_id);
    }
}
