# Part 13: Routes and Code Architecture

## Route Groups and Organization

### Web Routes Structure

```
GET  /                                 Public scholarship listing
GET  /login                            Login form
POST /login                            Process login (throttled: 10/min)
GET  /signup                           Student registration form
POST /signup                           Process registration
GET  /forgot-password                  Password reset form
POST /forgot-password                  Send reset email
GET  /reset-password/{token}           Reset password form
POST /reset-password                   Process reset
POST /logout                           Logout

/admin/* (middleware: auth:web, role:admin)
  GET  /dashboard                      Admin dashboard
  REST /scholarships                   Scholarship CRUD
  REST /categories                     Category CRUD
  REST /universities                   University CRUD
  POST /universities/{id}/activate     Activate university
  POST /universities/{id}/deactivate   Deactivate university
  REST /academic-sessions              Session CRUD
  REST /university-admins              Admin user CRUD
  POST /university-admins/{id}/reset-password  Password reset
  REST /applications                   Application management
  POST /applications/{id}/approve      Approve application
  POST /applications/{id}/reject       Reject application
  REST /documents                      Document verification
  POST /documents/{id}/verify          Verify document
  POST /documents/{id}/reject          Reject document
  POST /documents/{id}/replace         Request re-upload
  GET  /documents/{id}/download        Download document
  REST /panels                         Panel CRUD
  POST /panels/{id}/assign-teachers    Assign teachers
  POST /panels/{id}/assign-students    Assign students
  REST /teachers                       Teacher management
  POST /teachers/{id}/assign-students  Assign students
  REST /merit-lists                    Merit list operations
  POST /merit-lists/generate           Generate merit list
  POST /merit-lists/{id}/submit-review Submit for review
  POST /merit-lists/{id}/approve       Approve merit list
  POST /merit-lists/{id}/publish       Publish results
  GET  /merit-lists/{id}/entries       View entries
  POST /merit-entries/{id}/select      Select candidate
  POST /merit-entries/{id}/waiting-list Add to waiting list
  POST /merit-entries/{id}/disqualify  Disqualify candidate
  REST /budgets                        Budget CRUD
  REST /allocations                    Allocation CRUD
  REST /queries                        Query management
  POST /queries/{id}/reply             Reply to query
  POST /queries/{id}/resolve           Resolve query
  POST /queries/{id}/reopen            Reopen query
  GET  /communication-audits           View audit logs
  GET  /reports                        Reports page
  GET  /reports/applications-csv       Export applications
  GET  /reports/merit-entries-csv      Export merit entries
  GET  /reports/selections-csv         Export selections
  POST /unassigned-scholarships/{id}/assign  Assign scholarship
  GET  /student-affiliations           Manage affiliations
  PUT  /student-affiliations/{id}      Update affiliation

/university-admin/* (middleware: auth:web, role:university_admin)
  GET  /dashboard                      University admin dashboard
  REST /scholarships                   Scholarship CRUD (own university)
  REST /academic-sessions              Session CRUD (own university)
  REST /applications                   Applications (own university)
  POST /applications/{id}/approve      Approve application
  POST /applications/{id}/reject       Reject application
  REST /documents                      Documents (own university)
  POST /documents/{id}/verify          Verify document
  GET  /reports/applications-csv       Export own applications
  REST /merit-lists                    Merit lists (own university)
  GET  /merit-lists/{id}/entries       View entries
  POST /merit-lists/{id}/generate      Generate merit list
  POST /merit-entries/{id}/select      Select candidate
  GET  /allocations/mine               View own allocation (read-only)

/teacher/* (middleware: auth:web, role:teacher)
  GET  /dashboard                      Teacher dashboard
  REST /marks                          Mark entry and viewing
  POST /marks/{id}/total               Calculate total marks
  GET  /panels                         My panels
  GET  /panels/{id}/students           Panel students
  GET  /upcoming-interviews            Upcoming interviews

/student/* (middleware: auth:web, role:student)
  GET  /dashboard                      Student dashboard
  GET  /profile                        View profile
  POST /profile                        Create/update profile
  POST /apply                          Submit application
  GET  /applications                   My applications
  GET  /applications/{id}              View application
  POST /applications/{id}/withdraw     Withdraw application
  GET  /merit-results                  Published merit results
  REST /queries                        My queries (create, view, reply)
  GET  /notifications                  My notifications
  POST /notifications/{id}/mark-read   Mark read
  POST /notifications/mark-all-read    Mark all read
  GET  /notifications/unread-count     Unread count
  DELETE /notifications/{id}           Delete notification
  GET  /scholarships                   Browse scholarships (student layout)

/dependent-select/* (middleware: auth:web)
  GET  /sessions-by-university/{university}  Cascading select
```

