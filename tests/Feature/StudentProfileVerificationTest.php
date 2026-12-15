<?php

namespace Tests\Feature;

use App\Mail\PortalNotificationMail;
use App\Models\Application;
use App\Models\Notification;
use App\Models\Scholarship;
use App\Models\StudentProfile;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Student registration -> university profile verification -> scholarship
 * access. Verification status is separate from account activation and
 * from application review; scholarship listing, details and applying are
 * locked (web + API) until the student's own university approves.
 */
class StudentProfileVerificationTest extends TestCase
{
    use RefreshDatabase;

    private University $uniA;
    private University $uniB;
    private User $admin;
    private User $uaA;
    private User $uaB;
    private Scholarship $scholarshipA;
    private Scholarship $scholarshipB;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');

        $this->uniA = University::create(['name' => 'Alpha University', 'code' => 'AVU', 'type' => 'public', 'status' => 'active']);
        $this->uniB = University::create(['name' => 'Beta University', 'code' => 'BVU', 'type' => 'public', 'status' => 'active']);

        $this->admin = $this->user('admin@verify.test', 'admin');
        $this->uaA = $this->user('uaa@verify.test', 'university_admin', $this->uniA->id);
        $this->uaB = $this->user('uab@verify.test', 'university_admin', $this->uniB->id);

