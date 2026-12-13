<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\ScholarshipBudget;
use App\Services\ScholarshipBudgetService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ScholarshipBudgetController extends Controller
{
    public function __construct(private ScholarshipBudgetService $budgets)
    {
        // Budget management is Super Admin (central admin) only. The
        // routes also sit behind the role:admin middleware; this guard
        // keeps the controller safe if it is ever reused elsewhere.
        abort_unless(request()->user()?->isAdmin(), 403);
    }

    public function index()
    {
        $budgets = ScholarshipBudget::query()
            ->orderByDesc('academic_year')
            ->orderByDesc('id')
            ->get()
            ->map(function (ScholarshipBudget $budget) {
                $budget->figures = $this->budgets->summaryFor($budget);

                return $budget;
            });

        return view('budgets.index', [
            'budgets' => $budgets,
            'summary' => $this->budgets->summaryForCurrent(),
        ]);
    }

    public function create()
    {
        return view('budgets.create', [
            'budget' => new ScholarshipBudget(['currency' => 'PKR']),
            'academicYears' => $this->knownAcademicYears(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateBudget($request);

        $budget = ScholarshipBudget::create($validated);

        return redirect()->route('admin.budgets.index')
            ->with('success', 'Scholarship budget for ' . $budget->academic_year . ' created successfully.');
    }

    public function edit(ScholarshipBudget $budget)
    {
        return view('budgets.edit', [
            'budget' => $budget,
            'academicYears' => $this->knownAcademicYears(),
        ]);
    }

    public function update(Request $request, ScholarshipBudget $budget)
    {
        $validated = $this->validateBudget($request, $budget);

        // Safeguard: the annual total may never drop below what is
        // already allocated to universities. Existing allocations are
        // preserved untouched — never silently reduced/redistributed.
        $allocatedTotal = $this->budgets->allocatedTotalFor($budget->id);
        if (bccomp(bcadd((string) $validated['total_amount'], '0', 2), $allocatedTotal, 2) < 0) {
            throw ValidationException::withMessages([
                'total_amount' => 'Total budget cannot be lower than PKR '
                    . number_format((float) $allocatedTotal, 0)
                    . ' already allocated to universities for ' . $budget->academic_year . '.',
            ]);
        }

        $budget->update($validated);

        return redirect()->route('admin.budgets.index')
            ->with('success', 'Scholarship budget for ' . $budget->academic_year . ' updated successfully.');
    }

    private function validateBudget(Request $request, ?ScholarshipBudget $budget = null): array
    {
        $validated = $request->validate([
            'academic_year' => [
                'required', 'string', 'regex:/^\d{4}-\d{2}$/',
                Rule::unique('scholarship_budgets', 'academic_year')->ignore($budget?->id),
            ],
            'total_amount' => 'required|numeric|min:0|max:9999999999999.99',
            'description' => 'nullable|string|max:1000',
        ]);

        $validated['currency'] = 'PKR';
        $validated['total_amount'] = round((float) $validated['total_amount'], 2);

        return $validated;
    }

    private function knownAcademicYears(): array
    {
        return AcademicSession::query()
            ->whereNotNull('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year')
            ->all();
    }
}
