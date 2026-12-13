<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\Scholarship;
use App\Models\StudentProfile;
use App\Models\TeacherStudentMark;
use App\Models\University;
use App\Models\User;
use App\Services\ScholarshipEligibilityService;
use App\Services\ScholarshipMeritService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Regression coverage for the complete removal of the Campus / Faculty /
 * Department / DegreeProgram academic-structure entities. The final
 * structure is University -> Student -> Scholarship Application ->
 * Interview -> Merit -> Final Selection. Removing the four entities must
 * not disturb registration, profiles, scoping, eligibility, applications,
 * interviews, merit calculation or CSV reporting.
 */
class AcademicStructureRemovalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdminA;
    private University $uniA;
    private University $uniB;
    private AcademicSession $sessionA;
    private AcademicSession $sessionB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uniA = University::create([
            'name' => 'Removal University A', 'code' => 'RUA', 'type' => 'public', 'status' => 'active',
        ]);
        $this->uniB = University::create([
            'name' => 'Removal University B', 'code' => 'RUB', 'type' => 'public', 'status' => 'active',
        ]);
        $this->sessionA = AcademicSession::create([
            'university_id' => $this->uniA->id, 'name' => 'Fall 2026',
            'academic_year' => '2026-27', 'application_status' => 'open', 'session_status' => 'active',
        ]);
        $this->sessionB = AcademicSession::create([
            'university_id' => $this->uniB->id, 'name' => 'Fall 2026',
            'academic_year' => '2026-27', 'application_status' => 'open', 'session_status' => 'active',
        ]);

        $this->admin = User::create([
            'name' => 'Central Admin', 'email' => 'admin@removal.test',
            'password' => Hash::make('password123'), 'role' => 'admin',
        ]);
        $this->uniAdminA = User::create([
            'name' => 'Admin A', 'email' => 'a@removal.test',
            'password' => Hash::make('password123'), 'role' => 'university_admin',
            'university_id' => $this->uniA->id,
        ]);
    }

    private function makeStudent(string $email): User
    {
        return User::create([
            'name' => 'Student', 'email' => $email,
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);
    }

    private function fakeFile(string $name = 'file.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    public function test_removed_tables_and_columns_are_gone_but_university_links_remain(): void
    {
        foreach (['campuses', 'faculties', 'departments', 'degree_programs'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Table {$table} must not exist");
        }

        foreach (['campus_id', 'faculty_id', 'department_id', 'degree_program_id'] as $column) {
            $this->assertFalse(Schema::hasColumn('student_profiles', $column), "student_profiles.{$column} must not exist");
            $this->assertFalse(Schema::hasColumn('scholarships', $column), "scholarships.{$column} must not exist");
        }

        // The University -> Student relationship is preserved.
        $this->assertTrue(Schema::hasColumn('student_profiles', 'university_id'));
        $this->assertTrue(Schema::hasColumn('student_profiles', 'academic_session_id'));
        $this->assertTrue(Schema::hasColumn('users', 'university_id'));
        $this->assertTrue(Schema::hasColumn('scholarships', 'university_id'));
        $this->assertTrue(Schema::hasColumn('scholarships', 'academic_session_id'));
    }

    public function test_removed_entity_management_routes_return_404(): void
    {
        foreach (['campuses', 'faculties', 'departments', 'programs'] as $segment) {
            $this->actingAs($this->admin)->get('/admin/' . $segment)->assertNotFound();
            $this->actingAs($this->uniAdminA)->get('/university-admin/' . $segment)->assertNotFound();
        }

        Sanctum::actingAs($this->admin);
        foreach (['campuses', 'faculties', 'departments', 'degree-programs'] as $segment) {
            $this->getJson('/api/' . $segment)->assertNotFound();
        }
    }

    public function test_student_registers_and_maintains_profile_without_removed_entities(): void
    {
        // Public registration needs no campus/faculty/department/program.
        $this->post('/signup', [
            'name' => 'New Student',
            'email' => 'newstudent@removal.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'university_id' => $this->uniA->id,
            'cgpa' => 3.40,
            'semester' => 3,
        ])->assertRedirect(route('student.dashboard'));

        $student = User::where('email', 'newstudent@removal.test')->firstOrFail();
        $this->assertSame('student', $student->role);
        $this->assertNull($student->university_id);

        // Profile page renders with university/session only.
        $this->actingAs($student)->get('/profile')
            ->assertOk()
            ->assertDontSee('Degree Program')
            ->assertDontSee('Faculty')
            ->assertDontSee('Campus');

        // Profile create/update works with university + session only.
        $this->actingAs($student)->post(route('student.profile.upsert'), [
            'university_id' => $this->uniA->id,
            'academic_session_id' => $this->sessionA->id,
            'academic_year' => '2026-27',
            'cgpa' => 3.40,
            'semester' => 3,
            'age' => 20,
            'father_income' => 500000,
        ])->assertRedirect();

        $profile = $student->fresh()->studentProfile;
        $this->assertNotNull($profile);
        $this->assertSame($this->uniA->id, $profile->university_id);
        $this->assertSame($this->sessionA->id, $profile->academic_session_id);
        $this->assertSame('3.40', (string) $profile->cgpa);
    }

    public function test_university_scoping_still_works_after_removal(): void
    {
        $studentA = $this->makeStudent('studenta@removal.test');
        $studentB = $this->makeStudent('studentb@removal.test');
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $studentA->id, 'university_id' => $this->uniA->id,
            'academic_session_id' => $this->sessionA->id, 'cgpa' => 3.40,
        ]);
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $studentB->id, 'university_id' => $this->uniB->id,
            'academic_session_id' => $this->sessionB->id, 'cgpa' => 3.40,
        ]);

        // University admin A sees only university A's students.
        $this->actingAs($this->uniAdminA)->get('/university-admin/students')
            ->assertOk()
            ->assertSee('studenta@removal.test')
            ->assertDontSee('studentb@removal.test');

        // Central admin sees both.
        $this->actingAs($this->admin)->get('/admin/students')
            ->assertOk()
            ->assertSee('studenta@removal.test')
            ->assertSee('studentb@removal.test');
    }

    public function test_eligibility_and_application_without_removed_entities(): void
    {
        Storage::fake('local');
        $service = app(ScholarshipEligibilityService::class);

        $scholarship = Scholarship::create([
            'name' => 'Removal Regression Scholarship',
            'scholarship_code' => 'REM-1',
            'status' => 'published',
            'eligibility_strict' => true,
            'university_id' => $this->uniA->id,
            'min_cgpa' => 3.00,
            'max_income' => 1000000,
            'min_semester' => 1,
        ]);

        $eligible = $this->makeStudent('eligible@removal.test');
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $eligible->id, 'university_id' => $this->uniA->id,
            'academic_session_id' => $this->sessionA->id,
            'cgpa' => 3.50, 'semester' => 4, 'age' => 21, 'father_income' => 500000,
        ]);
        $this->assertTrue($service->evaluate($eligible->fresh(), $scholarship)['eligible']);

        $otherUniversity = $this->makeStudent('otheruni@removal.test');
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $otherUniversity->id, 'university_id' => $this->uniB->id,
            'academic_session_id' => $this->sessionB->id,
            'cgpa' => 3.50, 'semester' => 4, 'age' => 21, 'father_income' => 500000,
        ]);
        $this->assertFalse($service->evaluate($otherUniversity->fresh(), $scholarship)['eligible']);

        // Non-CGPA criteria still enforced: low CGPA at the right university fails.
        $weak = $this->makeStudent('weak@removal.test');
        StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $weak->id, 'university_id' => $this->uniA->id,
            'cgpa' => 2.50, 'semester' => 4, 'age' => 21, 'father_income' => 500000,
        ]);
        $this->assertFalse($service->evaluate($weak->fresh(), $scholarship)['eligible']);

        // End-to-end application with university + session only.
        $applicant = $this->makeStudent('applicant@removal.test');
        // Verified profile already holds the same academic details the form
        // re-submits, so the approval stays valid.
        StudentProfile::create(['verification_status' => 'approved',
            'user_id' => $applicant->id, 'university_id' => $this->uniA->id,
            'academic_session_id' => $this->sessionA->id, 'academic_year' => '2026-27',
            'cgpa' => 3.50, 'semester' => 4, 'age' => 21, 'father_income' => 500000,
        ]);
        $this->actingAs($applicant)->post('/student/apply', [
            'scholarship_id' => $scholarship->id,
            'payslip' => $this->fakeFile('payslip.pdf'),
            'marksheet' => $this->fakeFile('marksheet.pdf'),
            'cgpa' => 3.50, 'semester' => 4, 'age' => 21, 'income' => 500000,
            'university_id' => $this->uniA->id,
            'academic_session_id' => $this->sessionA->id,
            'academic_year' => '2026-27',
        ])->assertRedirect(route('student.dashboard'));

        $this->assertDatabaseHas('applications', [
            'scholarship_id' => $scholarship->id, 'student_id' => $applicant->id,
        ]);
        $profile = $applicant->fresh()->studentProfile;
        $this->assertSame($this->uniA->id, $profile->university_id);
        $this->assertSame($this->sessionA->id, $profile->academic_session_id);
    }

    public function test_interview_and_merit_calculation_are_unchanged(): void
    {
        $scholarship = Scholarship::create([
            'name' => 'Merit Regression Scholarship',
            'scholarship_code' => 'REM-2',
            'status' => 'published',
            'academic_weight' => 60,
            'interview_weight' => 40,
        ]);

        $student = $this->makeStudent('meritstudent@removal.test');
        $profile = StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $student->id, 'university_id' => $this->uniA->id,
            'cgpa' => 3.20, 'semester' => 4, 'age' => 21, 'father_income' => 500000,
        ]);
        $application = Application::create([
            'student_id' => $student->id, 'scholarship_id' => $scholarship->id, 'status' => 'Approved',
        ]);

        $service = app(ScholarshipMeritService::class);
        $config = $service->scoringConfig($scholarship);
        $this->assertSame(60, $config['academic_weight']);
        $this->assertSame(40, $config['interview_weight']);

        // Complete interview (90/80/70 of 100) -> 80% interview.
        $completeRow = new TeacherStudentMark([
            'teacher_id' => 999, 'student_id' => $student->id,
            'q1' => 90, 'q2' => 80, 'q3' => 70,
        ]);
        $result = $service->calculateForApplication($application, $config, $profile, collect([$completeRow]));
        $this->assertSame('complete', $result['assessment_status']);
        $this->assertSame(80.00, $result['academic_percentage']); // 3.20/4.00 linear
        $this->assertSame(80.00, $result['interview_percentage']);
        $this->assertSame(80.00, $result['final_merit_score']); // 60%*80 + 40%*80

        // Partial assessment (one question NULL) is never scored.
        $partialRow = new TeacherStudentMark([
            'teacher_id' => 999, 'student_id' => $student->id,
            'q1' => 90, 'q2' => null, 'q3' => 70,
        ]);
        $partial = $service->calculateForApplication($application, $config, $profile, collect([$partialRow]));
        $this->assertSame('incomplete', $partial['assessment_status']);
        $this->assertNull($partial['final_merit_score']);
    }

    public function test_csv_report_still_exports(): void
    {
        $scholarship = Scholarship::create([
            'name' => 'Report Regression Scholarship',
            'scholarship_code' => 'REM-3',
            'status' => 'published',
            'university_id' => $this->uniA->id,
        ]);
        $student = $this->makeStudent('reportstudent@removal.test');
        Application::create([
            'student_id' => $student->id, 'scholarship_id' => $scholarship->id, 'status' => 'Pending',
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.applications.export'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('reportstudent@removal.test', $response->streamedContent());
    }
}