### API Routes Structure

```
/api (middleware: auth:sanctum, 'api')
  GET   /scholarships                  List scholarships (paginated)
  POST  /scholarships                  Create scholarship
  GET   /scholarships/{id}             Show scholarship
  PUT   /scholarships/{id}             Update scholarship
  DELETE /scholarships/{id}            Delete scholarship
  POST  /scholarships/{id}/publish     Publish scholarship
  POST  /scholarships/{id}/unpublish   Unpublish scholarship

  GET   /dependent-select/sessions-by-university/{university}
```

---

## Middleware Pipeline

```
Request
  ↓
Route Middleware (web or api)
  ↓
Authenticate (verify session or Sanctum token)
  ↓
RoleMiddleware (if applicable)
  ↓
UniversityScope (if applicable, in controller)
  ↓
ThrottleRequests (if applicable)
  ↓
VerifyCsrfToken (web routes only)
  ↓
Controller Action
  ↓
Response
```

**Key Middlewares:**
- `Authenticate` — Session or Sanctum token verification
- `RoleMiddleware` — Verify user role
- `ThrottleRequests` — Rate limiting (10/min on login)
- `VerifyCsrfToken` — CSRF protection for web forms

---

## Controllers Summary

**28 Total Controllers:**

| Controller | Methods | Purpose |
|-----------|---------|---------|
| ScholarshipController | 8 | CRUD + publish/unpublish/archive |
| ApplicationController | 5 | Submit, view, withdraw, approve/reject |
| ApprovedStudentController | 4 | REST endpoints |
| PanelController | 6 | CRUD + assign teachers/students |
| DocumentController | 8 | Upload, verify, reject, download, history |
| MeritListController | 10 | Generate, approve, publish, decisions |
| StudentQueryController | 8 | Submit, view, reply, admin CRUD |
| UniversityController | 7 | CRUD + activate/deactivate |
| UniversityAdministratorController | 7 | CRUD + activate/deactivate + password reset |
| AcademicSessionController | 5 | CRUD with university filtering |
| NotificationController | 4 | List, mark read, unread count |
| ScholarshipBudgetController | 4 | CRUD |
| ScholarshipBudgetAllocationController | 5 | CRUD + mine (view own) |
| ReportController | 4 | Dashboard + CSV exports |
| CommunicationAuditController | 1 | View audit logs |
| StudentProfileController | 3 | View, create/update profile |
| TeacherPanelController | 3 | Manage teacher-panel assignments |
| TeacherStudentController | 5 | Manage teacher-student assignments |
| TeacherStudentMarkController | 4 | Enter/update marks, calculate total |
| ProfileController | 2 | Account profile |
| PasswordResetController | 4 | Password reset flow |
| UserAccountController | 2 | Activate/deactivate account |
| StudentAffiliationController | 3 | Manage affiliations |
| StudentMeritResultController | 1 | View published results |
| InterviewMarkController | 3 | Interview mark CRUD |
| DependentSelectController | 1 | Cascading select endpoint |
| UnassignedScholarshipController | 3 | Manage unassigned scholarships |
| ScholarshipCategoryController | 5 | CRUD categories |

---

## Models (25 Total)

**Core Models:**
- User, University, AcademicSession, StudentProfile
- Scholarship, ScholarshipCategory
- Application, Document, DocumentHistory, ApprovedStudent
- Panel, TeacherPanel, TeacherStudent, TeacherStudentMark, InterviewMark
- ScholarshipMeritList, ScholarshipMeritEntry, ScholarshipSelectionDecision, ScholarshipSelectionAudit
- Notification, CommunicationAudit
- StudentQuery, StudentQueryReply
- ScholarshipBudget, ScholarshipBudgetAllocation

---

## Services (5 Total)

**Location:** `app/Services/`

1. **ScholarshipEligibilityService**
   - evaluate(student, scholarship) → eligibility array
   - availability(scholarship) → availability check
   - canApply(student, scholarship) → combined check

