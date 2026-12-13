<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Document;
use App\Models\Panel;
use App\Models\Scholarship;
use App\Models\StudentProfile;
use App\Models\TeacherPanel;
use App\Models\TeacherStudent;
use App\Models\TeacherStudentMark;
use App\Models\User;
use App\Models\University;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Regression tests for the final audit remediation:
 * mark-row ownership, teacher profile/application write scoping,
 * legacy interview-mark panel checks, login throttling, signup
 * password strength, and required-document enforcement beyond
 * payslip/marksheet.
 */
class FinalAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $teacher1;
    private User $teacher2;
    private User $student;
    private StudentProfile $profile;
    private Scholarship $scholarship;
    private Application $application;
    private TeacherStudentMark $marks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser('admin@audit.test', 'admin');
        $this->teacher1 = $this->makeUser('t1@audit.test', 'teacher');
        $this->teacher2 = $this->makeUser('t2@audit.test', 'teacher');
        $this->student = $this->makeUser('student@audit.test', 'student');

        $this->profile = StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student->id, 'cgpa' => 3.40, 'semester' => 3,
            'age' => 20, 'father_income' => 400000,
        ]);

        $this->scholarship = Scholarship::create([
            'name' => 'Audit Scholarship', 'scholarship_code' => 'AUDIT1',
            'status' => 'published', 'eligibility_strict' => false,
            'available_seats' => 5,
        ]);

        $this->application = Application::create([
            'student_id' => $this->student->id,
            'scholarship_id' => $this->scholarship->id,
            'status' => 'Pending',
        ]);

        $this->marks = TeacherStudentMark::create([
            'teacher_id' => $this->teacher1->id, 'student_id' => $this->student->id,
            'q1' => 80, 'q2' => 90, 'q3' => 100, 'total' => 270,
        ]);
    }

    private function makeUser(string $email, string $role): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email,
            'password' => Hash::make('password123'), 'role' => $role,
        ]);
    }

    public function test_teacher_cannot_update_another_teachers_mark_row(): void
    {
        Sanctum::actingAs($this->teacher2);
        $this->putJson('/api/teacher-student-marks/' . $this->marks->id, ['q1' => 0])
            ->assertForbidden();
        $this->assertSame(80, (int) $this->marks->fresh()->q1);

        // Owning teacher and central admin can still update.
        Sanctum::actingAs($this->teacher1);
        $this->putJson('/api/teacher-student-marks/' . $this->marks->id, ['q1' => 85])->assertOk();
        $this->assertSame(85, (int) $this->marks->fresh()->q1);

        Sanctum::actingAs($this->admin);
        $this->putJson('/api/teacher-student-marks/' . $this->marks->id, ['q1' => 88])->assertOk();
        $this->assertSame(88, (int) $this->marks->fresh()->q1);
    }

    public function test_teacher_can_only_update_assigned_student_profile(): void
    {
        Sanctum::actingAs($this->teacher1);
        $this->putJson('/api/student-profiles/' . $this->profile->id, ['cgpa' => 1.00])
            ->assertForbidden();
        $this->assertEqualsWithDelta(3.40, (float) $this->profile->fresh()->cgpa, 0.001);

        TeacherStudent::create(['teacher_id' => $this->teacher1->id, 'student_id' => $this->student->id]);
        $this->putJson('/api/student-profiles/' . $this->profile->id, ['cgpa' => 3.50])->assertOk();
        $this->assertEqualsWithDelta(3.50, (float) $this->profile->fresh()->cgpa, 0.001);
    }

    public function test_teacher_cannot_approve_or_reject_applications_via_api(): void
    {
        Sanctum::actingAs($this->teacher1);
        $this->putJson('/api/applications/' . $this->application->id, ['status' => 'Approved'])
            ->assertForbidden();
        $this->assertSame('Pending', $this->application->fresh()->status);

        Sanctum::actingAs($this->admin);
        $this->putJson('/api/applications/' . $this->application->id, ['status' => 'Approved'])->assertOk();
        $this->assertSame('Approved', $this->application->fresh()->status);
    }

    public function test_interview_mark_update_and_delete_require_panel_membership(): void
    {
        $panel = Panel::create(['panel_name' => 'Audit Panel', 'panel_start' => '09:00:00', 'panel_end' => '10:00:00']);
        TeacherPanel::create(['teacher_id' => $this->teacher1->id, 'panel_id' => $panel->id]);

        $mark = \App\Models\InterviewMark::create([
            'student_id' => $this->student->id, 'panel_id' => $panel->id, 'marks' => 70,
        ]);

        Sanctum::actingAs($this->teacher2);
        $this->putJson('/api/interview-marks/' . $mark->id, ['marks' => 0])->assertForbidden();
        $this->assertSame(70, (int) $mark->fresh()->marks);
        $this->deleteJson('/api/interview-marks/' . $mark->id)->assertForbidden();
        $this->assertDatabaseHas('interview_marks', ['id' => $mark->id]);

        Sanctum::actingAs($this->teacher1);
        $this->putJson('/api/interview-marks/' . $mark->id, ['marks' => 75])->assertOk();
        $this->assertSame(75, (int) $mark->fresh()->marks);
    }

    public function test_login_is_throttled(): void
    {
        $response = null;
        for ($i = 0; $i < 11; $i++) {
            $response = $this->post('/login', ['email' => 'nobody@audit.test', 'password' => 'wrong-password']);
        }
        $response->assertStatus(429);
    }

    public function test_signup_requires_at_least_eight_character_password(): void
    {
        $this->post('/signup', [
            'name' => 'Short Pass', 'email' => 'short@audit.test',
            'password' => 'short12', 'password_confirmation' => 'short12',
        ])->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'short@audit.test']);

        $this->post('/signup', [
            'name' => 'Long Pass', 'email' => 'long@audit.test',
            'password' => 'longenough8', 'password_confirmation' => 'longenough8',
            'university_id' => University::create(['name' => 'Signup U', 'code' => 'SGU', 'type' => 'public', 'status' => 'active'])->id,
            'cgpa' => 3.1, 'semester' => 2,
        ])->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseHas('users', ['email' => 'long@audit.test', 'role' => 'student']);
    }

    public function test_required_documents_beyond_payslip_marksheet_are_enforced(): void
    {
        Storage::fake('local');
        $university = University::create([
            'name' => 'Audit University', 'code' => 'AUDU', 'type' => 'public', 'status' => 'active',
        ]);
        $scholarship = Scholarship::create([
            'name' => 'Transcript Scholarship', 'scholarship_code' => 'AUDIT2',
            'status' => 'published', 'eligibility_strict' => false,
            'required_documents' => ['transcript'],
            'university_id' => $university->id,
        ]);

        // Fresh student with no existing application, so the one-active-
        // application restriction does not mask the document checks below.
        $fresh = $this->makeUser('freshreq@audit.test', 'student');
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $fresh->id, 'university_id' => $university->id,
            'cgpa' => 3.40, 'semester' => 3,
            'age' => 20, 'father_income' => 400000,
        ]);

        Sanctum::actingAs($fresh);
        $payload = [
            'scholarship_id' => $scholarship->id,
            'cgpa' => 3.40, 'semester' => 3, 'age' => 20, 'income' => 400000,
        ];

        // Missing transcript => 422 with a named reason.
        $this->postJson('/api/applications', $payload)->assertStatus(422)
            ->assertJsonPath('reasons.0', 'Transcript document is required for this scholarship.');
        $this->assertDatabaseMissing('applications', ['scholarship_id' => $scholarship->id, 'student_id' => $fresh->id]);

        // With transcript uploaded => accepted and stored privately as a Document.
        $response = $this->call('POST', '/api/applications', $payload, [], [
            'document_transcript' => UploadedFile::fake()->create('transcript.pdf', 100, 'application/pdf'),
        ], ['HTTP_ACCEPT' => 'application/json']);
        $response->assertCreated();
        $application = Application::where('scholarship_id', $scholarship->id)
            ->where('student_id', $fresh->id)->firstOrFail();
        $this->assertDatabaseHas('documents', [
            'application_id' => $application->id, 'doc_type' => 'transcript',
        ]);
        $document = Document::where('doc_type', 'transcript')->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
    }
}