        $this->scholarshipA = Scholarship::create([
            'name' => 'Alpha Merit', 'scholarship_code' => 'AV-1', 'status' => 'published', 'university_id' => $this->uniA->id,
        ]);
        $this->scholarshipB = Scholarship::create([
            'name' => 'Beta Merit', 'scholarship_code' => 'BV-1', 'status' => 'published', 'university_id' => $this->uniB->id,
        ]);
    }

    private function user(string $email, string $role, ?int $universityId = null): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email,
            'password' => Hash::make('password123'), 'role' => $role, 'university_id' => $universityId,
        ]);
    }

    private function signup(string $email = 'new@verify.test', ?int $universityId = null): User
    {
        // Signup only creates the account; the university & academic
        // profile is completed after login.
        $this->post('/signup', [
            'name' => 'New Student', 'email' => $email,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('student.dashboard'));

        $this->post(route('student.profile.upsert'), [
            'university_id' => $universityId ?? $this->uniA->id,
            'cgpa' => 3.4, 'semester' => 3,
        ])->assertSessionHasNoErrors();
        auth()->logout();

        return User::where('email', $email)->firstOrFail()->fresh();
    }

    private function studentWith(string $status, ?University $university = null, string $email = 'stu@verify.test'): User
    {
        $student = $this->user($email, 'student');
        StudentProfile::create([
            'user_id' => $student->id, 'university_id' => ($university ?? $this->uniA)->id,
            'cgpa' => 3.5, 'semester' => 4, 'verification_status' => $status,
            'verification_submitted_at' => now(),
            'verification_rejection_reason' => $status === 'rejected' ? 'CGPA does not match our records.' : null,
        ]);

        return $student->fresh();
    }

    private function applyPayload(Scholarship $scholarship): array
    {
        return [
            'scholarship_id' => $scholarship->id,
            'payslip' => UploadedFile::fake()->create('p.pdf', 50, 'application/pdf'),
            'marksheet' => UploadedFile::fake()->create('m.pdf', 50, 'application/pdf'),
        ];
    }

    private function notified(User $user, string $prefix): bool
    {
        return Notification::where('notifiable_type', User::class)->where('notifiable_id', $user->id)
            ->where('dedupe_key', 'like', $prefix . '%')->exists();
    }

    private function mails(string $email): int
    {
        return Mail::sent(PortalNotificationMail::class, fn ($m) => $m->hasTo($email) && $m->template === 'emails.profile-verification')->count();
    }

    // ---------------------------------------------------------------
    // Registration
    // ---------------------------------------------------------------

    public function test_signup_does_not_require_profile_and_profile_after_login_is_pending(): void
    {
        $this->post('/signup', [
            'name' => 'No Uni', 'email' => 'nouni@verify.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('student.dashboard'));
        auth()->logout();
        $noUni = User::where('email', 'nouni@verify.test')->firstOrFail();
        $this->assertNull($noUni->studentProfile);

        $student = $this->signup();
        $profile = $student->studentProfile;

        $this->assertSame('active', $student->status ?? 'active');
        $this->assertSame($this->uniA->id, $profile->university_id);
        $this->assertSame('pending', $profile->verification_status);
        $this->assertNotNull($profile->verification_submitted_at);
        $this->assertNull($profile->verified_by);

        // Submitted notification to student, request to UA of the selected
        // university only (plus Super Admin), each with email.
        $this->assertTrue($this->notified($student, 'profile_verification_submitted:'));
        $this->assertTrue($this->notified($this->uaA, 'profile_verification_request:'));
        $this->assertTrue($this->notified($this->admin, 'profile_verification_request:'));
        $this->assertFalse($this->notified($this->uaB, 'profile_verification_request:'));
        $this->assertSame(1, $this->mails('new@verify.test'));
        $this->assertSame(1, $this->mails('uaa@verify.test'));
        $this->assertSame(0, $this->mails('uab@verify.test'));
    }

    public function test_profile_after_signup_rejects_inactive_university(): void
    {
        $this->uniB->update(['status' => 'inactive']);
        $this->post('/signup', [
            'name' => 'X', 'email' => 'x@verify.test', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('student.dashboard'));
        $this->post(route('student.profile.upsert'), [
            'university_id' => $this->uniB->id, 'cgpa' => 3, 'semester' => 2,
        ])->assertSessionHasErrors('university_id');
    }

    public function test_verified_student_without_application_sees_next_step_not_in_progress(): void
    {
        $student = $this->studentWith('approved');

        $html = $this->actingAs($student)->get('/student/dashboard')->assertOk()
            ->assertSee('data-testid="profile-verified"', false)
            ->assertSee('You have not applied for a scholarship yet')
            ->assertSee('data-stage="submitted" data-state="next"', false)
            ->assertSee('Next step')
            ->assertDontSee('In progress')
            ->getContent();

        // Section order: applications, interview, performance, then progress last.
        $positions = array_map(fn ($h) => strpos($html, $h), ['My Applications', 'My Interview', 'Interview Performance', 'My Scholarship Progress']);
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);
    }

    public function test_pending_dashboard_shows_onboarding_not_scholarships(): void
    {
        $student = $this->signup();

        $this->actingAs($student)->get('/student/dashboard')->assertOk()
            ->assertSee('data-testid="onboarding-card"', false)
            ->assertSee('Pending Verification')
            ->assertSee('Alpha University')
            ->assertDontSee('data-testid="profile-verified"', false);
    }

    // ---------------------------------------------------------------
    // Access restriction before approval (web + API + direct URL)
    // ---------------------------------------------------------------

    public function test_unverified_students_cannot_list_view_or_apply_on_web(): void
    {
        foreach (['pending', 'rejected'] as $i => $status) {
            $student = $this->studentWith($status, null, "s{$i}@verify.test");

            foreach ([
                route('student.scholarships.index'),
                '/scholarships',
                '/scholarships/' . $this->scholarshipA->id,
                '/student/apply',
            ] as $url) {
                $this->actingAs($student)->get($url)
                    ->assertRedirect(route('student.dashboard'))
                    ->assertSessionHas('warning');
            }

            $this->actingAs($student)->post('/student/apply', $this->applyPayload($this->scholarshipA))
                ->assertRedirect(route('student.dashboard'));
        }

        $this->assertSame(0, Application::count());
    }

    public function test_unverified_students_are_blocked_on_api(): void
    {
        $student = $this->studentWith('pending');
        Sanctum::actingAs($student);

        $this->getJson('/api/scholarships')->assertStatus(403)->assertJsonPath('verification_status', 'pending');
        $this->getJson('/api/scholarships/' . $this->scholarshipA->id)->assertStatus(403);
        $this->postJson('/api/applications', ['scholarship_id' => $this->scholarshipA->id])->assertStatus(403);

        $this->assertSame(0, Application::count());
    }

    public function test_approved_student_sees_only_own_university_scholarships_and_can_apply(): void
    {
        $student = $this->studentWith('approved');

        $this->actingAs($student)->get(route('student.scholarships.index'))->assertOk()
            ->assertSee('Alpha Merit')->assertDontSee('Beta Merit');

        Sanctum::actingAs($student);
        $ids = collect($this->getJson('/api/scholarships')->assertOk()->json('data') ?? $this->getJson('/api/scholarships')->json())
            ->pluck('id')->all();
        $this->assertContains($this->scholarshipA->id, $ids);
        $this->assertNotContains($this->scholarshipB->id, $ids);

        // Other university's scholarship stays blocked even when verified.
        $this->postJson('/api/applications', ['scholarship_id' => $this->scholarshipB->id])->assertStatus(403);
        $this->postJson('/api/applications', ['scholarship_id' => $this->scholarshipA->id])->assertCreated();
    }

    // ---------------------------------------------------------------
    // Student cannot change own status / approve self
    // ---------------------------------------------------------------

    public function test_student_cannot_set_own_verification_status(): void
    {
        $student = $this->studentWith('pending');
        $profile = $student->studentProfile;

        $this->actingAs($student)->post(route('student.profile.upsert'), [
            'cgpa' => 3.5, 'semester' => 4, 'verification_status' => 'approved', 'verified_by' => $student->id,
        ]);
        Sanctum::actingAs($student);
        $this->putJson('/api/student-profiles/' . $profile->id, [
            'cgpa' => 3.5, 'semester' => 4, 'verification_status' => 'approved',
        ]);

        $this->assertSame('pending', $profile->fresh()->verification_status);
        $this->assertNull($profile->fresh()->verified_by);
    }

    public function test_student_cannot_use_review_routes(): void
    {
        $student = $this->studentWith('pending');
        $profile = $student->studentProfile;

        $this->actingAs($student)->post('/admin/student-verifications/' . $profile->id . '/approve')->assertForbidden();
        $this->actingAs($student)->post('/university-admin/student-verifications/' . $profile->id . '/approve')->assertForbidden();
        $this->actingAs($student)->get('/university-admin/student-verifications')->assertForbidden();

        $this->assertSame('pending', $profile->fresh()->verification_status);
    }

    // ---------------------------------------------------------------
    // University Admin scope
    // ---------------------------------------------------------------

    public function test_university_admin_lists_and_reviews_only_own_university(): void
    {
        $studentA = $this->studentWith('pending', $this->uniA, 'a1@verify.test');
        $studentB = $this->studentWith('pending', $this->uniB, 'b1@verify.test');

        $this->actingAs($this->uaA)->get('/university-admin/student-verifications')->assertOk()
            ->assertSee('a1@verify.test')->assertDontSee('b1@verify.test');

        $this->actingAs($this->uaA)->get('/university-admin/student-verifications/' . $studentB->studentProfile->id)->assertNotFound();
        $this->actingAs($this->uaA)->post('/university-admin/student-verifications/' . $studentB->studentProfile->id . '/approve')->assertNotFound();
        $this->assertSame('pending', $studentB->studentProfile->fresh()->verification_status);

        $this->actingAs($this->uaA)->get('/university-admin/student-verifications/' . $studentA->studentProfile->id)->assertOk()
            ->assertSee('a1@verify.test');
        $this->actingAs($this->uaA)->post('/university-admin/student-verifications/' . $studentA->studentProfile->id . '/approve')
            ->assertRedirect(route('university_admin.student-verifications.index'));

        $profile = $studentA->studentProfile->fresh();
        $this->assertSame('approved', $profile->verification_status);
        $this->assertSame($this->uaA->id, $profile->verified_by);
        $this->assertNotNull($profile->verified_at);
        $this->assertSame(1, $this->mails('a1@verify.test'));
        $this->assertDatabaseHas('communication_audits', ['action' => 'student_profile_approved', 'subject_id' => $profile->id]);

        // Approved student can now browse.
        $this->actingAs($studentA->fresh())->get(route('student.scholarships.index'))->assertOk();
        $this->actingAs($studentA->fresh())->get('/student/dashboard')->assertSee('data-testid="profile-verified"', false);
    }

    public function test_university_admin_without_university_cannot_review(): void
    {
        $student = $this->studentWith('pending');
        $unlinked = $this->user('unlinked@verify.test', 'university_admin');

        $this->actingAs($unlinked)->post('/university-admin/student-verifications/' . $student->studentProfile->id . '/approve');
        $this->assertSame('pending', $student->studentProfile->fresh()->verification_status);
    }

    public function test_reject_requires_reason_and_notifies_student(): void
    {
        $student = $this->studentWith('pending');
        $profile = $student->studentProfile;

        $this->actingAs($this->uaA)->post('/university-admin/student-verifications/' . $profile->id . '/reject', ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->assertSame('pending', $profile->fresh()->verification_status);

        $this->actingAs($this->uaA)->post('/university-admin/student-verifications/' . $profile->id . '/reject', ['reason' => 'Semester is wrong.'])
            ->assertRedirect();
        $this->assertSame('rejected', $profile->fresh()->verification_status);
        $this->assertSame('Semester is wrong.', $profile->fresh()->verification_rejection_reason);
        $this->assertSame(1, $this->mails('stu@verify.test'));

        $this->actingAs($student->fresh())->get('/student/dashboard')->assertOk()->assertSee('Semester is wrong.');

        // A decided profile cannot be decided again without resubmission.
        $this->actingAs($this->uaA)->post('/university-admin/student-verifications/' . $profile->id . '/approve')
            ->assertSessionHasErrors('status');
        $this->assertSame('rejected', $profile->fresh()->verification_status);
    }

    // ---------------------------------------------------------------
    // Super Admin
    // ---------------------------------------------------------------

    public function test_super_admin_sees_all_universities_and_can_decide(): void
    {
        $studentA = $this->studentWith('pending', $this->uniA, 'a2@verify.test');
        $studentB = $this->studentWith('pending', $this->uniB, 'b2@verify.test');

        $this->actingAs($this->admin)->get('/admin/student-verifications')->assertOk()
            ->assertSee('a2@verify.test')->assertSee('b2@verify.test');

        $this->actingAs($this->admin)->post('/admin/student-verifications/' . $studentB->studentProfile->id . '/approve')
            ->assertRedirect(route('admin.student-verifications.index'));
        $this->assertSame('approved', $studentB->studentProfile->fresh()->verification_status);

        // History is visible.
        $this->actingAs($this->admin)->get('/admin/student-verifications/' . $studentB->studentProfile->id)->assertOk()
            ->assertSee('Verification history')->assertSee('Approved');
    }

    // ---------------------------------------------------------------
    // Rejection, resubmission and bypass attempts
    // ---------------------------------------------------------------

    public function test_rejected_student_corrects_and_resubmits(): void
    {
        $student = $this->studentWith('rejected');
        $profile = $student->studentProfile;

        $this->actingAs($student)->post(route('student.profile.upsert'), ['cgpa' => 3.8, 'semester' => 5])->assertRedirect();
        $this->assertSame('rejected', $profile->fresh()->verification_status);
        $this->assertSame('3.80', (string) $profile->fresh()->cgpa);

        $this->actingAs($student)->post(route('student.profile.resubmit'))->assertRedirect();
        $profile->refresh();
        $this->assertSame('pending', $profile->verification_status);
        $this->assertNull($profile->verification_rejection_reason);
        $this->assertTrue($this->notified($this->uaA, 'profile_verification_request:'));
        $this->assertSame(1, Mail::sent(PortalNotificationMail::class, fn ($m) => $m->hasTo('uaa@verify.test') && str_contains($m->render(), 'resubmitted'))->count());
        $this->assertDatabaseHas('communication_audits', ['action' => 'student_profile_resubmitted', 'subject_id' => $profile->id]);

        // Only rejected profiles can be resubmitted.
        $this->actingAs($student->fresh())->post(route('student.profile.resubmit'))->assertSessionHasErrors('profile');
    }

    public function test_rejected_student_cannot_bypass_by_changing_university(): void
    {
        $student = $this->studentWith('rejected');

        $this->actingAs($student)->post(route('student.profile.upsert'), [
            'university_id' => $this->uniB->id, 'cgpa' => 3.5, 'semester' => 4,
        ])->assertSessionHasErrors('university_id');

        $this->actingAs($student)->post('/student/apply', $this->applyPayload($this->scholarshipB) + ['university_id' => $this->uniB->id])
            ->assertRedirect(route('student.dashboard'));

        $profile = $student->studentProfile->fresh();
        $this->assertSame($this->uniA->id, $profile->university_id);
        $this->assertSame('rejected', $profile->verification_status);
        $this->assertSame(0, Application::count());
    }

    public function test_approved_profile_edits_require_reverification(): void
    {
        $student = $this->studentWith('approved');

        $this->actingAs($student)->post(route('student.profile.upsert'), ['cgpa' => 3.9, 'semester' => 4])->assertRedirect();

        $this->assertSame('pending', $student->studentProfile->fresh()->verification_status);
        $this->actingAs($student->fresh())->get(route('student.scholarships.index'))->assertRedirect(route('student.dashboard'));
    }

    public function test_university_change_by_super_admin_does_not_carry_approval(): void
    {
        $student = $this->studentWith('approved');
        $profile = $student->studentProfile;

        $this->actingAs($this->admin)->put('/admin/students/' . $profile->id . '/affiliation', [
            'university_id' => $this->uniB->id,
        ])->assertRedirect();

        $profile->refresh();
        $this->assertSame($this->uniB->id, $profile->university_id);
        $this->assertSame('pending', $profile->verification_status);
        $this->assertNull($profile->verified_by);
        $this->assertDatabaseHas('communication_audits', ['action' => 'student_profile_university_changed', 'subject_id' => $profile->id]);

        // New university's admin now reviews; the old one cannot.
        $this->actingAs($this->uaA)->get('/university-admin/student-verifications/' . $profile->id)->assertNotFound();
        $this->actingAs($this->uaB)->get('/university-admin/student-verifications/' . $profile->id)->assertOk();
    }

    // ---------------------------------------------------------------
    // Existing data
    // ---------------------------------------------------------------

    public function test_existing_applications_stay_visible_while_reverification_pending(): void
    {
        $student = $this->studentWith('pending');
        Application::create(['student_id' => $student->id, 'scholarship_id' => $this->scholarshipA->id, 'status' => 'Approved']);

        $this->actingAs($student)->get('/student/dashboard')->assertOk()
            ->assertSee('Alpha Merit')
            ->assertSee('data-testid="onboarding-card"', false);

        // But no new application while pending.
        $other = Scholarship::create(['name' => 'Alpha Need', 'scholarship_code' => 'AV-2', 'status' => 'published', 'university_id' => $this->uniA->id]);
        $this->actingAs($student)->post('/student/apply', $this->applyPayload($other))->assertRedirect(route('student.dashboard'));
        $this->assertSame(1, Application::count());
    }

    public function test_student_without_profile_is_not_submitted(): void
    {
        $student = $this->user('bare@verify.test', 'student');

        $this->assertFalse($student->hasVerifiedUniversityProfile());
        Sanctum::actingAs($student);
        $this->getJson('/api/scholarships')->assertStatus(403)->assertJsonPath('verification_status', 'not_submitted');
    }
}
