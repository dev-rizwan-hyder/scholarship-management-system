<?php

namespace Tests\Feature;

use App\Models\ScholarshipBudget;
use App\Models\ScholarshipBudgetAllocation;
use App\Models\University;
use App\Models\User;
use App\Services\ScholarshipBudgetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * University-wise allocation of an annual scholarship budget.
 * One annual budget -> multiple university allocations -> unallocated
 * remainder. Allocations are distributions of the annual budget and are
 * never counted as utilization (utilized stays PKR 0 — no per-student
 * award amounts are recorded).
 */
class ScholarshipBudgetAllocationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $uniAdminA;
    private User $uniAdminB;
    private User $teacher;
    private User $student;
    private University $uniA;
    private University $uniB;
    private University $uniC;
    private ScholarshipBudget $budget; // 2026-27, PKR 10,000,000

    protected function setUp(): void
    {
        parent::setUp();

        $this->uniA = $this->makeUniversity('Allocation University Alpha', 'ALA');
        $this->uniB = $this->makeUniversity('Allocation University Beta', 'ALB');
        $this->uniC = $this->makeUniversity('Allocation University Gamma', 'ALG');

        $this->admin = $this->makeUser('admin@alloc.test', 'admin');
        $this->uniAdminA = $this->makeUser('a@alloc.test', 'university_admin', $this->uniA->id);
        $this->uniAdminB = $this->makeUser('b@alloc.test', 'university_admin', $this->uniB->id);
        $this->teacher = $this->makeUser('teacher@alloc.test', 'teacher');
        $this->student = $this->makeUser('student@alloc.test', 'student');

        $this->budget = ScholarshipBudget::create([
            'academic_year' => '2026-27',
            'total_amount' => 10000000,
            'currency' => 'PKR',
        ]);
    }

    private function makeUniversity(string $name, string $code): University
    {
        return University::create([
            'name' => $name, 'code' => $code, 'type' => 'public', 'status' => 'active',
        ]);
    }

    private function makeUser(string $email, string $role, ?int $universityId = null): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email,
            'password' => Hash::make('password123'), 'role' => $role,
            'university_id' => $universityId,
        ]);
    }

    private function allocate(University $university, string $amount, ?string $description = null): ScholarshipBudgetAllocation
    {
        return ScholarshipBudgetAllocation::create([
            'scholarship_budget_id' => $this->budget->id,
            'university_id' => $university->id,
            'allocated_amount' => $amount,
            'description' => $description,
        ]);
    }

    public function test_admin_can_allocate_budget_to_a_university(): void
    {
        $this->actingAs($this->admin)->post(
            route('admin.budgets.allocations.store', $this->budget),
            ['university_id' => $this->uniA->id, 'allocated_amount' => '3000000', 'description' => 'Undergraduate allocation']
        )->assertRedirect(route('admin.budgets.allocations.index', $this->budget));

        $this->assertDatabaseHas('scholarship_budget_allocations', [
            'scholarship_budget_id' => $this->budget->id,
            'university_id' => $this->uniA->id,
            'allocated_amount' => '3000000.00',
            'description' => 'Undergraduate allocation',
        ]);
    }

    public function test_two_universities_can_receive_allocations_for_same_year(): void
    {
        $this->actingAs($this->admin)->post(route('admin.budgets.allocations.store', $this->budget), [
            'university_id' => $this->uniA->id, 'allocated_amount' => '3000000',
        ])->assertRedirect(route('admin.budgets.allocations.index', $this->budget));

        $this->actingAs($this->admin)->post(route('admin.budgets.allocations.store', $this->budget), [
            'university_id' => $this->uniB->id, 'allocated_amount' => '4000000',
        ])->assertRedirect(route('admin.budgets.allocations.index', $this->budget));

        $this->assertSame(2, ScholarshipBudgetAllocation::count());

        $response = $this->actingAs($this->admin)
            ->get(route('admin.budgets.allocations.index', $this->budget))
            ->assertOk()
            ->assertSee('Allocation University Alpha')
            ->assertSee('Allocation University Beta')
            ->assertSee('PKR 10,000,000')   // annual budget
            ->assertSee('PKR 7,000,000')    // total allocated
            ->assertSee('PKR 3,000,000');   // unallocated

        $this->assertSame('7000000.00', $response->viewData('allocatedTotal'));
        $this->assertSame('3000000.00', $response->viewData('unallocated'));
    }

    public function test_duplicate_allocation_for_same_university_and_year_is_rejected(): void
    {
        $this->allocate($this->uniA, '3000000');

        $this->actingAs($this->admin)->post(route('admin.budgets.allocations.store', $this->budget), [
            'university_id' => $this->uniA->id, 'allocated_amount' => '1000000',
        ])->assertSessionHasErrors(['university_id']);

        $this->assertSame(1, ScholarshipBudgetAllocation::count());
    }

    public function test_total_allocation_cannot_exceed_annual_budget(): void
    {
        $this->allocate($this->uniA, '9000000');

        // 9,000,000 + 2,000,000 > 10,000,000 annual budget.
        $this->actingAs($this->admin)->post(route('admin.budgets.allocations.store', $this->budget), [
            'university_id' => $this->uniB->id, 'allocated_amount' => '2000000',
        ])->assertSessionHasErrors(['allocated_amount']);

        $this->assertDatabaseMissing('scholarship_budget_allocations', ['university_id' => $this->uniB->id]);

        // A single allocation larger than the whole annual budget is also rejected.
        $this->actingAs($this->admin)->post(route('admin.budgets.allocations.store', $this->budget), [
            'university_id' => $this->uniC->id, 'allocated_amount' => '10000001',
        ])->assertSessionHasErrors(['allocated_amount']);

        // Negative amounts are rejected.
        $this->actingAs($this->admin)->post(route('admin.budgets.allocations.store', $this->budget), [
            'university_id' => $this->uniC->id, 'allocated_amount' => '-500',
        ])->assertSessionHasErrors(['allocated_amount']);

        $this->assertSame(1, ScholarshipBudgetAllocation::count());
    }

    public function test_editing_allocation_recalculates_available_balance(): void
    {
        $allocationA = $this->allocate($this->uniA, '3000000');
        $this->allocate($this->uniB, '4000000');

        // A can grow to 3,000,000 + 3,000,000 unallocated = 6,000,000.
        $this->actingAs($this->admin)->put(
            route('admin.budgets.allocations.update', [$this->budget, $allocationA]),
            ['allocated_amount' => '6000000', 'description' => 'Increased']
        )->assertRedirect(route('admin.budgets.allocations.index', $this->budget));

        $this->assertSame('6000000.00', $allocationA->fresh()->allocated_amount);
        $this->assertSame('10000000.00', (string) bcadd($allocationA->fresh()->allocated_amount, '4000000', 2));

        // One rupee beyond the available balance is rejected; the
        // submitted university is ignored (allocations never move universities).
        $this->actingAs($this->admin)->put(
            route('admin.budgets.allocations.update', [$this->budget, $allocationA]),
            ['allocated_amount' => '6000001', 'university_id' => $this->uniC->id]
        )->assertSessionHasErrors(['allocated_amount']);

        $this->assertSame('6000000.00', $allocationA->fresh()->allocated_amount);
        $this->assertSame($this->uniA->id, $allocationA->fresh()->university_id);

        // An allocation from a different budget cannot be edited through this URL.
        $otherBudget = ScholarshipBudget::create([
            'academic_year' => '2027-28', 'total_amount' => 5000000, 'currency' => 'PKR',
        ]);
        $foreign = ScholarshipBudgetAllocation::create([
            'scholarship_budget_id' => $otherBudget->id,
            'university_id' => $this->uniC->id,
            'allocated_amount' => '1000000',
        ]);
        $this->actingAs($this->admin)->get(
            route('admin.budgets.allocations.edit', [$this->budget, $foreign])
        )->assertNotFound();
    }

    public function test_reducing_annual_budget_below_allocated_total_is_rejected(): void
    {
        $this->allocate($this->uniA, '3000000');
        $this->allocate($this->uniB, '4000000');

        $this->actingAs($this->admin)->put(route('admin.budgets.update', $this->budget), [
            'academic_year' => '2026-27', 'total_amount' => 6000000,
        ])->assertSessionHasErrors(['total_amount']);
        $this->assertStringContainsString('already allocated', session('errors')->first('total_amount'));

        $this->assertSame('10000000.00', $this->budget->fresh()->total_amount);
        $this->assertSame(2, ScholarshipBudgetAllocation::count());

        // Reducing to exactly the allocated total is allowed and preserves allocations.
        $this->actingAs($this->admin)->put(route('admin.budgets.update', $this->budget), [
            'academic_year' => '2026-27', 'total_amount' => 7000000,
        ])->assertRedirect(route('admin.budgets.index'));

        $this->assertSame('7000000.00', $this->budget->fresh()->total_amount);
        $this->assertSame(2, ScholarshipBudgetAllocation::count());
    }

    public function test_unallocated_balance_calculation(): void
    {
        $service = app(ScholarshipBudgetService::class);

        $this->assertSame('10000000.00', $service->unallocatedFor($this->budget));
        $this->assertSame('0.00', $service->allocatedTotalFor($this->budget->id));

        $this->allocate($this->uniA, '3000000');
        $this->allocate($this->uniB, '4000000');
        $this->allocate($this->uniC, '2000000.50');

        $this->assertSame('9000000.50', $service->allocatedTotalFor($this->budget->id));
        $this->assertSame('999999.50', $service->unallocatedFor($this->budget));
    }

    public function test_university_admin_sees_only_own_allocation(): void
    {
        $this->allocate($this->uniA, '3111111', 'Alpha undergraduate');
        $this->allocate($this->uniB, '4222222', 'Beta secret description');

        $response = $this->actingAs($this->uniAdminA)
            ->get(route('university_admin.budget.allocation'))
            ->assertOk()
            ->assertSee('2026-27')
            ->assertSee('PKR 3,111,111')
            ->assertSee('Alpha undergraduate')
            ->assertDontSee('PKR 4,222,222')
            ->assertDontSee('Beta secret description')
            ->assertDontSee('Allocation University Beta');

        $this->assertCount(1, $response->viewData('allocations'));
    }

    public function test_university_admin_cannot_create_or_edit_allocations(): void
    {
        $allocation = $this->allocate($this->uniA, '3000000');

        $this->actingAs($this->uniAdminA)->get(route('admin.budgets.allocations.index', $this->budget))->assertForbidden();
        $this->actingAs($this->uniAdminA)->get(route('admin.budgets.allocations.create', $this->budget))->assertForbidden();
        $this->actingAs($this->uniAdminA)->post(route('admin.budgets.allocations.store', $this->budget), [
            'university_id' => $this->uniB->id, 'allocated_amount' => '1',
        ])->assertForbidden();
        $this->actingAs($this->uniAdminA)->get(route('admin.budgets.allocations.edit', [$this->budget, $allocation]))->assertForbidden();
        $this->actingAs($this->uniAdminA)->put(route('admin.budgets.allocations.update', [$this->budget, $allocation]), [
            'allocated_amount' => '1',
        ])->assertForbidden();

        // Annual central budget is also off-limits.
        $this->actingAs($this->uniAdminA)->get(route('admin.budgets.index'))->assertForbidden();
        $this->actingAs($this->uniAdminA)->put(route('admin.budgets.update', $this->budget), [
            'academic_year' => '2026-27', 'total_amount' => '1',
        ])->assertForbidden();

        $this->assertSame('3000000.00', $allocation->fresh()->allocated_amount);
        $this->assertSame(1, ScholarshipBudgetAllocation::count());
    }

    public function test_teacher_and_student_cannot_access_allocation_pages(): void
    {
        $allocation = $this->allocate($this->uniA, '3000000');

        foreach ([$this->teacher, $this->student] as $user) {
            $this->actingAs($user)->get(route('admin.budgets.allocations.index', $this->budget))->assertForbidden();
            $this->actingAs($user)->get(route('admin.budgets.allocations.create', $this->budget))->assertForbidden();
            $this->actingAs($user)->get(route('admin.budgets.allocations.edit', [$this->budget, $allocation]))->assertForbidden();
            $this->actingAs($user)->get(route('university_admin.budget.allocation'))->assertForbidden();
        }

        $this->assertSame(1, ScholarshipBudgetAllocation::count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.budgets.allocations.index', $this->budget))
            ->assertRedirect(route('login'));
        $this->get(route('university_admin.budget.allocation'))
            ->assertRedirect(route('login'));
    }

    public function test_existing_annual_budget_functionality_continues_working(): void
    {
        // Create another annual budget.
        $this->actingAs($this->admin)->post(route('admin.budgets.store'), [
            'academic_year' => '2027-28', 'total_amount' => 5000000,
        ])->assertRedirect(route('admin.budgets.index'));
        $this->assertDatabaseHas('scholarship_budgets', ['academic_year' => '2027-28', 'currency' => 'PKR']);

        // Duplicate year still rejected.
        $this->actingAs($this->admin)->post(route('admin.budgets.store'), [
            'academic_year' => '2027-28', 'total_amount' => 1,
        ])->assertSessionHasErrors(['academic_year']);

        // History lists both years; allocations stay attached to their own year.
        $this->allocate($this->uniA, '1000000');
        $this->actingAs($this->admin)->get(route('admin.budgets.index'))
            ->assertOk()->assertSee('2027-28')->assertSee('2026-27')
            ->assertSee('PKR 10,000,000')->assertSee('PKR 1,000,000');
    }

    public function test_utilization_remains_zero_and_dashboard_shows_allocation_figures(): void
    {
        $this->allocate($this->uniA, '3000000');
        $this->allocate($this->uniB, '4000000');

        $service = app(ScholarshipBudgetService::class);
        $summary = $service->summaryForCurrent();
        $this->assertSame(0.0, $summary['utilized']);
        $this->assertSame(0.0, $summary['percentage']);
        $this->assertSame(7000000.0, $summary['allocated']);
        $this->assertSame(3000000.0, $summary['unallocated']);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total Allocated Budget')
            ->assertSee('Allocated to Universities')
            ->assertSee('Unallocated Balance')
            ->assertSee('PKR 7,000,000')
            ->assertSee('PKR 3,000,000')
            ->assertSee('Utilized amount is currently PKR 0 because individual scholarship award amounts are not recorded.');
    }

    public function test_allocation_pages_render_for_admin(): void
    {
        $allocation = $this->allocate($this->uniA, '3000000');

        $this->actingAs($this->admin)->get(route('admin.budgets.allocations.create', $this->budget))
            ->assertOk()
            ->assertSee('Allocate University Budget')
            ->assertSee('Allocation University Beta')   // not yet allocated
            ->assertDontSee('Allocation University Alpha'); // already allocated, excluded

        $this->actingAs($this->admin)->get(route('admin.budgets.allocations.edit', [$this->budget, $allocation]))
            ->assertOk()
            ->assertSee('Edit University Allocation')
            ->assertSee('Allocation University Alpha')
            ->assertSee('3000000', false);
    }
}
