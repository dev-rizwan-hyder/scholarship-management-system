# Part 10: Budget Management

## Budget System Overview

The budget module manages annual scholarship budgets and university-wise allocations. It does NOT track actual disbursements or awards (those require a separate financial module).

---

## Annual Budget Creation

**Actor:** Super Admin  
**Route:** `POST /admin/budgets`

**Input:**
- academic_year (string, e.g., "2024-2025", required, unique)
- total_amount (decimal, required, > 0)
- currency (string, default "PKR", 3 chars)
- description (text, optional)

**Process:**
1. Validate academic_year unique
2. Validate total_amount positive
3. Create ScholarshipBudget record
4. Send notification to admins: "Annual budget created"

**Output:**
- Budget record created
- Ready for allocations to universities

---

## University-Wise Allocations

**Route:** `POST /admin/allocations`

**Input:**
- scholarship_budget_id (required, must exist)
- university_id (required, must exist)
- allocated_amount (decimal, required, >= 0)
- description (text, optional)

**Validation:**
- Budget must exist
- University must exist and active
- Allocated amount > 0
- One allocation per university per budget (unique constraint)
- Sum of allocations <= budget.total_amount (over-allocation prevention)

**Process:**
1. Validate constraints
2. Create ScholarshipBudgetAllocation record
3. Record created_at timestamp
4. Send notification: "Budget allocated to University X"

**Constraints:**
```sql
UNIQUE (scholarship_budget_id, university_id)
CHECK (allocated_amount >= 0)
```

---

## Over-Allocation Prevention

**Check:**
```php
$budget = ScholarshipBudget::find($budget_id);
$allocations = ScholarshipBudgetAllocation::where('scholarship_budget_id', $budget_id)
    ->sum('allocated_amount');
$new_total = $allocations + $new_allocation;

if ($new_total > $budget->total_amount) {
    throw new Exception("Allocation exceeds budget");
}
```

**Result:** System prevents creating allocation that would exceed total budget

---

## Unallocated Balance Calculation

**Formula:**
```
unallocated_balance = total_amount - SUM(allocated_amount)

Example:
  Total Budget: 1,000,000 PKR
  Allocations: Univ A (300,000) + Univ B (400,000) = 700,000
  Unallocated: 1,000,000 - 700,000 = 300,000
```

---

## Budget Viewing

### Super Admin View
- `GET /admin/budgets` — List all budgets
- `GET /admin/budgets/{id}` — View budget details
- `GET /admin/allocations` — List all allocations

**Features:**
- View total budget, allocated, unallocated
- View all university allocations
- Create new allocations
- Edit/delete allocations

### University Admin View
- `GET /university-admin/allocations/mine` — View own allocation (read-only)

**Features:**
- View ONLY own university's allocation
- Cannot create, edit, or delete
- View is informational only

---

## Allocation Editing

**Route:** `PUT /admin/allocations/{id}`

**Input:**
- allocated_amount (required)
- description (optional)

**Process:**
1. Validate new amount doesn't cause over-allocation
2. Update allocation record
3. Log change in audit trail
4. Send notification: "Budget allocation updated"

**Delete Allocation:**
**Route:** `DELETE /admin/allocations/{id}`
**Process:**
1. Delete allocation
2. Increases unallocated balance
3. Send notification: "Budget allocation removed"

---

## Limitation: No Actual Award Tracking

**Important:** This system does NOT track actual disbursements or awards.

**What it tracks:**
- Annual budget total
- University allocations (budgeted amounts)

**What it does NOT track:**
- Actual awards given (requires scholarships_awarded table)
- Amount spent (requires tracking of actual payments)
- Remaining budget for use
- Cost per scholarship

**Implementation Note:**
- `spent_amount` column exists in schema but is NOT updated by application
- To enable spending tracking: Create scholarships_awarded table with student → amount mappings
- Then: Update allocation when student selected/awarded

**Current Status:**
- Allocation management fully implemented
- Spending/utilization tracking not implemented
- System purely informational for planning purposes

---

## Dashboard Budget Summary

**Location:** Admin dashboard

**Displays:**
- Current year's total budget
- Total allocated amount
- Unallocated balance
- Percentage allocated (visual progress bar)
- List of university allocations (top 10)

**Updates:** Real-time (calculated on page load, not cached)

---

## Budget Reports

**CSV Export:** Currently not available for budgets

**Manual Review:**
- Navigate to `/admin/budgets` to view
- Download allocation list as needed

**Future Enhancement:**
- Add `/admin/budgets/csv` for export
- Include allocation history/changes

---

**Next Section:** [11-reports-and-dashboards.md](11-reports-and-dashboards.md)
