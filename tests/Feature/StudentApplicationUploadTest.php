<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Upload support for the apply form (and document replacement):
 * jpeg/jpg/png/pdf allowed, per-file limit 20 MB. Oversized or wrong-type
 * files must fail validation with a named error, never a 413.
 */
class StudentApplicationUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private Scholarship $scholarship;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $university = \App\Models\University::create([
            'name' => 'Upload Test University',
            'code' => 'UTU',
            'status' => 'active',
        ]);

        $this->student = User::create([
            'name' => 'Uploader', 'email' => 'up@upload.test',
            'password' => Hash::make('password123'), 'role' => 'student',
        ]);

        \App\Models\StudentProfile::create(['verification_status' => 'approved', 
            'user_id' => $this->student->id,
            'university_id' => $university->id,
            'cgpa' => 3.0,
            'semester' => 1,
            'age' => 20,
            'father_income' => 50000,
        ]);

        $this->scholarship = Scholarship::create([
            'name' => 'Upload Scholarship', 'scholarship_code' => 'UPL1',
            'status' => 'published', 'eligibility_strict' => false,
            'university_id' => $university->id,
        ]);
    }

    private function payload(array $files): array
    {
        return array_merge(['scholarship_id' => $this->scholarship->id], $files);
    }

    public function test_jpeg_jpg_png_and_pdf_are_all_accepted(): void
    {
        $this->actingAs($this->student)->post('/student/apply', $this->payload([
            'payslip' => UploadedFile::fake()->create('payslip.jpg', 500, 'image/jpeg'),
            'marksheet' => UploadedFile::fake()->create('marksheet.png', 500, 'image/png'),
            'document_transcript' => UploadedFile::fake()->create('transcript.jpeg', 500, 'image/jpeg'),
            'document_cnic' => UploadedFile::fake()->create('cnic.pdf', 500, 'application/pdf'),
        ]))->assertRedirect(route('student.dashboard'));

        $application = Application::where('student_id', $this->student->id)->firstOrFail();
        $this->assertNotEmpty($application->payslip);
        $this->assertNotEmpty($application->marksheet);
        $this->assertDatabaseHas('documents', ['application_id' => $application->id, 'doc_type' => 'transcript']);
        $this->assertDatabaseHas('documents', ['application_id' => $application->id, 'doc_type' => 'cnic']);
        foreach ([$application->payslip, $application->marksheet] as $path) {
            Storage::disk('local')->assertExists($path);
        }
    }

    public function test_document_over_20mb_is_rejected_with_validation_error(): void
    {
        $big = UploadedFile::fake()->create('big.pdf', 20481, 'application/pdf');

        $this->actingAs($this->student)->post('/student/apply', $this->payload([
            'payslip' => $big,
            'marksheet' => UploadedFile::fake()->create('marksheet.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors(['payslip']);

        $this->assertSame(0, Application::count());
    }

    public function test_unsupported_file_type_is_rejected(): void
    {
        $this->actingAs($this->student)->post('/student/apply', $this->payload([
            'payslip' => UploadedFile::fake()->create('payslip.txt', 100, 'text/plain'),
            'marksheet' => UploadedFile::fake()->create('marksheet.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors(['payslip']);

        $this->assertSame(0, Application::count());
    }

    public function test_document_replacement_accepts_jpeg_and_enforces_same_limits(): void
    {
        // Seed an application + payslip document, then replace via the
        // student documents endpoint with a JPEG.
        $this->actingAs($this->student)->post('/student/apply', $this->payload([
            'payslip' => UploadedFile::fake()->create('payslip.pdf', 100, 'application/pdf'),
            'marksheet' => UploadedFile::fake()->create('marksheet.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('student.dashboard'));

        $document = \App\Models\Document::where('doc_type', 'payslip')->firstOrFail();
        $oldPath = $document->file_path;

        $this->actingAs($this->student)->post(
            route('documents.replace', $document),
            ['file' => UploadedFile::fake()->create('scan.jpeg', 800, 'image/jpeg')]
        )->assertRedirect();

        $document->refresh();
        Storage::disk('local')->assertExists($oldPath); // old file preserved
        Storage::disk('local')->assertExists($document->file_path);

        // Oversized replacement is rejected.
        $this->actingAs($this->student)->post(
            route('documents.replace', $document),
            ['file' => UploadedFile::fake()->create('huge.pdf', 20481, 'application/pdf')]
        )->assertSessionHasErrors(['file']);
    }
}
