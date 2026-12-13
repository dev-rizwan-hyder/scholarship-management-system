<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritEntry;
use App\Models\ScholarshipMeritList;
use App\Models\ScholarshipSelectionDecision;
use App\Models\StudentProfile;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * One-application-at-a-Time restriction.
 *
 * Audited status semantics: Pending / Approved / Rejected / Withdrawn
 * (there is no "Under Review" status). "Approved" is administrative
 * approval making the application a merit candidate — NOT final
 * acceptance. Final acceptance is a current committee-final "selected"
 * selection decision (the same definition withdrawal already uses).
 */
class OneApplicationRestrictionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;
    private University $university;
    private Scholarship $scholarshipX;
    private Scholarship $scholarshipY;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@oneapp.test',
            'password' => Hash::make('password123'), 'role' => 'admin',
        ]);
        $this->student = User::create([
            'name' => 'Student', 'email' => 'student@oneapp.test',
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);
        // Scholarship-to-university authorization: the student's profile
        // university must match the scholarships' assigned university.
        $this->university = University::create([
            'name' => 'OneApp University', 'code' => 'ONEAPP', 'type' => 'public', 'status' => 'active',
        ]);
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student->id, 'university_id' => $this->university->id,
            'cgpa' => 3.20, 'semester' => 4, 'age' => 21, 'father_income' => 600000,
        ]);
        $this->scholarshipX = $this->makeScholarship('Scholarship X', 'ONE-X');
        $this->scholarshipY = $this->makeScholarship('Scholarship Y', 'ONE-Y');
    }

    private function makeScholarship(string $name, string $code): Scholarship
    {
        return Scholarship::create([
            'name' => $name,
            'scholarship_code' => $code,
            'status' => 'published',
            'eligibility_strict' => false,
            'university_id' => $this->university->id,
        ]);
    }

    private function applyPayload(Scholarship $scholarship): array
    {
        return [
            'scholarship_id' => $scholarship->id,
            'payslip' => UploadedFile::fake()->create('payslip.pdf', 100, 'application/pdf'),
            'marksheet' => UploadedFile::fake()->create('marksheet.pdf', 100, 'application/pdf'),
        ];
    }

    private function applyWeb(Scholarship $scholarship)
    {
        return $this->actingAs($this->student)->post('/student/apply', $this->applyPayload($scholarship));
    }

    private function makeApplication(Scholarship $scholarship, string $status): Application
    {
        return Application::create([
            'student_id' => $this->student->id,
            'scholarship_id' => $scholarship->id,
            'status' => $status,
        ]);
    }

    private function markFinallySelected(Application $application): void
    {
        $list = ScholarshipMeritList::create([
            'scholarship_id' => $application->scholarship_id,
            'version' => 1,
            'academic_weight' => 60,
            'interview_weight' => 40,
            'status' => 'published',
            'generated_by' => $this->admin->id,
        ]);
        $entry = ScholarshipMeritEntry::create([
            'merit_list_id' => $list->id,
            'application_id' => $application->id,
            'student_id' => $this->student->id,
            'assessment_status' => 'complete',
            'final_merit_score' => 85,
            'merit_rank' => 1,
            'tie_group' => 1,
        ]);
        ScholarshipSelectionDecision::create([
            'merit_entry_id' => $entry->id,
            'application_id' => $application->id,
            'scholarship_id' => $application->scholarship_id,
            'decision' => 'selected',
            'committee_approval_status' => 'final',
            'is_current' => true,
            'decided_by' => $this->admin->id,
            'decided_at' => now(),
        ]);
    }

    public function test_second_application_blocked_while_first_is_pending(): void
    {
        $this->applyWeb($this->scholarshipX)->assertRedirect(route('student.dashboard'));
        $this->assertSame(1, Application::count());

        // Another scholarship is blocked while the first is pending.
        $this->applyWeb($this->scholarshipY)
            ->assertSessionHasErrors(['scholarship_id']);
        $this->assertStringContainsString(
            'in progress',
            session('errors')->first('scholarship_id')
        );
        $this->assertSame(1, Application::count());

        // Re-applying to the same scholarship is also blocked.
        $this->applyWeb($this->scholarshipX)->assertSessionHasErrors(['scholarship_id']);
        $this->assertSame(1, Application::count());

        // Apply form explains the state and links to the existing application.
        $application = Application::firstOrFail();
        $this->actingAs($this->student)->get('/student/apply')
            ->assertOk()
            ->assertSee('application in progress')
            ->assertSee(route('student.applications.show', $application), false);
    }

    public function test_approved_but_not_selected_application_still_blocks_others(): void
    {
        // "Approved" = merit candidate only, still in progress — and it
        // must NOT be treated as final acceptance.
        $this->makeApplication($this->scholarshipX, 'Approved');

        $this->applyWeb($this->scholarshipY)->assertSessionHasErrors(['scholarship_id']);
        $message = session('errors')->first('scholarship_id');
        $this->assertStringContainsString('in progress', $message);
        $this->assertStringNotContainsString('already been selected', $message);
        $this->assertSame(1, Application::count());
    }

    public function test_final_selection_blocks_all_new_applications(): void
    {
        $application = $this->makeApplication($this->scholarshipX, 'Approved');
        $this->markFinallySelected($application);

        $this->applyWeb($this->scholarshipY)->assertSessionHasErrors(['scholarship_id']);
        $this->assertStringContainsString(
            'already been selected for the Scholarship X scholarship',
            session('errors')->first('scholarship_id')
        );

        $this->applyWeb($this->scholarshipX)->assertSessionHasErrors(['scholarship_id']);
        $this->assertSame(1, Application::count());

        // UI surfaces the accepted scholarship on dashboard and apply form.
        $this->actingAs($this->student)->get('/student/dashboard')
            ->assertOk()->assertSee('already been selected for the')->assertSee('Scholarship X');
        $this->actingAs($this->student)->get('/student/apply')
            ->assertOk()->assertSee('already been selected for the');
    }

    public function test_student_can_apply_for_different_scholarship_after_rejection(): void
    {
        $rejected = $this->makeApplication($this->scholarshipX, 'Rejected');
        $rejected->update(['rejection_reason' => 'Incomplete documents']);

        $this->applyWeb($this->scholarshipY)->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseHas('applications', [
            'student_id' => $this->student->id,
            'scholarship_id' => $this->scholarshipY->id,
            'status' => 'Pending',
        ]);
    }

    public function test_student_cannot_reapply_to_same_rejected_scholarship(): void
    {
        $rejected = $this->makeApplication($this->scholarshipX, 'Rejected');
        $rejected->update(['rejection_reason' => 'Incomplete documents']);

        $this->applyWeb($this->scholarshipX)->assertSessionHasErrors(['scholarship_id']);
        $this->assertStringContainsString(
            'previously rejected for this scholarship and cannot apply for it again',
            session('errors')->first('scholarship_id')
        );
        $this->assertSame(1, Application::count());

        // Historical rejected record is preserved, not deleted.
        $this->assertSame('Rejected', $rejected->fresh()->status);
    }

    public function test_student_can_still_browse_scholarships_after_rejection(): void
    {
        $rejected = $this->makeApplication($this->scholarshipX, 'Rejected');
        $rejected->update(['rejection_reason' => 'Incomplete documents']);

        // Apply form lists other scholarships, and shows the rejected one as unavailable.
        $this->actingAs($this->student)->get('/student/apply')
            ->assertOk()
            ->assertSee('Scholarship Y')
            ->assertSee('previously rejected (cannot reapply)');

        // Public scholarship pages still render; the rejected scholarship
        // detail explains the permanent restriction.
        $this->actingAs($this->student)->get('/scholarships')
            ->assertOk()->assertSee('Scholarship X')->assertSee('Scholarship Y');
        $this->actingAs($this->student)->get('/scholarships/' . $this->scholarshipX->id)
            ->assertOk()->assertSee('cannot apply for it again');
        $this->actingAs($this->student)->get('/scholarships/' . $this->scholarshipY->id)
            ->assertOk()->assertSee('Apply Now');
    }

    public function test_withdrawal_cannot_bypass_restrictions(): void
    {
        // (a) A rejected application cannot be withdrawn, and the same
        // scholarship stays permanently blocked afterwards.
        $rejected = $this->makeApplication($this->scholarshipX, 'Rejected');
        $rejected->update(['rejection_reason' => 'Incomplete documents']);
        $this->actingAs($this->student)->post(route('student.applications.withdraw', $rejected))
            ->assertSessionHasErrors(['application']);
        $this->assertSame('Rejected', $rejected->fresh()->status);
        $this->applyWeb($this->scholarshipX)->assertSessionHasErrors(['scholarship_id']);

        // (b) Withdrawing a pending application frees the student for a
        // DIFFERENT scholarship, but the withdrawn scholarship itself
        // remains blocked by the existing duplicate protection.
        $pending = $this->makeApplication($this->scholarshipY, 'Pending');
        $this->actingAs($this->student)->post(route('student.applications.withdraw', $pending))
            ->assertRedirect();
        $this->assertSame('Withdrawn', $pending->fresh()->status);

        $scholarshipZ = $this->makeScholarship('Scholarship Z', 'ONE-Z');
        $this->applyWeb($scholarshipZ)->assertRedirect(route('student.dashboard'));

        $this->assertDatabaseHas('applications', ['scholarship_id' => $scholarshipZ->id]);
    }

    public function test_withdrawn_same_scholarship_cannot_be_reapplied(): void
    {
        $pending = $this->makeApplication($this->scholarshipX, 'Pending');
        $this->actingAs($this->student)->post(route('student.applications.withdraw', $pending))
            ->assertRedirect();
        $this->assertSame('Withdrawn', $pending->fresh()->status);

        // Existing duplicate protection: the withdrawn row itself blocks reapply.
        $this->applyWeb($this->scholarshipX)->assertSessionHasErrors(['scholarship_id']);
        $this->assertSame(1, Application::count());

        // ...but a different scholarship is available after withdrawal.
        $this->applyWeb($this->scholarshipY)->assertRedirect(route('student.dashboard'));
        $this->assertSame(2, Application::count());
    }

    public function test_finally_selected_application_cannot_be_withdrawn_to_bypass(): void
    {
        $application = $this->makeApplication($this->scholarshipX, 'Approved');
        $this->markFinallySelected($application);

        $this->actingAs($this->student)->post(route('student.applications.withdraw', $application))
            ->assertSessionHasErrors(['application']);
        $this->assertSame('Approved', $application->fresh()->status);

        $this->applyWeb($this->scholarshipY)->assertSessionHasErrors(['scholarship_id']);
        $this->assertStringContainsString(
            'already been selected',
            session('errors')->first('scholarship_id')
        );
    }

    public function test_api_submission_enforces_same_restrictions(): void
    {
        Sanctum::actingAs($this->student);

        $this->postJson('/api/applications', $this->applyPayload($this->scholarshipX))
            ->assertCreated();

        // Second active application via API is rejected with 422.
        $this->postJson('/api/applications', $this->applyPayload($this->scholarshipY))
            ->assertStatus(422)
            ->assertJsonPath('errors.scholarship_id.0', fn ($v) => str_contains($v, 'in progress'));
        $this->assertSame(1, Application::count());

        // After rejection of X, API application to Y succeeds, X stays blocked.
        Application::where('scholarship_id', $this->scholarshipX->id)
            ->update(['status' => 'Rejected', 'rejection_reason' => 'Not eligible']);
        $this->postJson('/api/applications', $this->applyPayload($this->scholarshipX))
            ->assertStatus(422)
            ->assertJsonPath('errors.scholarship_id.0', fn ($v) => str_contains($v, 'previously rejected'));
        $this->postJson('/api/applications', $this->applyPayload($this->scholarshipY))
            ->assertCreated();
        $this->assertSame(2, Application::count());
    }

    public function test_concurrent_uncommitted_application_blocks_second_submission(): void
    {
        // Simulate a racing submission: an in-flight (uncommitted)
        // pending application exists when the second request is checked
        // inside its transaction/lock. The restriction must still fire.
        DB::beginTransaction();
        try {
            Application::create([
                'student_id' => $this->student->id,
                'scholarship_id' => $this->scholarshipX->id,
                'status' => 'Pending',
            ]);

            $this->applyWeb($this->scholarshipY)->assertSessionHasErrors(['scholarship_id']);
        } finally {
            DB::rollBack();
        }

        $this->assertSame(0, Application::count());
    }

    public function test_other_students_are_not_affected(): void
    {
        $this->makeApplication($this->scholarshipX, 'Pending');

        $other = User::create([
            'name' => 'Other', 'email' => 'other@oneapp.test',
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $other->id, 'university_id' => $this->university->id,
            'cgpa' => 3.20, 'semester' => 4, 'age' => 21, 'father_income' => 600000,
        ]);
        $this->actingAs($other)->post('/student/apply', $this->applyPayload($this->scholarshipY))
            ->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseHas('applications', [
            'student_id' => $other->id, 'scholarship_id' => $this->scholarshipY->id,
        ]);
    }
}
