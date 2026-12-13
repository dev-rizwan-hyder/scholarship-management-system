# Part 2: User Roles and Permissions

## Overview

The Scholarship Management System implements four distinct user roles, each with specific permissions and restricted access to system features. All authorization is enforced through:

1. **RoleMiddleware** — Verifies user role at route level
2. **University Scoping** — Controllers validate university_id for university_admin and teachers
3. **Record Ownership** — Controllers verify user owns records they're accessing
4. **Account Status** — Immediate logout if `is_active = false`

---

## Role 1: Super Administrator (admin)

### Role Characteristics
- **Role Value:** `admin`
- **University Scoping:** None (global access)
- **Account Status:** Always active (required for system operation)
- **User Count:** 1-5 (typically)

### Permissions Matrix

| Feature | Permission | Scope |
|---------|-----------|-------|
| **Scholarship Management** | | |
| Create scholarship | ✓ | All universities |
| Edit scholarship | ✓ | All scholarships |
| Delete scholarship | ✓ | All scholarships |
| Publish scholarship | ✓ | All scholarships |
| Unpublish scholarship | ✓ | All scholarships |
| Archive scholarship | ✓ | All scholarships |
| View scholarship list | ✓ | All scholarships |
| **Category Management** | | |
| Create category | ✓ | All |
| Edit category | ✓ | All |
| Delete category | ✓ | All |
| View categories | ✓ | All |
| **University Management** | | |
| Create university | ✓ | All |
| Edit university details | ✓ | All |
| Delete university | ✓ | All |
| Activate/Deactivate university | ✓ | All |
| View university list | ✓ | All |
| **Academic Sessions** | | |
| Create session | ✓ | All universities |
| Edit session | ✓ | All sessions |
| Delete session | ✓ | All sessions |
| Manage session dates | ✓ | All |
| **User Management** | | |
| Create university admin | ✓ | All |
| Edit university admin | ✓ | All |
| Delete university admin | ✓ | All |
| Activate/Deactivate admin | ✓ | All |
| Reset admin password | ✓ | All |
| View user list | ✓ | All |
| **Student Management** | | |
| View students | ✓ | All |
| Deactivate student account | ✓ | All |
| Reactivate student account | ✓ | All |
| View student profiles | ✓ | All |
| View student affiliations | ✓ | All |
| **Application Management** | | |
| View all applications | ✓ | All |
| Approve application | ✓ | All |
| Reject application | ✓ | All |
| Edit application notes | ✓ | All |
| Withdraw application | ✓ | All |
| **Document Management** | | |
| View all documents | ✓ | All |
| Verify document | ✓ | All |
| Reject document | ✓ | All |
| Request re-upload | ✓ | All |
| View document history | ✓ | All |
| Download document | ✓ | All |
| **Interview & Panels** | | |
| Create panel | ✓ | All |
| Edit panel | ✓ | All |
| Delete panel | ✓ | All |
| Assign teachers to panel | ✓ | All |
| Assign students to panel | ✓ | All |
| View all panels | ✓ | All |
| Assign teachers to students | ✓ | All |
| View interview marks | ✓ | All |
| **Merit System** | | |
| View merit lists | ✓ | All |
| Generate merit list | ✓ | All |
| Edit merit settings | ✓ | All |
| Submit merit for review | ✓ | All |
| Approve merit list | ✓ | All |
| Publish merit results | ✓ | All |
| Make selection decisions | ✓ | All |
| Disqualify candidates | ✓ | All |
| Promote from waiting list | ✓ | All |
| View merit audit trail | ✓ | All |
| **Budget Management** | | |
| Create annual budget | ✓ | All |
| Edit budget | ✓ | All |
| View budget summary | ✓ | All |
| Create allocations | ✓ | All |
| Edit allocations | ✓ | All |
| Delete allocations | ✓ | All |
| View all allocations | ✓ | All |
| Prevent over-allocation | ✓ (enforced) | All |
| **Student Queries** | | |
| View all queries | ✓ | All |
| Reply to queries | ✓ | All |
| Resolve queries | ✓ | All |
| Reopen queries | ✓ | All |
| View query history | ✓ | All |
| **Reporting & Exports** | | |
| View admin dashboard | ✓ | All |
| Generate application report (CSV) | ✓ | All |
| Generate merit entries report (CSV) | ✓ | All |
| Generate selection report (CSV) | ✓ | All |
| Download reports | ✓ | All |
| **Audit & Communication** | | |
| View communication audits | ✓ | All |
| View all actions | ✓ | All |
| Filter by user/timestamp | ✓ | All |
| **System Configuration** | | |
| Assign unassigned scholarships | ✓ | All |
| View system logs | ✓ | All |

