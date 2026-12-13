<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\ApprovedStudent;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritEntry;
use App\Models\ScholarshipMeritList;
use App\Models\StudentProfile;
use App\Models\TeacherStudentMark;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * One scholarship assigned to several universities (Super Admin), with
 * seats per university and a separate merit list per university.
 */
class MultiUniversityScholarshipTest extends TestCase
{
    use RefreshDatabase;

    private University $uniA;
    private University $uniB;
    private University $uniC;
    private User $admin;
    private User $uaA;
    private User $uaB;
    private User $teacher;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->uniA = University::create(['name' => 'Alpha University', 'code' => 'MUA', 'type' => 'public', 'status' => 'active']);
        $this->uniB = University::create(['name' => 'Beta University', 'code' => 'MUB', 'type' => 'public', 'status' => 'active']);
        $this->uniC = University::create(['name' => 'Gamma University', 'code' => 'MUC', 'type' => 'public', 'status' => 'active']);

        $this->admin = $this->user('admin@mu.test', 'admin');
        $this->uaA = $this->user('uaa@mu.test', 'university_admin', $this->uniA->id);
        $this->uaB = $this->user('uab@mu.test', 'university_admin', $this->uniB->id);
        $this->teacher = $this->user('teacher@mu.test', 'teacher');
    }

    private function user(string $email, string $role, ?int $universityId = null): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email,
            'password' => Hash::make('password123'), 'role' => $role, 'university_id' => $universityId,
        ]);
    }

    private function student(University $university): User
    {
        $this->seq++;
        $student = $this->user("student{$this->seq}@mu.test", 'student');
        StudentProfile::create([
            'user_id' => $student->id, 'university_id' => $university->id, 'verification_status' => 'approved',
            'cgpa' => 3.5, 'semester' => 4, 'age' => 21, 'father_income' => 400000,
        ]);

        return $student->fresh();
    }

    /** Shared scholarship created through the Super Admin form. */
    private function createShared(array $seats = [], array $extra = []): Scholarship
    {
        $this->seq++;
        $universities = [];
        foreach ([$this->uniA->id => $seats[0] ?? 2, $this->uniB->id => $seats[1] ?? 3] as $id => $count) {
            $universities[$id] = ['assigned' => 1, 'seats' => $count];
        }
        $this->actingAs($this->admin)->post('/admin/scholarships', array_merge([
            'name' => 'Shared ' . $this->seq, 'scholarship_code' => 'SH-' . $this->seq,
            'status' => 'published', 'universities_submitted' => 1, 'universities' => $universities,
        ], $extra))->assertRedirect(route('admin.scholarships.index'));

        return Scholarship::where('scholarship_code', 'SH-' . $this->seq)->firstOrFail();
    }

    private function apply(User $student, Scholarship $scholarship)
    {
        return $this->actingAs($student)->post('/student/apply', [
            'scholarship_id' => $scholarship->id,
            'payslip' => UploadedFile::fake()->create('p.pdf', 50, 'application/pdf'),
            'marksheet' => UploadedFile::fake()->create('m.pdf', 50, 'application/pdf'),
        ]);
    }

    /** Approved, fully assessed candidate on the scholarship. */
    private function candidate(Scholarship $scholarship, University $university, int $score = 90): Application
    {
        $student = $this->student($university);
        $application = Application::create(['student_id' => $student->id, 'scholarship_id' => $scholarship->id, 'status' => 'Approved']);
        ApprovedStudent::create(['application_id' => $application->id, 'student_id' => $student->id, 'scholarship_id' => $scholarship->id]);
        TeacherStudentMark::create(['teacher_id' => $this->teacher->id, 'student_id' => $student->id, 'q1' => $score, 'q2' => $score, 'q3' => $score, 'total' => $score * 3]);

        return $application;
    }

    // ---------------------------------------------------------------

    public function test_super_admin_assigns_one_scholarship_to_several_universities_with_seats(): void
    {
        $scholarship = $this->createShared([2, 3]);

        $this->assertEqualsCanonicalizing([$this->uniA->id, $this->uniB->id], $scholarship->assignedUniversityIds());
        $this->assertSame(2, $scholarship->seatsFor($this->uniA->id));
        $this->assertSame(3, $scholarship->seatsFor($this->uniB->id));
        $this->assertSame(5, $scholarship->available_seats); // total mirror
        $this->assertTrue($scholarship->isShared());

        $this->actingAs($this->admin)->get('/admin/scholarships/' . $scholarship->id)->assertOk()
            ->assertSee('Alpha University')->assertSee('Beta University')->assertSee('data-testid="seats-by-university"', false);
        $this->actingAs($this->admin)->get('/admin/scholarships/' . $scholarship->id . '/edit')->assertOk()
            ->assertSee('universities[' . $this->uniB->id . '][seats]', false);

        // Super Admin edits: drop B (no applications), add C with unlimited seats.
        $this->actingAs($this->admin)->put('/admin/scholarships/' . $scholarship->id, [
            'name' => $scholarship->name, 'universities_submitted' => 1,
            'universities' => [
                $this->uniA->id => ['assigned' => 1, 'seats' => 4],
                $this->uniC->id => ['assigned' => 1, 'seats' => ''],
            ],
        ])->assertRedirect(route('admin.scholarships.index'));

        $scholarship->refresh();
        $this->assertEqualsCanonicalizing([$this->uniA->id, $this->uniC->id], $scholarship->assignedUniversityIds());
        $this->assertSame(4, $scholarship->seatsFor($this->uniA->id));
        $this->assertNull($scholarship->seatsFor($this->uniC->id));
        $this->assertNull($scholarship->available_seats); // one university unlimited
    }

    public function test_students_of_every_assigned_university_can_see_and_apply(): void
    {
        $scholarship = $this->createShared();
        $studentA = $this->student($this->uniA);
        $studentB = $this->student($this->uniB);
        $studentC = $this->student($this->uniC);

        $this->actingAs($studentA)->get(route('student.scholarships.index'))->assertSee($scholarship->name);
        $this->actingAs($studentB)->get(route('student.scholarships.index'))->assertSee($scholarship->name);
        $this->actingAs($studentC)->get(route('student.scholarships.index'))->assertDontSee($scholarship->name);
        $this->actingAs($studentC)->get('/scholarships/' . $scholarship->id)->assertNotFound();

        $this->apply($studentA, $scholarship)->assertRedirect(route('student.dashboard'));
        $this->apply($studentB, $scholarship)->assertRedirect(route('student.dashboard'));
        Sanctum::actingAs($studentC);
        $this->postJson('/api/applications', ['scholarship_id' => $scholarship->id])->assertStatus(403);

        // Each application belongs to the university the student applied through.
        $this->assertSame($this->uniA->id, Application::where('student_id', $studentA->id)->value('university_id'));
        $this->assertSame($this->uniB->id, Application::where('student_id', $studentB->id)->value('university_id'));
        $this->assertSame(0, Application::where('student_id', $studentC->id)->count());
    }

    public function test_university_admins_see_shared_scholarship_but_only_their_own_applications(): void
    {
        $scholarship = $this->createShared();
        $appA = $this->candidate($scholarship, $this->uniA);
        $appB = $this->candidate($scholarship, $this->uniB);

        $this->actingAs($this->uaA)->get('/university-admin/scholarships')->assertOk()->assertSee($scholarship->name)->assertSee('Managed centrally');
        $response = $this->actingAs($this->uaA)->get('/university-admin/scholarships/' . $scholarship->id)->assertOk();
        // The applications loaded for the page are University A's only.
        $this->assertSame([$appA->id], $response->viewData('scholarship')->applications->pluck('id')->all());

        Sanctum::actingAs($this->uaA);
        $ids = collect($this->getJson('/api/applications')->assertOk()->json('data'))->pluck('id')->all();
        $this->assertContains($appA->id, $ids);
        $this->assertNotContains($appB->id, $ids);

        // A university admin cannot change a shared scholarship (affects others).
        $this->actingAs($this->uaA)->get('/university-admin/scholarships/' . $scholarship->id . '/edit')->assertForbidden();
        $this->actingAs($this->uaA)->put('/university-admin/scholarships/' . $scholarship->id, ['name' => 'Hijacked'])->assertForbidden();
        $this->actingAs($this->uaA)->post('/university-admin/scholarships/' . $scholarship->id . '/unpublish')->assertForbidden();
        $this->assertNotSame('Hijacked', $scholarship->fresh()->name);
        $this->assertSame('published', $scholarship->fresh()->status);

        // Unrelated university admin: not visible at all.
        $uaC = $this->user('uac@mu.test', 'university_admin', $this->uniC->id);
        $this->actingAs($uaC)->get('/university-admin/scholarships/' . $scholarship->id)->assertNotFound();
    }

    public function test_separate_merit_list_per_university(): void
    {
        $scholarship = $this->createShared();
        $appA = $this->candidate($scholarship, $this->uniA);
        $appB1 = $this->candidate($scholarship, $this->uniB, 95);
        $appB2 = $this->candidate($scholarship, $this->uniB, 80);

        // Super Admin must pick the university for a shared scholarship.
        $this->actingAs($this->admin)->post('/admin/merit-lists/generate', ['scholarship_id' => $scholarship->id])
            ->assertSessionHasErrors('university_id');

        $this->actingAs($this->admin)->post('/admin/merit-lists/generate', ['scholarship_id' => $scholarship->id, 'university_id' => $this->uniB->id])
            ->assertRedirect();
        $listB = ScholarshipMeritList::where('university_id', $this->uniB->id)->firstOrFail();
        $this->assertEqualsCanonicalizing([$appB1->id, $appB2->id], $listB->entries()->pluck('application_id')->all());
        $this->assertSame(1, ScholarshipMeritEntry::where('merit_list_id', $listB->id)->where('application_id', $appB1->id)->value('merit_rank'));

        // A university admin always generates their own university's list.
        $this->actingAs($this->uaA)->post('/university-admin/merit-lists/generate', ['scholarship_id' => $scholarship->id, 'university_id' => $this->uniB->id])
            ->assertRedirect();
        $listA = ScholarshipMeritList::where('university_id', $this->uniA->id)->firstOrFail();
        $this->assertSame([$appA->id], $listA->entries()->pluck('application_id')->all());
        $this->assertSame(1, $listA->version);
        $this->assertSame(1, $listB->version); // versions numbered per university

        // Each university admin sees only its own list.
        $this->actingAs($this->uaA)->get('/university-admin/merit-lists/' . $listB->id)->assertNotFound();
        $this->actingAs($this->uaA)->get('/university-admin/merit-lists/' . $listA->id)->assertOk();

        // Regenerating B supersedes only B's open list.
        $this->actingAs($this->admin)->post('/admin/merit-lists/generate', ['scholarship_id' => $scholarship->id, 'university_id' => $this->uniB->id]);
        $this->assertSame('superseded', $listB->fresh()->status);
        $this->assertNotSame('superseded', $listA->fresh()->status);

        // Not-assigned university cannot get a list.
        $this->actingAs($this->admin)->post('/admin/merit-lists/generate', ['scholarship_id' => $scholarship->id, 'university_id' => $this->uniC->id])
            ->assertSessionHasErrors('university_id');
    }

    public function test_seats_are_enforced_per_university(): void
    {
        $scholarship = $this->createShared([1, 3]);
        $a1 = $this->candidate($scholarship, $this->uniA, 95);
        $a2 = $this->candidate($scholarship, $this->uniA, 85);
        $b1 = $this->candidate($scholarship, $this->uniB, 90);

        $this->actingAs($this->admin)->post('/admin/merit-lists/generate', ['scholarship_id' => $scholarship->id, 'university_id' => $this->uniA->id]);
        $this->actingAs($this->admin)->post('/admin/merit-lists/generate', ['scholarship_id' => $scholarship->id, 'university_id' => $this->uniB->id]);
        $listA = ScholarshipMeritList::where('university_id', $this->uniA->id)->firstOrFail();
        $listB = ScholarshipMeritList::where('university_id', $this->uniB->id)->firstOrFail();
        $entry = fn ($list, $app) => ScholarshipMeritEntry::where('merit_list_id', $list->id)->where('application_id', $app->id)->firstOrFail();

        $this->actingAs($this->admin)->post('/admin/merit-entries/' . $entry($listA, $a1)->id . '/decision', ['decision' => 'selected'])->assertSessionHasNoErrors();
        // University A has 1 seat: a second A selection is refused...
        $this->actingAs($this->admin)->post('/admin/merit-entries/' . $entry($listA, $a2)->id . '/decision', ['decision' => 'selected'])->assertSessionHasErrors('selected');
        // ...while University B still has its own seats.
        $this->actingAs($this->admin)->post('/admin/merit-entries/' . $entry($listB, $b1)->id . '/decision', ['decision' => 'selected'])->assertSessionHasNoErrors();

        $this->assertSame(1, $scholarship->selectedSeatsCount($this->uniA->id));
        $this->assertSame(1, $scholarship->selectedSeatsCount($this->uniB->id));
        $this->assertSame(0, $scholarship->remainingSeats($this->uniA->id));
        $this->assertSame(2, $scholarship->remainingSeats($this->uniB->id));

        // Seats cannot drop below a university's final selections.
        $this->actingAs($this->admin)->put('/admin/scholarships/' . $scholarship->id, [
            'name' => $scholarship->name, 'universities_submitted' => 1, 'confirm_move' => 1,
            'universities' => [$this->uniA->id => ['assigned' => 1, 'seats' => 0], $this->uniB->id => ['assigned' => 1, 'seats' => 3]],
        ])->assertSessionHasErrors('universities.' . $this->uniA->id . '.seats');
        $this->assertSame(1, $scholarship->fresh()->seatsFor($this->uniA->id));
    }

    public function test_session_requires_single_university(): void
    {
        $sessionA = AcademicSession::create(['university_id' => $this->uniA->id, 'name' => 'Fall', 'academic_year' => '2026-27', 'application_status' => 'open', 'session_status' => 'active']);

        $this->actingAs($this->admin)->post('/admin/scholarships', [
            'name' => 'Shared with session', 'universities_submitted' => 1, 'academic_session_id' => $sessionA->id,
            'universities' => [$this->uniA->id => ['assigned' => 1], $this->uniB->id => ['assigned' => 1]],
        ])->assertSessionHasErrors('academic_session_id');
        $this->assertDatabaseMissing('scholarships', ['name' => 'Shared with session']);

        $this->actingAs($this->admin)->post('/admin/scholarships', [
            'name' => 'Single with session', 'universities_submitted' => 1, 'academic_session_id' => $sessionA->id,
            'universities' => [$this->uniA->id => ['assigned' => 1, 'seats' => 5]],
        ])->assertRedirect();
        $this->assertDatabaseHas('scholarships', ['name' => 'Single with session', 'academic_session_id' => $sessionA->id]);
    }

    public function test_removing_university_with_applications_needs_confirmation_and_keeps_applications(): void
    {
        $scholarship = $this->createShared();
        $appB = $this->candidate($scholarship, $this->uniB);
        $payload = [
            'name' => $scholarship->name, 'universities_submitted' => 1,
            'universities' => [$this->uniA->id => ['assigned' => 1, 'seats' => 2]],
        ];

        $this->actingAs($this->admin)->put('/admin/scholarships/' . $scholarship->id, $payload)->assertSessionHasErrors('confirm_move');
        $this->assertTrue($scholarship->fresh()->isAssignedTo($this->uniB->id));

        $this->actingAs($this->admin)->put('/admin/scholarships/' . $scholarship->id, $payload + ['confirm_move' => 1])->assertRedirect();
        $this->assertFalse($scholarship->fresh()->isAssignedTo($this->uniB->id));
        // The application is not moved: it stays with University B.
        $this->assertSame($this->uniB->id, $appB->fresh()->university_id);
        $this->assertSame('Approved', $appB->fresh()->status);
    }

    public function test_university_admin_created_scholarship_stays_single_and_editable(): void
    {
        $this->actingAs($this->uaA)->post('/university-admin/scholarships', [
            'name' => 'Alpha Only', 'available_seats' => 7,
            // A university admin cannot assign other universities.
            'universities_submitted' => 1, 'universities' => [$this->uniB->id => ['assigned' => 1]],
        ])->assertRedirect();

        $scholarship = Scholarship::where('name', 'Alpha Only')->firstOrFail();
        $this->assertSame([$this->uniA->id], $scholarship->assignedUniversityIds());
        $this->assertSame(7, $scholarship->seatsFor($this->uniA->id));

        $this->actingAs($this->uaA)->put('/university-admin/scholarships/' . $scholarship->id, ['name' => 'Alpha Only', 'available_seats' => 9])
            ->assertRedirect();
        $this->assertSame(9, $scholarship->fresh()->seatsFor($this->uniA->id));
    }

    public function test_legacy_single_university_api_still_works(): void
    {
        Sanctum::actingAs($this->admin);
        $id = $this->postJson('/api/scholarships', [
            'name' => 'API Single', 'university_id' => $this->uniB->id, 'available_seats' => 4,
        ])->assertCreated()->json('id');

        $scholarship = Scholarship::findOrFail($id);
        $this->assertSame([$this->uniB->id], $scholarship->assignedUniversityIds());
        $this->assertSame(4, $scholarship->seatsFor($this->uniB->id));
        $this->assertSame($this->uniB->id, $scholarship->university_id);
    }
}