2. **ScholarshipMeritService**
   - scoreCalculation(entries, weights) → final scores
   - rankCandidates(entries) → ranked list with tie-breaking
   - assessment Status evaluation

3. **NotificationService**
   - sendOnce(user, dedupeKey, title, body, type, url, metadata) → portal + email
   - Deduplication with dedupe_key
   - Email queuing to jobs table

4. **ScholarshipBudgetService**
   - summaryForCurrent() → budget overview
   - allocated/unallocated calculation

5. **CommunicationAuditService**
   - logAction(action, actor, recipient, subject, metadata) → audit entry
   - Used by all major operations

---

## Middleware

**Location:** `app/Http/Middleware/`

**RoleMiddleware:**
```php
// Checks:
1. User authenticated?
2. User role matches allowed roles?
3. User is_active = true?
4. If not: abort(403) or logout
```

---

## Service Providers

**Location:** `app/Providers/`

**AppServiceProvider:**
- Registers services in container
- Configures boot-time behavior

---

## Code Organization Pattern

**Layered Architecture:**

```
routes/
  ├─ web.php           Route definitions
  └─ api.php           API route definitions

app/
  ├─ Models/           Data models (25 files)
  ├─ Http/
  │   ├─ Controllers/  Request handlers (28 files)
  │   └─ Middleware/   Request interceptors (1 file)
  ├─ Services/         Business logic (5 files)
  └─ Providers/        Container setup (1 file)

resources/
  └─ views/            Blade templates (40+ files)

database/
  ├─ migrations/       Schema changes (46 files)
  └─ seeders/         Initial data (optional)

config/                 Application configuration
storage/               User files, logs
tests/                 PHPUnit tests
```

---

## Database Access Pattern

**Direct Query Pattern:**
```php
// In controllers/services
$applications = Application::where('student_id', $studentId)
    ->with(['scholarship', 'documents'])
    ->where('status', 'Approved')
    ->paginate(15);
```

**Service Pattern (Complex Logic):**
```php
// Business logic separated
$eligibility = $this->eligibilityService->evaluate($student, $scholarship);
if (!$eligibility['eligible']) {
    return redirect()->back()->withErrors($eligibility['reasons']);
}
```

**Relationship Loading (N+1 Prevention):**
```php
// Always eager load relationships
$applications = Application::with(['student', 'scholarship', 'documents'])->get();
// Not: foreach($apps as $app) { $app->student->name; } // N+1 query
```

---

## Blade Views Organization

```
resources/views/
  ├─ layouts/
  │   ├─ app.blade.php        Main layout (navbar, sidebar)
  │   └─ email.blade.php      Email layout
  ├─ auth/
  │   ├─ login.blade.php
  │   ├─ signup.blade.php
  │   └─ password-*.blade.php
  ├─ admin/
  │   ├─ dashboard.blade.php
  │   ├─ scholarships/
  │   ├─ applications/
  │   ├─ documents/
  │   ├─ panels/
  │   ├─ teachers/
  │   ├─ merit-lists/
  │   ├─ budgets/
  │   ├─ queries/
  │   └─ reports/
  ├─ university-admin/
  │   └─ (similar to admin, scoped)
  ├─ teacher/
  │   ├─ dashboard.blade.php
  │   ├─ marks.blade.php
  │   └─ panels.blade.php
  ├─ student/
  │   ├─ dashboard.blade.php
  │   ├─ apply-form.blade.php
  │   ├─ applications/
  │   ├─ queries/
  │   ├─ merit-results.blade.php
  │   └─ profile.blade.php
  ├─ partials/
  │   ├─ navigation.blade.php
  │   ├─ sidebar.blade.php
  │   ├─ forms/
  │   ├─ tables.blade.php
  │   └─ alerts.blade.php
  └─ emails/
      ├─ application-approved.blade.php
      ├─ document-verified.blade.php
      ├─ merit-published.blade.php
      └─ (other notification emails)
```

---

## Configuration Files

**Key Configs:**

| File | Purpose |
|------|---------|
| config/database.php | Database connections |
| config/auth.php | Authentication guards + passwords |
| config/session.php | Session driver, lifetime, storage |
| config/mail.php | SMTP and mail settings |
| config/queue.php | Queue driver, connections |
| config/cache.php | Cache driver, TTL |
| config/app.php | Application name, timezone, locale |
| .env | Environment variables (secrets) |

---

**Next Section:** [14-testing-and-verification.md](14-testing-and-verification.md)