### Routes Protected by Admin Role
```
/admin/* — All admin routes
/admin/dashboard
/admin/scholarships/* — CRUD
/admin/categories/* — CRUD
/admin/universities/* — CRUD
/admin/academic-sessions/* — CRUD
/admin/university-admins/* — CRUD
/admin/applications/* — View, approve, reject
/admin/documents/* — Verify, reject, download
/admin/panels/* — CRUD
/admin/teachers/* — View, assign
/admin/merit-lists/* — Generate, approve, publish
/admin/merit-entries/* — View, decide
/admin/budgets/* — CRUD
/admin/allocations/* — CRUD
/admin/queries/* — View, reply
/admin/communication-audits
/admin/reports/* — Export
```

### Super Admin Exclusive Actions
These actions **CANNOT** be performed by University Admins:
- Create/delete/activate universities
- Create/delete university administrators
- Create/edit academic sessions (global sessions)
- Create annual budgets
- Publish merit results
- Approve final selection decisions
- Access unassigned scholarship management
- View all users system-wide

---

## Role 2: University Administrator (university_admin)

### Role Characteristics
- **Role Value:** `university_admin`
- **University Scoping:** Assigned to single university via `users.university_id`
- **Isolation:** Cannot access other universities' data
- **Account Status:** Subject to deactivation by super admin
- **User Count:** 1-5 per university

### Permissions Matrix

| Feature | Permission | Scope |
|---------|-----------|-------|
| **Dashboard** | | |
| View dashboard | ✓ | Own university |
| View statistics | ✓ | Own university only |
| **Scholarship Management** | | |
| View scholarships | ✓ | Own university only |
| Create scholarship | ✓ | Own university only |
| Edit scholarship | ✓ | Own university scholarships |
| Delete scholarship | ✓ | Own university scholarships |
| Publish scholarship | ✓ | Own university scholarships |
| Unpublish scholarship | ✓ | Own university scholarships |
| Archive scholarship | ✓ | Own university scholarships |
| **Academic Sessions** | | |
| View sessions | ✓ | Own university |
| Create session | ✓ | Own university only |
| Edit session | ✓ | Own university sessions |
| Delete session | ✓ | Own university sessions |
| **Student Management** | | |
| View students | ✓ | Own university only |
| View affiliations | ✓ | Own university only |
| **Application Management** | | |
| View applications | ✓ | Own university apps |
| Approve application | ✓ | Own university apps |
| Reject application | ✓ | Own university apps |
| Withdraw application | ✓ | Own university apps |
| **Document Management** | | |
| View documents | ✓ | Own university apps |
| Verify document | ✓ | Own university docs |
| Reject document | ✓ | Own university docs |
| Request re-upload | ✓ | Own university docs |
| View history | ✓ | Own university docs |
| Download documents | ✓ | Own university docs |
| **Interview & Panels** | | |
| View panels | ✓ | Own university panels |
| Create panel | ✗ | (Super admin only) |
| Edit panel | ✗ | (Super admin only) |
| Assign teachers | ✗ | (Super admin only) |
| Assign students | ✗ | (Super admin only) |
| View marks | ✓ | Own university marks |
| **Merit System** | | |
| View merit lists | ✓ | Own university only |
| Generate merit list | ✓ | Own university scholarships |
| Submit for review | ✓ | Own university merit |
| Approve merit list | ✗ | (Super admin only) |
| Publish results | ✗ | (Super admin only) |
| Make decisions | ✓ | Own university merit |
| Disqualify | ✓ | Own university only |
| Promote | ✓ | Own university only |
| View audit | ✓ | Own university only |
| **Budget Management** | | |
| View budget | ✓ | View-only, own allocation |
| View allocations | ✓ | View-only, own allocation |
| Create allocation | ✗ | (Super admin only) |
| Edit allocation | ✗ | (Super admin only) |
| **Student Queries** | | |
| View queries | ✗ | (Cannot access) |
| Reply to queries | ✗ | (Cannot access) |
| **Reporting & Exports** | | |
| View dashboard | ✓ | Own university only |
| Generate reports (CSV) | ✓ | Own university data |
| Download reports | ✓ | Own university only |
| **Audit & Communication** | | |
| View communication audits | ✗ | (Cannot access) |

