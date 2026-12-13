<?php

namespace App\Services;

use App\Models\ScholarshipBudget;
use App\Models\ScholarshipBudgetAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScholarshipBudgetService
{
    /**
     * Utilized budget for a budget record.
     *
     * LIMITATION (by design — no financial records are invented):
     * utilized budget must come from recorded approved scholarship
     * allocations. Auditing the existing selection data shows that no
     * per-student monetary allocation is recorded anywhere:
     * approved_students stores only application/student/scholarship/
     * approved_at, selection decisions store only the decision outcome,
     * and scholarships carry parameters (tuition_coverage %,
     * monthly_stipend, duration) rather than committed per-student
     * amounts. Deriving a figure from those parameters would invent a
     * disbursement assumption, so utilized budget is PKR 0 until real
     * allocation amounts are recorded. This method is the single place
     * to wire that in later.
     */
    public function utilizedFor(ScholarshipBudget $budget): float
    {
        // No allocation-amount records exist yet (see docblock), so
        // nothing can be counted as utilized. Pending, rejected and
        // selected records carry no amounts and are never converted
        // into money here.
        return 0.0;
    }

    /**
     * Pure budget arithmetic, safe for a zero total.
     *
     * @return array{total: float, utilized: float, remaining: float, percentage: float}
     */
    public function calculate(float $total, float $utilized): array
    {
        $remaining = round($total - $utilized, 2);
        $percentage = $total > 0 ? round(($utilized / $total) * 100, 2) : 0.0;

        return [
            'total' => round($total, 2),
            'utilized' => round($utilized, 2),
            'remaining' => $remaining,
            'percentage' => $percentage,
        ];
    }

    /**
     * Summary for the budget of the most recent academic year, or an
     * all-zero empty summary when no budget has been created yet.
     *
     * @return array{budget: ?ScholarshipBudget, academic_year: ?string, total: float, utilized: float, remaining: float, percentage: float, has_budget: bool}
     */
    public function summaryForCurrent(): array
    {
        $budget = ScholarshipBudget::currentBudget();

        if (!$budget) {
            return [
                'budget' => null,
                'academic_year' => null,
                'total' => 0.0,
                'utilized' => 0.0,
                'remaining' => 0.0,
                'percentage' => 0.0,
                'allocated' => 0.0,
                'unallocated' => 0.0,
                'has_budget' => false,
            ];
        }

        $figures = $this->calculate(
            (float) $budget->total_amount,
            $this->utilizedFor($budget)
        );

        $allocated = $this->allocatedTotalFor($budget->id);

        return array_merge($figures, [
            'budget' => $budget,
            'academic_year' => $budget->academic_year,
            'has_budget' => true,
            'allocated' => (float) $allocated,
            'unallocated' => (float) bcsub((string) $budget->total_amount, $allocated, 2),
        ]);
    }

    /** Summary figures for one budget record (history listing). */
    public function summaryFor(ScholarshipBudget $budget): array
    {
        $figures = $this->calculate(
            (float) $budget->total_amount,
            $this->utilizedFor($budget)
        );

        $allocated = $this->allocatedTotalFor($budget->id);

        return array_merge($figures, [
            'allocated' => (float) $allocated,
            'unallocated' => (float) bcsub((string) $budget->total_amount, $allocated, 2),
        ]);
    }

    /**
     * Total allocated to universities for an annual budget.
     * Decimal-safe (bcmath) sum, returned as a 2-decimal string.
     */
    public function allocatedTotalFor(int $budgetId): string
    {
        $total = '0.00';
        foreach (ScholarshipBudgetAllocation::where('scholarship_budget_id', $budgetId)->pluck('allocated_amount') as $amount) {
            $total = bcadd($total, (string) $amount, 2);
        }

        return $total;
    }

    /** Annual total minus total university allocations (bcmath string). */
    public function unallocatedFor(ScholarshipBudget $budget): string
    {
        return bcsub((string) $budget->total_amount, $this->allocatedTotalFor($budget->id), 2);
    }

    /**
     * Allocate an amount of an annual budget to a university.
     * Runs in a transaction with the annual budget row locked, so
     * concurrent requests cannot over-allocate the same balance.
     */
    public function allocate(ScholarshipBudget $budget, int $universityId, string $amount, ?string $description): ScholarshipBudgetAllocation
    {
        return DB::transaction(function () use ($budget, $universityId, $amount, $description) {
            $lockedBudget = ScholarshipBudget::whereKey($budget->id)->lockForUpdate()->firstOrFail();
            $available = $this->unallocatedFor($lockedBudget);

            if (bccomp($amount, $available, 2) > 0) {
                throw ValidationException::withMessages([
                    'allocated_amount' => 'Allocation exceeds the unallocated balance of PKR '
                        . number_format((float) $available, 0)
                        . ' for academic year ' . $lockedBudget->academic_year . '.',
                ]);
            }

            return ScholarshipBudgetAllocation::create([
                'scholarship_budget_id' => $lockedBudget->id,
                'university_id' => $universityId,
                'allocated_amount' => bcadd($amount, '0', 2),
                'description' => $description,
            ]);
        });
    }

    /**
     * Update an existing allocation amount/description. The existing
     * amount is excluded from the allocated total when checking the
     * available balance. The university of an allocation never changes.
     */
    public function updateAllocation(ScholarshipBudgetAllocation $allocation, string $amount, ?string $description): ScholarshipBudgetAllocation
    {
        return DB::transaction(function () use ($allocation, $amount, $description) {
            $lockedBudget = ScholarshipBudget::whereKey($allocation->scholarship_budget_id)->lockForUpdate()->firstOrFail();

            $othersTotal = bcsub(
                $this->allocatedTotalFor($lockedBudget->id),
                (string) $allocation->allocated_amount,
                2
            );
            $available = bcsub((string) $lockedBudget->total_amount, $othersTotal, 2);

            if (bccomp($amount, $available, 2) > 0) {
                throw ValidationException::withMessages([
                    'allocated_amount' => 'Allocation exceeds the available balance of PKR '
                        . number_format((float) $available, 0)
                        . ' for academic year ' . $lockedBudget->academic_year . '.',
                ]);
            }

            $allocation->update([
                'allocated_amount' => bcadd($amount, '0', 2),
                'description' => $description,
            ]);

            return $allocation->fresh();
        });
    }
}
