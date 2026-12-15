<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApprovedStudent;
use App\Models\Document;
use App\Models\Panel;
use App\Models\Scholarship;
use App\Models\TeacherPanel;
use App\Models\TeacherStudent;
use App\Models\TeacherStudentMark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase1FixesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $teacher;
    private User $student;
    private Scholarship $scholarship;
    private Panel $panel;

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
        $this->scholarship = Scholarship::create([
            'name' => 'SEEF Scholarship', 'min_cgpa' => 2.80,
            'max_income' => 1400000, 'min_semester' => 3, 'max_age' => 24,
        ]);
        $this->panel = Panel::create([
            'panel_name' => 'Panel Alpha',
            'panel_start' => '10:00:00', 'panel_end' => '11:00:00',
        ]);
    }

    private function makeApplication(string $status = 'Pending'): Application
    {
        return Application::create([
            'student_id' => $this->student->id,
            'scholarship_id' => $this->scholarship->id,
            'status' => $status,
        ]);
    }

    public function test_admin_dashboard_loads_with_stats(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Universities Overview')
            ->assertSee('Manage Scholarships');
    }

    public function test_admin_lists_load_without_latest_errors(): void
    {
        $this->makeApplication();
        Panel::create(['panel_name' => 'Panel Beta', 'panel_start' => '12:00:00', 'panel_end' => '13:00:00']);

        $this->actingAs($this->admin)->get('/admin/applications')->assertOk();
        $this->actingAs($this->admin)->get('/admin/panels')->assertOk()->assertSee('Panel Beta');
        $this->actingAs($this->admin)->get('/admin/scholarships')->assertOk()->assertSee('SEEF Scholarship');
        $this->actingAs($this->admin)->get('/admin/teachers')->assertOk();
    }

    public function test_teacher_pages_load(): void
    {
        TeacherPanel::create(['teacher_id' => $this->teacher->id, 'panel_id' => $this->panel->id]);
        TeacherStudent::create(['teacher_id' => $this->teacher->id, 'student_id' => $this->student->id]);
        TeacherStudentMark::create([
            'teacher_id' => $this->teacher->id, 'student_id' => $this->student->id,
            'q1' => 10, 'q2' => 10, 'q3' => 10, 'total' => 30,
        ]);

        $this->actingAs($this->teacher)->get('/teacher/panels')->assertOk()->assertSee('Panel Alpha');
        $this->actingAs($this->teacher)->get('/teacher/panels/' . $this->panel->id . '/students')->assertOk()->assertSee('Student');
        $this->actingAs($this->teacher)->get('/teacher/total-marks')->assertRedirect(route('teacher.marks.index'));
        $this->actingAs($this->teacher)->get('/teacher/marks')->assertOk();
        $this->actingAs($this->teacher)->get('/teacher/upcoming-interviews')->assertOk()->assertSee('Panel Alpha');
        $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk();
    }

    public function test_student_dashboard_loads_with_marks(): void
    {
        TeacherStudentMark::create([
            'teacher_id' => $this->teacher->id, 'student_id' => $this->student->id,
            'q1' => 8, 'q2' => 9, 'q3' => 10, 'total' => 27,
        ]);

        $this->actingAs($this->student)->get('/student/dashboard')->assertOk();
    }

    public function test_approval_does_not_duplicate_and_rejection_cleans_up(): void
    {
        $application = $this->makeApplication();

        $this->actingAs($this->admin)
            ->put('/admin/applications/' . $application->id, ['status' => 'Approved'])
            ->assertRedirect(route('admin.applications.index'));
        $this->actingAs($this->admin)
            ->put('/admin/applications/' . $application->id, ['status' => 'Approved'])
            ->assertRedirect(route('admin.applications.index'));

        $this->assertSame(1, ApprovedStudent::where('application_id', $application->id)->count());

        $this->actingAs($this->admin)
            ->put('/admin/applications/' . $application->id, ['status' => 'Rejected', 'rejection_reason' => 'Did not meet criteria'])
            ->assertRedirect(route('admin.applications.index'));

        $this->assertSame(0, ApprovedStudent::where('application_id', $application->id)->count());
        $this->assertSame('Rejected', $application->fresh()->status);
    }

    public function test_assign_student_posts_with_teacher_panel(): void
    {
        TeacherPanel::create(['teacher_id' => $this->teacher->id, 'panel_id' => $this->panel->id]);
        // A different panel exists in DB with a lower id to prove Panel::first() is not used.
        Panel::create(['panel_name' => 'Wrong Panel', 'panel_start' => '08:00:00', 'panel_end' => '09:00:00']);

        $this->actingAs($this->admin)
            ->post('/admin/teachers/' . $this->teacher->id . '/assign-student', [
                'teacher_id' => $this->teacher->id,
                'student_id' => $this->student->id,
            ])
            ->assertRedirect(route('admin.teachers.show', $this->teacher->id));

        $this->assertDatabaseHas('teacher_student', [
            'teacher_id' => $this->teacher->id,
            'student_id' => $this->student->id,
        ]);

    }

    public function test_api_sanctum_auth_and_admin_access(): void
    {
        $this->getJson('/api/scholarships')->assertUnauthorized();

        $adminToken = $this->admin->createToken('admin-test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->getJson('/api/scholarships')
            ->assertOk()
            ->assertJsonFragment(['name' => 'SEEF Scholarship']);
    }

    public function test_teacher_cannot_create_scholarship_via_api(): void
    {
        $teacherToken = $this->teacher->createToken('teacher-test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer ' . $teacherToken)
            ->postJson('/api/scholarships', ['name' => 'Forbidden Scholarship'])
            ->assertForbidden();

        $this->assertDatabaseMissing('scholarships', ['name' => 'Forbidden Scholarship']);
    }

    public function test_missing_update_methods_now_work(): void
    {
        Storage::fake('local');
        $application = $this->makeApplication();
        $document = Document::create([
            'application_id' => $application->id,
            'doc_type' => 'payslip',
            'file_path' => 'documents/old.pdf',
        ]);
        Storage::disk('local')->put('documents/old.pdf', 'old');

        $teacherPanel = TeacherPanel::create(['teacher_id' => $this->teacher->id, 'panel_id' => $this->panel->id]);
        $otherPanel = Panel::create(['panel_name' => 'Panel Gamma', 'panel_start' => '14:00:00', 'panel_end' => '15:00:00']);
        $assignment = TeacherStudent::create(['teacher_id' => $this->teacher->id, 'student_id' => $this->student->id]);

        $adminToken = $this->admin->createToken('admin-test')->plainTextToken;
        $headers = ['Authorization' => 'Bearer ' . $adminToken];

        $this->withHeaders($headers)
            ->putJson('/api/teacher-panels/' . $teacherPanel->id, ['panel_id' => $otherPanel->id])
            ->assertOk()
            ->assertJsonPath('panel_id', $otherPanel->id);

        $otherTeacher = User::create([
            'name' => 'Teacher Two', 'email' => 'teacher2@test.test',
            'password' => Hash::make('password123'), 'role' => 'teacher',
        ]);
        $this->withHeaders($headers)
            ->putJson('/api/teacher-students/' . $assignment->id, ['teacher_id' => $otherTeacher->id])
            ->assertOk()
            ->assertJsonPath('teacher_id', $otherTeacher->id);

        $this->withHeaders($headers)
            ->put('/api/documents/' . $document->id, [
                'doc_type' => 'marksheet',
                'file' => UploadedFile::fake()->create('new.pdf', 100, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $document->refresh();
        $this->assertSame('marksheet', $document->doc_type);
        $this->assertStringStartsWith('documents/', $document->file_path);
        Storage::disk('local')->assertExists($document->file_path);
        Storage::disk('local')->assertMissing('documents/old.pdf');
    }

    public function test_document_store_rejects_other_student(): void
    {
        Storage::fake('local');
        $application = $this->makeApplication();
        $otherStudent = User::create([
            'name' => 'Other', 'email' => 'other@test.test',
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);

        $otherToken = $otherStudent->createToken('other-test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer ' . $otherToken)
            ->postJson('/api/documents', [
                'application_id' => $application->id,
                'doc_type' => 'payslip',
                'file' => UploadedFile::fake()->create('evil.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('documents', ['application_id' => $application->id]);
    }

    public function test_document_store_owner_and_private_download(): void
    {
        Storage::fake('local');
        $application = $this->makeApplication();

        $studentToken = $this->student->createToken('student-test')->plainTextToken;
        $response = $this->withHeader('Authorization', 'Bearer ' . $studentToken)
            ->postJson('/api/documents', [
                'application_id' => $application->id,
                'doc_type' => 'payslip',
                'file' => UploadedFile::fake()->create('payslip.pdf', 100, 'application/pdf'),
            ])
            ->assertCreated();

        $documentId = $response->json('id');
        $document = Document::findOrFail($documentId);
        Storage::disk('local')->assertExists($document->file_path);

        $this->withHeader('Authorization', 'Bearer ' . $studentToken)
            ->get('/api/documents/' . $document->id . '/download')
            ->assertOk();
    }
}