### University Scoping Enforcement
Every controller method checks:
```php
if (!auth()->user()->isUniversityAdmin()) {
    return; // Super admin can access all
}

$universityId = auth()->user()->university_id;
// All queries filtered to: where('university_id', $universityId)
```

### Routes Protected by University Admin Role
```
/university-admin/* — All university-admin routes
/university-admin/dashboard
/university-admin/scholarships/* — Filtered to own university
/university-admin/academic-sessions/* — Own university
/university-admin/applications/* — Own university
/university-admin/documents/* — Own university
/university-admin/merit-lists/* — Own university
/university-admin/merit-entries/* — Own university
/university-admin/reports/* — Own university data
```

### Actions University Admins Cannot Perform
- Create/edit/delete any teachers
- Assign panels or students to panels
- Create annual budgets or allocations
- Access student queries (super admin only)
- Publish merit results (super admin only)
- Approve final merit lists (super admin only)
- View other universities' data
- Manage any users outside their university
- Create new academic sessions (in some phases)

---

## Role 3: Teacher / Interview Panelist (teacher)

### Role Characteristics
- **Role Value:** `teacher`
- **University Scoping:** Assigned to university via `users.university_id` (optional)
- **Student Access:** Only students explicitly assigned by admin
- **Panel Access:** Only panels teacher is assigned to
- **Account Status:** Subject to deactivation
- **User Count:** Variable (many per university)

### Permissions Matrix

| Feature | Permission | Scope |
|---------|-----------|-------|
| **Dashboard** | | |
| View dashboard | ✓ | Assigned students only |
| View assigned students | ✓ | Only assigned students |
| View incomplete assessments | ✓ | Assigned students only |
| View upcoming panels | ✓ | Assigned panels only |
| **Student & Panel Access** | | |
| View assigned students | ✓ | Only teacher-assigned students |
| View panel details | ✓ | Only assigned panels |
| View panel students | ✓ | Only own assigned panels |
| View student marks | ✓ | Only own marks |
| **Assessment/Marks** | | |
| Enter marks (Q1, Q2, Q3) | ✓ | Assigned students only |
| Edit own marks | ✓ | Own marks only, before submission |
| View mark history | ✓ | Own marks only |
| Submit marks | ✓ | Assigned students only |
| Total marks calculation | ✓ | Automatic |
| **View Only** | | |
| View scholarship details | ✓ | For context |
| View student profile | ✓ | Assigned students only |
| View application status | ✓ | Assigned students only |
| **Restricted** | | |
| Manage scholarships | ✗ | (Admin only) |
| Manage applications | ✗ | (Admin only) |
| Verify documents | ✗ | (Admin only) |
| Generate merit lists | ✗ | (Admin only) |
| Make selections | ✗ | (Admin only) |
| Manage budget | ✗ | (Admin only) |
| Manage users | ✗ | (Admin only) |

### Teacher Access Control
Every teacher route validates:
```php
// Can only view/edit marks for assigned students
$assignedStudentIds = $this->teacherAssignedStudentIds($teacher->id);
abort_if(!in_array($studentId, $assignedStudentIds), 403);

// Can only view assigned panels
$assignedPanels = TeacherPanel::where('teacher_id', $teacher->id)->pluck('panel_id');
abort_if(!$assignedPanels->contains($panelId), 403);
```

