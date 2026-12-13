<?php

namespace App\Http\Controllers;

use App\Models\ScholarshipBudget;
use App\Models\ScholarshipBudgetAllocation;
use App\Models\University;
use App\Services\ScholarshipBudgetService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ScholarshipBudgetAllocationController extends Controller
{
    public function __construct(private ScholarshipBudgetService $budgets)
    {
    }

    // ------------------------------------------------------------------
    // Central Admin (Super Admin) management
    // ------------------------------------------------------------------

    public function index(ScholarshipBudget $budget)
    {
        $this->ensureAdmin();

        $allocations = $budget->allocations()
            ->with('university')
            ->get()
            ->sortBy(fn ($allocation) => $allocation->university?->name ?? '')
            ->values();

        return view('budgets.allocations.index', [
            'budget' => $budget,
            'allocations' => $allocations,
            'allocatedTotal' => $this->budgets->allocatedTotalFor($budget->id),
            'unallocated' => $this->budgets->unallocatedFor($budget),
        ]);
    }

    public function create(ScholarshipBudget $budget)
    {
        $this->ensureAdmin();

        $allocatedUniversityIds = $budget->allocations()->pluck('university_id')->all();
        $universities = University::query()
            ->whereNotIn('id', $allocatedUniversityIds)
            ->orderBy('name')
            ->get();

        return view('budgets.allocations.create', [
            'budget' => $budget,
            'allocation' => new ScholarshipBudgetAllocation(['scholarship_budget_id' => $budget->id]),
            'universities' => $universities,
            'unallocated' => $this->budgets->unallocatedFor($budget),
        ]);
    }

    public function store(Request $request, ScholarshipBudget $budget)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'university_id' => [
                'required', 'integer', 'exists:universities,id',
                Rule::unique('scholarship_budget_allocations', 'university_id')
                    ->where('scholarship_budget_id', $budget->id),
            ],
            'allocated_amount' => ['required', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'description' => 'nullable|string|max:1000',
        ]);

        $this->budgets->allocate(
            $budget,
            (int) $validated['university_id'],
            bcadd($validated['allocated_amount'], '0', 2),
            $validated['description'] ?? null
        );

        return redirect()->route('admin.budgets.allocations.index', $budget)
            ->with('success', 'Budget allocated successfully.');
    }

    public function edit(ScholarshipBudget $budget, ScholarshipBudgetAllocation $allocation)
    {
        $this->ensureAdmin();
        $this->ensureBelongs($budget, $allocation);

        // Maximum editable amount: current allocation + unallocated balance.
        $maxEditable = bcadd(
            (string) $allocation->allocated_amount,
            $this->budgets->unallocatedFor($budget),
            2
        );

        return view('budgets.allocations.edit', [
            'budget' => $budget,
            'allocation' => $allocation->load('university'),
            'maxEditable' => $maxEditable,
        ]);
    }

    public function update(Request $request, ScholarshipBudget $budget, ScholarshipBudgetAllocation $allocation)
    {
        $this->ensureAdmin();
        $this->ensureBelongs($budget, $allocation);

        $validated = $request->validate([
            'allocated_amount' => ['required', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'description' => 'nullable|string|max:1000',
        ]);

        // The university of an allocation never changes.
        $this->budgets->updateAllocation(
            $allocation,
            bcadd($validated['allocated_amount'], '0', 2),
            $validated['description'] ?? null
        );

        return redirect()->route('admin.budgets.allocations.index', $budget)
            ->with('success', 'University allocation updated successfully.');
    }

    // ------------------------------------------------------------------
    // University Admin (read-only, own university only)
    // ------------------------------------------------------------------

    public function mine()
    {
        $user = request()->user();
        abort_unless($user?->isUniversityAdmin() && $user->university_id, 403);

        $allocations = ScholarshipBudgetAllocation::query()
            ->where('university_id', $user->university_id)
            ->with('budget')
            ->get()
            ->sortByDesc(fn ($allocation) => $allocation->budget?->academic_year ?? '')
            ->values();

        return view('university-admin.budget-allocation', [
            'allocations' => $allocations,
            'university' => $user->university,
        ]);
    }

    private function ensureAdmin(): void
    {
        abort_unless(request()->user()?->isAdmin(), 403);
    }

    private function ensureBelongs(ScholarshipBudget $budget, ScholarshipBudgetAllocation $allocation): void
    {
        abort_unless((int) $allocation->scholarship_budget_id === (int) $budget->id, 404);
    }
}
