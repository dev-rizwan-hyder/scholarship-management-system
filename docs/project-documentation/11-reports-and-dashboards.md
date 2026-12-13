# Part 11: Reports and Dashboards

## Admin Dashboard

**Route:** `GET /admin/dashboard`  
**Actor:** Super Admin

**Displays:**
- Total applications this year
- Total selected candidates
- Total scholarships
- Budgets overview (allocated vs. total)
- Recent activity feed (last 10 actions)
- System status (queue health, cache status)

**Data Sources:**
- Application model (count, status filters)
- ScholarshipSelectionDecision model (where decision='selected')
- Scholarship model (count, status filters)
- ScholarshipBudgetAllocation model (sum allocations)
- CommunicationAudit model (recent entries)

---

## University Admin Dashboard

**Route:** `GET /university-admin/dashboard`  
**Actor:** University Admin (own university only)

**Displays:**
- Own university statistics only
- Applications for own university
- Scholarships managed
- Budget allocation (view-only)
- Recent activity (own university)

**Data Sources:**
- Filtered by: `where university_id = auth()->user()->university_id`

---

## Teacher Dashboard

**Route:** `GET /teacher/dashboard`  
**Actor:** Teacher

**Displays:**
- Assigned students count
- Incomplete assessments (students without marks)
- Upcoming panels (next 7 days)
- Assigned students list (quick view)
- Quick links to assessment entry

**Data Sources:**
- TeacherStudent model (count)
- TeacherStudentMark model (incomplete entries)
- Panel model (future dates)

---

## Student Dashboard

**Route:** `GET /student/dashboard`  
**Actor:** Student

**Displays:**
- Applications list (status badges)
- Merit results (if published)
- Upcoming interviews (if scheduled)
- Unread notifications count
- Open queries (support tickets)
- Eligibility status for open scholarships

**Data Sources:**
- Application model (own applications)
- ScholarshipMeritEntry model (own entries)
- Panel model (via TeacherStudent assignments)
- Notification model (unread count)
- StudentQuery model (own queries)

---

## CSV Export Functionality

### Application Report Export

**Route:** `GET /admin/reports/applications-csv`  
**Actor:** Super Admin or University Admin

**Columns:**
- Scholarship Code
- Scholarship Name
- Student Email
- Student Name
- Application Status
- Submission Date
- Approval Date
- Eligibility Met (Yes/No)
- Documents Verified (Count)

**Filters (optional):**
- Scholarship ID
- Status
- Date range

**Security:**
- Formula injection prevention: Prefix numeric columns with single quote (='123)
- University Admin: Only own university data
- File format: CSV (text/csv)

### Merit Entries Report

**Route:** `GET /admin/reports/merit-entries-csv`

**Columns:**
- Merit List ID
- Scholarship Name
- Student Email
- Student Name
- Academic Percentage
- Interview Percentage
- Final Merit Score
- Merit Rank
- Assessment Status
- Tie Group

**Export:**
- Download as CSV
- Preserves all decimal precision
- Includes unranked/incomplete candidates

### Selection Report

**Route:** `GET /admin/reports/selections-csv`

**Columns:**
- Scholarship Name
- Student Email
- Student Name
- Decision (selected/waiting_list/not_selected/disqualified)
- Committee Approval Status (pending/final)
- Decision Reason
- Decided By (admin name)
- Decided At (timestamp)

---

## CSV Injection Prevention

**Problem:** Excel formula injection if numeric data like `=SUM(...)` sent

**Solution:** Prefix numeric columns with `'` (single quote)

```php
// In report generation
$row[] = "'" . $application->id; // Becomes '123 in CSV
$row[] = $application->scholarship_name; // Text, safe
$row[] = "'" . $finalScore; // Becomes '87.5 in CSV
```

**Result:** Excel displays value as text, prevents formula execution

---

## Report Access Control

| Report | Super Admin | University Admin | Teacher | Student |
|--------|:-----------:|:---------------:|:-------:|:-------:|
| Applications | ✓ All | ✓ Own only | ✗ | ✗ |
| Merit Entries | ✓ All | ✓ Own only | ✗ | ✗ |
| Selections | ✓ All | ✓ Own only | ✗ | ✗ |

**Implementation:**
```php
// In ReportController
public function applicationsCsv() {
    $user = auth()->user();
    
    $query = Application::with(['student', 'scholarship']);
    
    if ($user->isUniversityAdmin()) {
        $query->whereHas('scholarship', 
            fn($q) => $q->where('university_id', $user->university_id)
        );
    }
    
    return $this->downloadCsv($query->get(), 'applications.csv');
}
```

---

## Dashboard Statistics Calculations

**All statistics calculated in real-time (no caching):**

```php
// Application counts by status
$stats = [
    'total' => Application::count(),
    'pending' => Application::where('status', 'Pending')->count(),
    'approved' => Application::where('status', 'Approved')->count(),
    'rejected' => Application::where('status', 'Rejected')->count(),
];

// Merit statistics
$stats['selected'] = ScholarshipSelectionDecision::where('decision', 'selected')
    ->where('committee_approval_status', 'final')
    ->where('is_current', true)
    ->count();

$stats['waiting_list'] = ScholarshipSelectionDecision::where('decision', 'waiting_list')
    ->where('is_current', true)
    ->count();
```

**Performance:**
- Counts cached in-query (GROUP BY + HAVING)
- Indexed on status, decision fields
- Fast on systems with <100K records
- May need optimization on very large systems

---

## Future Report Enhancements

1. **Performance Report:** Time from application to selection decision
2. **University Comparison:** Cross-university statistics
3. **Demographic Report:** Scholarship diversity metrics
4. **Financial Report:** Budget utilization (once awards table created)
5. **Scheduled Reports:** Auto-email reports to admins on dates
6. **Custom Filters:** Dynamic report building UI

---

**Next Section:** [12-security-and-validation.md](12-security-and-validation.md)