### Routes Protected by Teacher Role
```
/teacher/* — All teacher routes
/teacher/dashboard
/teacher/panels — My panels (read-only)
/teacher/panels/{panel}/students — Panel students
/teacher/marks — My marks (index, create, store)
/teacher/marks/{mark}/total — Calculate total
/teacher/upcoming-interviews — Assigned panels
```

### Teacher Access Examples

**Can Access:**
- Own student assignments only
- Own mark entries only
- Own assigned panel only
- View student profile linked to assignment

**Cannot Access:**
- Other teachers' students
- Other teachers' marks
- Other panels
- Scholarship management
- Application management
- Merit list generation
- Budget management
- System administration

---

## Role 4: Student (student)

### Role Characteristics
- **Role Value:** `student`
- **University Scoping:** Assigned via StudentProfile.university_id
- **Data Access:** Only own data
- **Account Status:** Subject to deactivation
- **User Count:** Unlimited

### Permissions Matrix

| Feature | Permission | Scope |
|---------|-----------|-------|
| **Profile Management** | | |
| View profile | ✓ | Own profile only |
| Edit profile | ✓ | Own profile only |
| Update academic info (CGPA, semester, etc.) | ✓ | Own profile |
| Update family income | ✓ | Own profile |
| **Scholarship Browsing** | | |
| Browse open scholarships | ✓ | Published + within window |
| Search scholarships | ✓ | By name, code, description |
| Filter scholarships | ✓ | By category, funding type, amount |
| Sort scholarships | ✓ | By closing date, amount, name |
| View scholarship details | ✓ | Published scholarships |
| Check eligibility | ✓ | Real-time against profile |
| View eligibility reasons | ✓ | For missing fields |
| **Applications** | | |
| Submit application | ✓ | Eligible scholarships only |
| View own applications | ✓ | Own applications only |
| View application status | ✓ | Own applications only |
| Withdraw application | ✓ | Own applications only |
| Reapply after rejection | ✓ | Subject to restrictions |
| Edit application | ✗ | (Cannot edit after submit) |
| View all applications | ✗ | (Cannot see others' apps) |
| **Documents** | | |
| Upload documents | ✓ | With own application |
| View document status | ✓ | Own documents only |
| View rejection reason | ✓ | If rejected |
| Re-upload rejected documents | ✓ | Within own application |
| View document history | ✓ | Own documents only |
| Download document | ✓ | Own documents only |
| **Interview & Results** | | |
| View assigned panel date/time | ✓ | If assigned to panel |
| View interview schedule | ✓ | Assigned panels only |
| View interview results | ✓ | After publication |
| View merit rank | ✓ | Published lists only |
| View final selection | ✓ | After publication |
| View waiting list status | ✓ | If applicable |
| **Queries & Support** | | |
| Submit query | ✓ | Own questions |
| View own queries | ✓ | Own queries only |
| Reply to query | ✓ | Own query threads |
| View reply history | ✓ | Own query threads |
| View query status | ✓ | Own queries |
| **Notifications** | | |
| View portal notifications | ✓ | Notifications for self |
| Mark notification read | ✓ | Own notifications |
| View unread count | ✓ | Own unread |
| Receive emails | ✓ | For events (if enabled) |
| **Restricted** | | |
| Manage scholarships | ✗ | (Admin only) |
| Manage applications (others) | ✗ | (Cannot access) |
| Verify documents | ✗ | (Admin only) |
| View merit lists | ✗ | (Until published) |
| Manage budget | ✗ | (Admin only) |
| Manage users | ✗ | (Admin only) |
| View other students' data | ✗ | (Isolated) |

### Student Access Control
Every student route validates:
```php
// Can only view/edit own profile
$studentId = auth()->user()->id;
abort_if($profile->user_id !== $studentId, 403);

// Can only view own applications
abort_if($application->student_id !== $studentId, 403);

// Can only view own documents
abort_if($document->application->student_id !== $studentId, 403);

// Can only view own queries
abort_if($query->student_id !== $studentId, 403);
```

### Routes Protected by Student Role
```
/student/* — All student routes
/student/dashboard
/student/profile — View/edit profile
/student/apply — Apply form
/student/applications — My applications
/student/applications/{app}/withdraw
/student/applications/{app}/show
/student/documents — Upload/view
/student/merit-results — View published
/student/queries — My queries
/student/queries/{id}/reply
/student/notifications — Portal notifications
```

### Student Application Restrictions

**One Application Per Scholarship**
- Database unique constraint: `unique(['student_id', 'scholarship_id'])`
- Application attempt returns error if already applied

**Eligibility Requirement (if strict mode)**
- ScholarshipEligibilityService validates:
  - Profile complete (CGPA, semester, age, income filled)
  - Min CGPA met
  - Max income not exceeded
  - Min semester met
  - Max age not exceeded
  - University match (if set)

**Duplicate Prevention**
- Cannot apply twice to same scholarship
- Rejected application may allow reapplication (configurable per scholarship)

---

## Role-Permission Comparison Matrix

| Action | Super Admin | University Admin | Teacher | Student |
|--------|:-----------:|:---------------:|:-------:|:-------:|
| Create scholarship | ✓ | ✓* | ✗ | ✗ |
| Manage all scholarships | ✓ | ✗ | ✗ | ✗ |
| Manage own university scholarships | ✓ | ✓ | ✗ | ✗ |
| View applications | ✓ | ✓* | ✗ | ✓† |
| Approve applications | ✓ | ✓* | ✗ | ✗ |
| Verify documents | ✓ | ✓* | ✗ | ✗ |
| Assign teachers | ✓ | ✗ | ✗ | ✗ |
| Enter assessment marks | ✗ | ✗ | ✓ | ✗ |
| Generate merit lists | ✓ | ✓* | ✗ | ✗ |
| Publish merit results | ✓ | ✗ | ✗ | ✗ |
| Make final selections | ✓ | ✓* | ✗ | ✗ |
| Submit applications | ✗ | ✗ | ✗ | ✓ |
| View own applications | ✗ | ✗ | ✗ | ✓ |
| Manage budgets | ✓ | ✗ | ✗ | ✗ |
| View budget allocations | ✓ | ✓† | ✗ | ✗ |
| Manage student queries | ✓ | ✗ | ✗ | ✗ |
| Submit support queries | ✗ | ✗ | ✗ | ✓ |
| View system-wide reports | ✓ | ✗ | ✗ | ✗ |
| View own university reports | ✓ | ✓ | ✗ | ✗ |
| Access communication audit | ✓ | ✗ | ✗ | ✗ |
| Deactivate users | ✓ | ✗ | ✗ | ✗ |

**Legend:**  
✓ = Full permission  
✗ = No permission  
✓* = Scoped to own university  
✓† = View-only, own allocation  

---

## Authorization Implementation

### RoleMiddleware
Located at `app/Http/Middleware/RoleMiddleware.php`:

```php
// Applies to route and checks:
1. User authenticated?
2. User in allowed role(s)?
3. User account active (is_active = true)?
4. If not: abort(403) or logout + redirect
```

### University Scoping
Implemented in controller methods:

```php
// UniversityScope concern in app/Http/Controllers/Concerns/
public function scopedUniversityId(): ?int {
    if (!auth()->user()->isUniversityAdmin()) {
        return null; // Super admin can see all
    }
    return auth()->user()->university_id; // Filter to this university
}
```

### CSRF Protection
- Enabled for all web forms (POST, PUT, PATCH, DELETE)
- Token automatically included in Blade forms
- API routes use Sanctum token-based auth (exempt from CSRF)

### Account Deactivation
- Triggered by admin: `auth()->user()->update(['is_active' => false])`
- Immediate effects:
  - Web session invalidated (logout on next request)
  - API tokens revoked (bearer token no longer valid)
  - User redirect to login with message

---

## Access Control Enforcement Summary

| Layer | Mechanism | Location |
|-------|-----------|----------|
| Route | RoleMiddleware | routes/web.php, routes/api.php |
| Request | Authorization checks | Controllers (via UniversityScope) |
| Query | University filter | Model methods and Controller scopes |
| Record | Ownership verification | Controller business logic |
| Account | Active status check | Middleware, login flow |

---

**Next Section:** [03-functional-modules.md](03-functional-modules.md)
