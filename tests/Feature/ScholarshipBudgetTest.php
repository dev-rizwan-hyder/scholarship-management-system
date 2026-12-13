<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApprovedStudent;
use App\Models\Scholarship;
use App\Models\ScholarshipBudget;
use App\Models\University;
use App\Models\User;
use App\Services\ScholarshipBudgetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Basic Scholarship Budget Overview (Super Admin only).
 *
 * Audit note: the existing selection data records no per-student monetary
 * allocation (approved_students / selection decisions carry no amount;
 * scholarships carry tuition_coverage %, monthly_stipend and duration as
 * parameters only). Utilized budget is therefore PKR 0 by design — no
 * financial records are invented — and the calculation service is the
 * single extension point if allocation amounts are ever recorded.
 */
class ScholarshipBudgetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdmin;
    private User $teacher;
    private User $student;
    private University $university;

    protected function setUp(): void
    {
        parent::setUp();

        $this->university = University::create([
            'name' => 'Budget University', 'code' => 'BUD', 'type' => 'public', 'status' => 'active',
        ]);
        $this->admin = $this->makeUser('admin@budget.test', 'admin');
        $this->uniAdmin = $this->makeUser('uni@budget.test', 'university_admin', $this->university->id);
        $this->teacher = $this->makeUser('teacher@budget.test', 'teacher');
        $this->student = $this->makeUser('student@budget.test', 'student');
    }

    private function makeUser(string $email, string $role, ?int $universityId = null): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email,
            'password' => Hash::make('password123'), 'role' => $role,
            'university_id' => $universityId,
        ]);
    }

    private function makeBudget(string $year, float $amount, ?string $description = null): ScholarshipBudget
    {
        return ScholarshipBudget::create([
            'academic_year' => $year,
            'total_amount' => $amount,
            'currency' => 'PKR',
            'description' => $description,
        ]);
    }

    public function test_admin_can_create_budget_with_academic_year_and_pkr_default(): void
    {
        $this->actingAs($this->admin)->post(route('admin.budgets.store'), [
            'academic_year' => '2026-27',
            'total_amount' => 1000000,
            'description' => 'Overall scholarship budget',
        ])->assertRedirect(route('admin.budgets.index'));

        $this->assertDatabaseHas('scholarship_budgets', [
            'academic_year' => '2026-27',
            'total_amount' => 1000000,
            'currency' => 'PKR',
            'description' => 'Overall scholarship budget',
        ]);
    }

    public function test_admin_can_edit_existing_budget(): void
    {
        $budget = $this->makeBudget('2026-27', 1000000);

        $this->actingAs($this->admin)->put(route('admin.budgets.update', $budget), [
            'academic_year' => '2026-27',
            'total_amount' => 1250000,
            'description' => 'Revised allocation',
        ])->assertRedirect(route('admin.budgets.index'));

        $this->assertSame('1250000.00', $budget->fresh()->total_amount);
        $this->assertSame('Revised allocation', $budget->fresh()->description);
    }

    public function test_budget_validation_rules(): void
    {
        $this->makeBudget('2026-27', 1000000);

        // Duplicate academic year rejected.
        $this->actingAs($this->admin)->post(route('admin.budgets.store'), [
            'academic_year' => '2026-27', 'total_amount' => 500000,
        ])->assertSessionHasErrors(['academic_year']);

        // Malformed academic year rejected.
        $this->actingAs($this->admin)->post(route('admin.budgets.store'), [
            'academic_year' => '2026', 'total_amount' => 500000,
        ])->assertSessionHasErrors(['academic_year']);

        // Negative amount rejected.
        $this->actingAs($this->admin)->post(route('admin.budgets.store'), [
            'academic_year' => '2027-28', 'total_amount' => -1,
        ])->assertSessionHasErrors(['total_amount']);

        // Missing amount rejected.
        $this->actingAs($this->admin)->post(route('admin.budgets.store'), [
            'academic_year' => '2027-28',
        ])->assertSessionHasErrors(['total_amount']);

        $this->assertSame(1, ScholarshipBudget::count());
    }

    public function test_budget_history_lists_years_with_pkr_amounts(): void
    {
        $this->makeBudget('2025-26', 500000, 'Previous year');
        $this->makeBudget('2026-27', 1000000, 'Current year');

        $response = $this->actingAs($this->admin)->get(route('admin.budgets.index'))->assertOk();
        $response->assertSee('2026-27')->assertSee('2025-26')
            ->assertSee('PKR 1,000,000')->assertSee('PKR 500,000')
            ->assertSee('Remaining Budget')->assertSee('Utilization');

        // Newest academic year first.
        $ids = $response->viewData('budgets')->pluck('academic_year')->all();
        $this->assertSame(['2026-27', '2025-26'], $ids);
    }

    public function test_calculation_formulas_and_zero_budget_safety(): void
    {
        $service = app(ScholarshipBudgetService::class);

        $figures = $service->calculate(1000000, 250000);
        $this->assertSame(750000.0, $figures['remaining']);
        $this->assertSame(25.0, $figures['percentage']);

        $zero = $service->calculate(0, 0);
        $this->assertSame(0.0, $zero['remaining']);
        $this->assertSame(0.0, $zero['percentage']); // no division by zero

        $full = $service->calculate(500000, 500000);
        $this->assertSame(0.0, $full['remaining']);
        $this->assertSame(100.0, $full['percentage']);
    }

    public function test_utilized_budget_is_zero_because_no_allocation_amounts_are_recorded(): void
    {
        // Even with final selections / approved students recorded, no
        // monetary allocation exists to count — pending and rejected
        // applications likewise carry no amount and are never counted.
        $scholarship = Scholarship::create([
            'name' => 'Budget Audit Scholarship', 'scholarship_code' => 'BUD-1',
            'status' => 'published', 'monthly_stipend' => 10000, 'duration' => 12,
            'tuition_coverage' => 50, 'university_id' => $this->university->id,
        ]);
        $application = Application::create([
            'student_id' => $this->student->id, 'scholarship_id' => $scholarship->id, 'status' => 'Approved',
        ]);
        ApprovedStudent::create([
            'application_id' => $application->id,
            'student_id' => $this->student->id,
            'scholarship_id' => $scholarship->id,
        ]);

        $budget = $this->makeBudget('2026-27', 1000000);
        $service = app(ScholarshipBudgetService::class);

        $this->assertSame(0.0, $service->utilizedFor($budget));
        $summary = $service->summaryForCurrent();
        $this->assertSame(1000000.0, $summary['total']);
        $this->assertSame(0.0, $summary['utilized']);
        $this->assertSame(1000000.0, $summary['remaining']);
        $this->assertSame(0.0, $summary['percentage']);
    }

    public function test_only_super_admin_can_access_budget_management(): void
    {
        $budget = $this->makeBudget('2026-27', 1000000);

        foreach ([$this->uniAdmin, $this->teacher, $this->student] as $user) {
            $this->actingAs($user)->get(route('admin.budgets.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.budgets.create'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.budgets.edit', $budget))->assertForbidden();
            $this->actingAs($user)->post(route('admin.budgets.store'), [
                'academic_year' => '2027-28', 'total_amount' => 1,
            ])->assertForbidden();
            $this->actingAs($user)->put(route('admin.budgets.update', $budget), [
                'academic_year' => '2026-27', 'total_amount' => 1,
            ])->assertForbidden();
        }

        $this->assertSame('1000000.00', $budget->fresh()->total_amount);
        $this->assertSame(1, ScholarshipBudget::count());

        // Guests are sent to login.
        auth()->logout();
        $this->get(route('admin.budgets.index'))->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_budget_cards_and_empty_state(): void
    {
        // Empty state: no budget yet.
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $summary = $response->viewData('budgetSummary');
        $this->assertFalse($summary['has_budget']);
        $response->assertSee('No scholarship budget has been created yet.');

        // With budgets for two years, the dashboard uses the latest year.
        $this->makeBudget('2025-26', 500000);
        $this->makeBudget('2026-27', 1000000);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $summary = $response->viewData('budgetSummary');
        $this->assertTrue($summary['has_budget']);
        $this->assertSame('2026-27', $summary['academic_year']);
        $this->assertSame(1000000.0, $summary['total']);
        $this->assertSame(0.0, $summary['utilized']);
        $this->assertSame(1000000.0, $summary['remaining']);
        $this->assertSame(0.0, $summary['percentage']);

        $response->assertSee('Total Allocated Budget')
            ->assertSee('Utilized Budget')
            ->assertSee('Remaining Budget')
            ->assertSee('Budget Utilization Percentage')
            ->assertSee('PKR 1,000,000')
            ->assertSee('2026-27')
            ->assertSee('role="progressbar"', false);
    }

    public function test_dashboard_with_zero_budget_is_safe(): void
    {
        $this->makeBudget('2026-27', 0);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $summary = $response->viewData('budgetSummary');
        $this->assertSame(0.0, $summary['total']);
        $this->assertSame(0.0, $summary['percentage']);
        $response->assertSee('0.00%');
    }

    public function test_budget_pages_render_for_admin(): void
    {
        $budget = $this->makeBudget('2026-27', 1000000);

        $this->actingAs($this->admin)->get(route('admin.budgets.create'))
            ->assertOk()->assertSee('Create Scholarship Budget')->assertSee('2026-27', false);

        $this->actingAs($this->admin)->get(route('admin.budgets.edit', $budget))
            ->assertOk()->assertSee('Edit Scholarship Budget')->assertSee('1000000', false);
    }
}
