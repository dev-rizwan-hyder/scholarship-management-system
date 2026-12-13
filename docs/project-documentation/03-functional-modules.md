# Part 3: Functional Modules

## Overview

The Scholarship Management System consists of 25 interconnected functional modules, each serving a specific business purpose. This section documents each module's features, actors, data flow, and business rules.

---

## Module 1: Authentication and User Management

### Purpose
Provide secure login/registration, role-based access, and account lifecycle management for all system users.

### Features
- **User Registration** — Self-service student signup with email validation
- **User Login** — Multi-role login with 10/minute throttle (10 attempts per 60 seconds)
- **Password Reset** — Email-based reset link with 60-minute expiration
- **Account Activation/Deactivation** — Admin control over user access
- **Role Assignment** — Assign users to specific roles at creation
- **Session Management** — 120-minute session lifetime with database storage
- **API Token Management** — Sanctum personal access tokens for API clients
- **Account Status Tracking** — Boolean `is_active` flag for quick deactivation

### User Roles Involved
- Student (self-registration)
- Super Admin (user management)
- University Admin (limited user management)

### Main Pages/Routes
```
GET   /login — Login form
POST  /login — Process login (throttled)
GET   /signup — Student registration form
POST  /signup — Process registration
GET   /forgot-password — Request reset form
POST  /forgot-password — Send reset link
GET   /reset-password/{token} — Reset form
POST  /reset-password — Process reset
POST  /logout — Logout user
GET   /admin/university-admins — List admins
POST  /admin/university-admins — Create admin
DELETE /admin/university-admins/{id} — Delete admin
```

### Controllers
- `AuthenticationController` (login, signup, logout)
- `PasswordResetController` (reset flow)
- `UserAccountController` (activate, deactivate)
- `UniversityAdministratorController` (admin CRUD)

### Models
- `User` (name, email, password, role, university_id, is_active)
- `PasswordResetToken` (email, token, created_at)

### Services
- NotificationService (password reset, welcome emails)

### Database Tables
- `users` — 7 columns
- `password_reset_tokens` — 2 columns

### Business Rules
1. Email must be unique per system
2. Password hashed with Bcrypt (12 rounds)
3. Email must be valid format
4. Student can self-register; admins must be created by super admin
5. Deactivated user immediately loses all access
6. Session expires after 120 minutes of inactivity
7. Password reset link valid for 60 minutes
8. Login attempts throttled to 10 per minute

### Notifications Generated
- Student registration welcome email
- Password reset link email
- Account deactivation notification

### Related Modules
- University Management (universities)
- Student Profile (student data)
- Notifications (email delivery)

---

## Module 2: University Management

### Purpose
Manage organizational units (universities) and their details for scholarship allocation and scoping.

### Features
- **University CRUD** — Create, read, update, delete universities
- **University Activation/Deactivation** — Control scholarship availability
- **University Details** — Name, code, contact info, accreditation, type
- **University Profiling** — Logo, description, website, location
- **Status Tracking** — Active/Inactive status affects scholarship visibility
- **Unique Code Enforcement** — Each university has unique code for reference

### User Roles Involved
- Super Admin (full control)

### Main Pages/Routes
```
GET   /admin/universities — List all universities
GET   /admin/universities/create — Create form
POST  /admin/universities — Store university
GET   /admin/universities/{id} — Show details
GET   /admin/universities/{id}/edit — Edit form
PUT   /admin/universities/{id} — Update
DELETE /admin/universities/{id} — Delete
POST  /admin/universities/{id}/activate — Activate
POST  /admin/universities/{id}/deactivate — Deactivate
```

### Controllers
- `UniversityController` (CRUD, activate, deactivate)

### Models
- `University` (name, code, type, status, contact info, timestamps)

### Database Tables
- `universities` — 14 columns (id, name, code, logo, type, description, website, email, phone, country, province, city, address, status, timestamps)

### Business Rules
1. University code must be unique
2. University name required
3. Status defaults to 'active'
4. Scholarship publication checks university status
5. Only active universities appear in student browsing
6. When university deactivated, scholarships become unavailable

### Notifications Generated
- None

### Related Modules
- Scholarship Management (scholarships tied to universities)
- Academic Sessions (sessions tied to universities)
- Student Profile (affiliation to universities)
- University Admin (administrators assigned to universities)

---

## Module 3: Academic Sessions

### Purpose
Define academic years and application periods for scholarship administration.

### Features
- **Session CRUD** — Create sessions per university
- **Academic Year Definition** — Name and year format
- **Date Range Management** — Start/end dates for session
- **Application Window Control** — Separate application open/close dates
- **Status Tracking** — upcoming/active/completed lifecycle
- **Application Status Control** — open/closed for applications
- **Session-Scholarship Binding** — Optional link between sessions and scholarships

### User Roles Involved
- Super Admin (global sessions)
- University Admin (own university sessions)

### Main Pages/Routes
```
GET   /admin/academic-sessions — List sessions
GET   /admin/academic-sessions/create — Create form
POST  /admin/academic-sessions — Store
GET   /admin/academic-sessions/{id} — Show
GET   /admin/academic-sessions/{id}/edit — Edit form
PUT   /admin/academic-sessions/{id} — Update
DELETE /admin/academic-sessions/{id} — Delete
```

### Controllers
- `AcademicSessionController` (CRUD, university filtering)

### Models
- `AcademicSession` (name, academic_year, start_date, end_date, application_status, session_status)

### Database Tables
- `academic_sessions` — 9 columns

### Business Rules
1. Session belongs to single university
2. Session name required
3. Application window checked when evaluating scholarship openness
4. Session status transitions: upcoming → active → completed
5. Application status: open (accepts new applications) or closed
6. Scholarship can reference optional academic session
7. If scholarship tied to session, scholarship application window must overlap with session window

### Notifications Generated
- None

### Related Modules
- Scholarship Management (scholarships can link to sessions)
- Merit System (merit lists tied to sessions)

---

## Module 4: Scholarship Management

### Purpose
Create, configure, and manage scholarship offerings with eligibility criteria and financial details.

### Features
- **Scholarship CRUD** — Create, read, update, delete scholarships
- **Eligibility Criteria** — Min CGPA, max family income, min semester, max age
- **Financial Configuration** — Amount, funding type, tuition coverage, monthly stipend
- **Duration Setting** — Number of years/semesters
- **Seat Allocation** — Available seats (null = unlimited)
- **Status Management** — draft/published/unpublished/archived
- **Document Requirements** — JSON array of required document types
- **Category Assignment** — Link to scholarship category
- **University Scoping** — Assign to specific university or make global
- **Academic Session Binding** — Optional link to academic session
- **Application Window** — Specific opening and closing dates
- **Merit Configuration** — Academic weight, interview weight, tie-breaking method
- **Scoring Method** — CGPA linear or percentage-based scoring

### User Roles Involved
- Super Admin (all scholarships)
- University Admin (own university scholarships)

### Main Pages/Routes
```
GET   /admin/scholarships — List all
GET   /admin/scholarships/create — Create form
POST  /admin/scholarships — Store
GET   /admin/scholarships/{id} — Show details
GET   /admin/scholarships/{id}/edit — Edit form
PUT   /admin/scholarships/{id} — Update
DELETE /admin/scholarships/{id} — Delete
POST  /admin/scholarships/{id}/publish — Publish
POST  /admin/scholarships/{id}/unpublish — Unpublish
POST  /admin/scholarships/{id}/archive — Archive
GET   / — Public scholarship listing
```

### Controllers
- `ScholarshipController` (CRUD, publish, unpublish, archive)

### Models
- `Scholarship` (40+ columns including eligibility, financial, status fields)

### Services
- ScholarshipEligibilityService (eligibility validation)

### Database Tables
- `scholarships` — 40 columns
- `scholarship_categories` — 3 columns

### Business Rules
1. Scholarship code must be unique
2. Status transitions: draft → published (or unpublished/archived)
3. Only published scholarships visible to students
4. Scholarship must be within application window to accept applications
5. If eligibility_strict = true, students must meet all criteria to apply
6. If eligibility_strict = false, students can apply even if not meeting criteria (warning shown)
7. Available_seats can be null (unlimited) or integer >= 0
8. Academic weight + Interview weight should equal 100 (enforced in merit calculation)
9. Scholarship can be tied to academic session; session window must permit applications

### Notifications Generated
- None

### Related Modules
- Applications (applications submitted for scholarships)
- Merit System (merit lists generated per scholarship)
- Eligibility Service (eligibility checking)
- Budget Management (optional financial tracking)

---

## Module 5: Scholarship Categories

### Purpose
Organize scholarships into categories for browsing and filtering.

### Features
- **Category CRUD** — Create, read, update, delete categories
- **Slug Generation** — URL-friendly identifier
- **Description** — Category details

### User Roles Involved
- Super Admin (category management)

### Main Pages/Routes
```
GET   /admin/scholarship-categories — List
POST  /admin/scholarship-categories — Create
PUT   /admin/scholarship-categories/{id} — Update
DELETE /admin/scholarship-categories/{id} — Delete
```

### Controllers
- `ScholarshipCategoryController` (CRUD)

### Models
- `ScholarshipCategory` (name, slug, description)

### Database Tables
- `scholarship_categories` — 3 columns

### Business Rules
1. Name required and unique
2. Slug auto-generated from name or manually specified
3. Slug must be unique

### Notifications Generated
- None

### Related Modules
- Scholarship Management (scholarships link to categories)

---

## Module 6: Scholarship Applications

### Purpose
Allow students to apply for scholarships and manage application lifecycle.

### Features
- **Application Submission** — Submit application for eligible scholarship
- **Eligibility Checking** — Real-time validation before submission
- **Document Upload** — Attach required documents with application
- **Status Tracking** — Pending/Approved/Rejected/Withdrawn
- **Duplicate Prevention** — One application per student per scholarship (unique constraint)
- **Rejection Reason Recording** — Why application was rejected
- **Application Withdrawal** — Student can withdraw pending applications
- **Reapplication Support** — After rejection, may reapply (depends on scholarship)
- **Phase Restrictions** — Restrictions on when applications can be submitted/withdrawn

### User Roles Involved
- Student (submit, withdraw, view own)
- Super Admin (view all, approve, reject, edit)
- University Admin (view own university, approve, reject, edit)

### Main Pages/Routes
```
GET   /student/apply — Apply form (scholarship picker)
POST  /student/apply — Submit application
GET   /student/applications — My applications list
GET   /student/applications/{id} — View application
POST  /student/applications/{id}/withdraw — Withdraw
GET   /admin/applications — All applications
PUT   /admin/applications/{id} — Approve/Reject
DELETE /admin/applications/{id} — Delete
```

### Controllers
- `ApplicationController` (submit, view, withdraw, admin CRUD)

### Models
- `Application` (student_id, scholarship_id, status, rejection_reason, documents)
- `Document` (application_id, doc_type, file_path, status, verification fields)

### Services
- ScholarshipEligibilityService (eligibility validation)
- NotificationService (application confirmation, approval/rejection emails)

### Database Tables
- `applications` — 7 columns (id, student_id, scholarship_id, status, rejection_reason, withdrawn, payslip, marksheet)
- `documents` — 10 columns (application_id, doc_type, file_path, status, reviewed_by, reviewed_at, rejection_reason)

### Business Rules
1. Student must have complete profile to apply (CGPA, semester, age, income)
2. One application per student per scholarship (enforced by unique constraint)
3. Application status: Pending → Approved/Rejected
4. Rejected applications can be reapplied to (unless scholarship forbids)
5. Withdrawn applications can be reapplied to
6. Required documents must be uploaded before application can be submitted
7. Each document must be verified before application can proceed to merit stage
8. Phase restrictions: applications can be submitted only during application window
9. Applications cannot be edited after submission

### Notifications Generated
- Application submitted confirmation
- Application approved notification
- Application rejected notification
- Reapplication allowed notification

### Related Modules
- Eligibility Service (eligibility validation)
- Document Management (document upload and verification)
- Merit System (approved applications feed into merit lists)
- Notifications (email and portal notifications)

---

## Module 7: Student Profile Management

### Purpose
Capture and maintain student academic and demographic information for eligibility checking.

### Features
- **Profile Creation/Update** — Student can create/edit own profile
- **Academic Information** — CGPA, academic percentage, semester, academic year
- **Demographic Information** — Age, family income
- **University Affiliation** — Link to university and academic session
- **Validation** — All fields required for complete profile
- **Eligibility Data Source** — All eligibility checks draw from student profile

### User Roles Involved
- Student (create/edit own)
- Super Admin (view all)
- University Admin (view own university students)

### Main Pages/Routes
```
GET   /student/profile — View profile
POST  /student/profile — Create/update profile
GET   /admin/student-profiles — List all (admin)
```

### Controllers
- `StudentProfileController` (view, create, update)

### Models
- `StudentProfile` (user_id, cgpa, academic_percentage, semester, age, father_income, university_id, academic_session_id)
- `User` (profile relationship)

### Database Tables
- `student_profiles` — 9 columns

### Business Rules
1. One profile per student
2. CGPA must be decimal with 2 decimal places (0.00 - 4.00 typical range)
3. Family income must be integer (in selected currency)
4. Semester must be positive integer
5. Age must be positive integer
6. All fields required for profile to be "complete"
7. Missing profile shown as "incomplete" in eligibility checks
8. Eligibility checks use latest profile values

### Notifications Generated
- None

### Related Modules
- Eligibility Service (eligibility checks use profile data)
- Applications (applications cannot be submitted with incomplete profile)
- Student Affiliation (student's university assignment)

---

## Module 8: Student Affiliation Management

### Purpose
Track student affiliation to universities for scoping and multi-campus support.

### Features
- **University Affiliation** — Link student to primary university
- **Academic Session Selection** — Link to current academic session
- **Affiliation View/Edit** — Allow admin to manage affiliation
- **Scoping** — Restrict applications and merit lists to affiliated university

### User Roles Involved
- Super Admin (manage all affiliations)
- University Admin (view own university students)

### Main Pages/Routes
```
GET   /admin/student-affiliations — List affiliations
GET   /admin/student-affiliations/{id}/edit — Edit form
PUT   /admin/student-affiliations/{id} — Update
```

### Controllers
- `StudentAffiliationController` (index, edit, update)

### Models
- `StudentProfile` (university_id, academic_session_id fields)

### Database Tables
- `student_profiles` — 2 columns used (university_id, academic_session_id)

### Business Rules
1. Student can be affiliated to only one university at a time
2. University affiliation affects scholarship visibility and merit list inclusion
3. Academic session affiliation tracks enrollment period

### Notifications Generated
- None

### Related Modules
- Student Profile (student academic data)
- Scholarship Management (university-scoped scholarships)
- Merit System (merit lists scoped by university)

---

## Module 9: Document Management and Verification

### Purpose
Manage document uploads, verification workflow, and audit history for application supporting documents.

### Features
- **Document Upload** — Student uploads documents with application
- **Document Types** — Configurable per scholarship (e.g., transcript, pay slip, certificate)
- **Verification Workflow** — Reviewer verifies/rejects with reason
- **Status Tracking** — pending/verified/rejected
- **Rejection Reason** — Explain why document rejected
- **Re-upload** — Student can resubmit rejected documents
- **Verification History** — Audit trail of all actions
- **Private Storage** — Documents stored in private location
- **Download Control** — Documents accessed via authenticated controller

### User Roles Involved
- Student (upload, view, resubmit)
- Super Admin (verify, reject, download)
- University Admin (verify, reject, download for own university)

### Main Pages/Routes
```
GET   /student/documents — View documents
POST  /student/documents — Upload document
GET   /documents/{id} — View/download (authenticated)
POST  /documents/{id}/verify — Verify (admin)
POST  /documents/{id}/reject — Reject (admin)
POST  /documents/{id}/replace — Re-upload (student)
GET   /documents/{id}/history — Audit history
```

### Controllers
- `DocumentController` (upload, verify, reject, replace, download, history)

### Models
- `Document` (application_id, doc_type, file_path, status, reviewed_by, reviewed_at, rejection_reason)
- `DocumentHistory` (document_id, action, actor_id, old_file_path, new_file_path, reason, timestamp)

### Services
- NotificationService (document rejected, document verified emails)

### Database Tables
- `documents` — 10 columns
- `document_histories` — 9 columns

### Business Rules
1. Document file stored in private storage directory
2. File path stored in documents table; actual file on filesystem
3. Document type must match scholarship requirements
4. Status must be 'verified' before application proceeds to merit
5. Rejected document shows reason to student
6. Student can re-upload rejected document, creates new document record and history entry
7. Each verification/rejection/re-upload logged in document_histories
8. Soft verification optional (not enforced, can bypass with eligibility_strict = false)

### Notifications Generated
- Document rejected notification (with reason)
- Document verified notification
- Re-upload requested notification

### Related Modules
- Applications (documents attached to applications)
- Communication Audit (verification actions logged)

---

## Module 10: Interview Panels

### Purpose
Organize teacher panels and assign students for interview assessment.

### Features
- **Panel CRUD** — Create panels with date and time
- **Panel Scheduling** — Set date, start time, end time
- **Teacher Assignment** — Assign teachers to panels (teacher_panel table)
- **Student Assignment** — Assign students to panels (teacher_student table)
- **Panel View** — See which teachers and students assigned
- **Panelist Management** — View teachers and their assignments

### User Roles Involved
- Super Admin (panel management, assignments)

### Main Pages/Routes
```
GET   /admin/panels — List panels
GET   /admin/panels/create — Create form
POST  /admin/panels — Store panel
GET   /admin/panels/{id} — Show panel details
GET   /admin/panels/{id}/edit — Edit form
PUT   /admin/panels/{id} — Update
DELETE /admin/panels/{id} — Delete
POST  /admin/panels/{id}/assign-teachers — Assign teachers
POST  /admin/panels/{id}/assign-students — Assign students
```

### Controllers
- `PanelController` (CRUD, assign teachers/students)

### Models
- `Panel` (panel_name, panel_date, panel_start, panel_end)
- `TeacherPanel` (teacher_id, panel_id) — pivot table
- `TeacherStudent` (teacher_id, student_id, assigned_at) — pivot table

### Database Tables
- `panels` — 4 columns
- `teacher_panel` — 3 columns
- `teacher_student` — 4 columns

### Business Rules
1. Panel date and times required
2. Each teacher can be assigned to multiple panels
3. Each student can be assigned to multiple teachers
4. Each teacher-student pair must be unique (enforced by constraint)
5. Panel data used to track interview completion status

### Notifications Generated
- None (but could add interview invite email in future)

### Related Modules
- Teacher Management (teachers assigned to panels)
- Assessment (teachers enter marks for panel students)
- Merit System (teacher marks feed into merit calculation)

---

## Module 11: Teacher Assignments and Assessment

### Purpose
Assign students to teachers for evaluation and capture assessment marks.

### Features
- **Teacher-Student Assignment** — Create assignment relationship
- **Assessment Entry** — Teachers enter marks for three questions (Q1, Q2, Q3)
- **Mark Totaling** — Automatic calculation of total marks
- **Mark Editing** — Teachers can edit marks (before submission)
- **Mark Viewing** — View own marks and total calculation
- **Assignment Dashboard** — Teacher sees assigned students
- **Incomplete Tracking** — System tracks which students lack complete assessment

### User Roles Involved
- Super Admin (manage assignments)
- Teacher (enter/edit marks for assigned students)
- Student (view own marks)

### Main Pages/Routes
```
GET   /teacher/marks — My marks list
GET   /teacher/marks/create — Create mark entry
POST  /teacher/marks — Store marks
PUT   /teacher/marks/{id} — Update marks
GET   /teacher/marks/{id}/total — Calculate total
GET   /admin/teachers — Manage teachers
POST  /admin/teachers — Create teacher
GET   /admin/teachers/{id}/assign-students — Assign form
POST  /admin/teachers/{id}/assign-students — Save assignments
```

### Controllers
- `TeacherStudentMarkController` (create, store, update, total calculation)
- `TeacherController` (manage teachers)

### Models
- `TeacherStudentMark` (teacher_id, student_id, q1, q2, q3, total, timestamps)
- `TeacherStudent` (teacher_id, student_id, assigned_at)

### Database Tables
- `teacher_student_marks` — 8 columns (q1, q2, q3, total, timestamps)
- `teacher_student` — 4 columns

### Business Rules
1. Each teacher can assess multiple students
2. Each teacher-student pair must be unique
3. Marks for Q1, Q2, Q3 are integers (0-100 typical range)
4. Total = Q1 + Q2 + Q3 (automatically calculated)
5. Teacher can only enter marks for assigned students
6. Teacher can only view/edit own marks
7. Students can view their own marks after entry

### Notifications Generated
- None

### Related Modules
- Teacher Panels (teachers assigned to panels)
- Merit System (teacher marks feed into interview percentage calculation)
- Dashboard (dashboard shows incomplete assessments)

---

## Module 12: Merit Calculation and Ranking

### Purpose
Calculate merit scores, rank candidates, and generate merit lists for final selection.

### Features
- **Merit List Generation** — Create versioned merit list for scholarship
- **Score Calculation** — Combine academic and interview percentages with weights
- **Academic Score Source** — From StudentProfile.academic_percentage
- **Interview Score Source** — From TeacherStudentMark.total / max_per_question
- **Weighting** — Academic weight (60%) + Interview weight (40%)
- **Final Score** — Weighted combination of academic and interview
- **Ranking Algorithm** — Sort by final score descending
- **Tie Handling** — tie_group field tracks tied candidates, academic_then_interview tiebreaker
- **Status Transitions** — generated → under review → approved → published
- **Versioning** — Multiple merit lists per scholarship tracked by version
- **Configuration Snapshot** — Weights and settings saved with list for audit trail
- **Assessment Status** — Tracks complete/incomplete candidate assessments

### User Roles Involved
- Super Admin (generate, approve, publish)
- University Admin (generate, submit for review)

### Main Pages/Routes
```
GET   /admin/merit-lists — List merit lists
GET   /admin/merit-lists/{id} — View merit list
POST  /admin/merit-lists/generate — Generate form
POST  /admin/merit-lists — Store generated list
POST  /admin/merit-lists/{id}/submit-review — Submit for review
POST  /admin/merit-lists/{id}/approve — Approve list
POST  /admin/merit-lists/{id}/publish — Publish results
GET   /admin/merit-lists/{id}/entries — View entries
```

### Controllers
- `MeritListController` (generate, approve, publish, decision-making)

### Models
- `ScholarshipMeritList` (scholarship_id, version, academic_weight, interview_weight, status, timestamps, generated_by, approved_by, published_by)
- `ScholarshipMeritEntry` (merit_list_id, application_id, student_id, academic_percentage, interview_percentage, academic_contribution, interview_contribution, final_merit_score, merit_rank, tie_group, assessment_status)

### Services
- ScholarshipMeritService (score calculation, ranking, tie-breaking)

### Database Tables
- `scholarship_merit_lists` — 15 columns
- `scholarship_merit_entries` — 12 columns

### Business Rules
1. Merit list tied to single scholarship + academic session
2. Version number increments with each new generation (audit trail)
3. Academic contribution = academic_percentage * (academic_weight / 100)
4. Interview contribution = interview_percentage * (interview_weight / 100)
5. Final score = academic_contribution + interview_contribution
6. Candidates with same final score grouped in tie_group
7. Tie-breaking: within tie_group, sort by academic_percentage descending
8. Status transitions: generated → under_review → approved → published
9. Only published merit lists visible to students
10. Candidates with assessment_status != 'complete' marked as incomplete

### Notifications Generated
- Merit list generated notification
- Merit results published notification (email to students)

### Related Modules
- Applications (approved applications feed into merit lists)
- Teacher Assessment (teacher marks → interview score)
- Student Profile (academic percentage from profile)
- Selection System (merit lists feed into selection decisions)

---

## Module 13: Final Selection and Decisions

### Purpose
Make final scholarship award decisions based on merit, track waiting lists, and publish selections.

### Features
- **Selection Decisions** — Select from ranked candidates
- **Waiting List** — Place candidates in reserve if no seats available
- **Disqualification** — Remove candidates from consideration
- **Decision Tracking** — Append-only history of all decisions
- **Committee Approval** — Two-tier: pending (recommendation) → final (approved)
- **Seat Allocation** — Deduct selected seats from available_seats
- **Promotion from Waiting List** — Move waiting list candidate to selected if seat opens
- **Decision Reason** — Document why decision made
- **Current Decision Flag** — Track latest decision per candidate (is_current = true)

### User Roles Involved
- Super Admin (approve final decisions)
- University Admin (make recommendations)

### Main Pages/Routes
```
GET   /admin/merit-lists/{id}/entries — View entries
POST  /admin/merit-entries/{id}/select — Select candidate
POST  /admin/merit-entries/{id}/waiting-list — Add to waiting list
POST  /admin/merit-entries/{id}/disqualify — Disqualify
POST  /admin/merit-entries/{id}/promote — Promote from waiting list
GET   /admin/merit-lists/{id}/audits — View audit trail
```

### Controllers
- `MeritListController` (selection decision endpoints)

### Models
- `ScholarshipSelectionDecision` (merit_entry_id, application_id, scholarship_id, decision, committee_approval_status, is_current, decided_by, decided_at)
- `ScholarshipSelectionAudit` (approval trail)

### Database Tables
- `scholarship_selection_decisions` — 12 columns
- `scholarship_selection_audits` — audit trail

### Business Rules
1. Decision must be: selected / waiting_list / not_selected / disqualified
2. Approval status: pending (recommendation) → final (approved)
3. Only final decisions with decision='selected' consume available_seats
4. Each candidate can have multiple decisions over time (append-only)
5. is_current = true only for latest decision
6. Waiting list automatically managed (candidates promoted if seats available)
7. Disqualified candidates cannot be unselected; must be reranked in new merit list
8. Decision reason required for disqualification/rejection

### Notifications Generated
- Selection decision made notification
- Waiting list placement notification
- Promotion from waiting list notification
- Final selection published notification

### Related Modules
- Merit System (decisions based on merit lists)
- Applications (decisions tied to applications)
- Notifications (candidates notified of decisions)

---

## Module 14: Student Queries and Support

### Purpose
Provide student support channel for scholarship-related questions and admin response system.

### Features
- **Query Submission** — Student submits question/inquiry
- **Subject and Message** — Query contains subject and initial message
- **Response Thread** — Admin can reply, student can follow up (threaded)
- **Status Tracking** — open (awaiting response) / replied (admin responded) / resolved
- **Notification** — Email notification when admin replies
- **Super Admin Only Access** — Only super admin can view and reply to queries (university admin excluded)
- **Query History** — Full conversation history preserved

### User Roles Involved
- Student (submit, view own, reply)
- Super Admin (view all, reply, resolve, reopen)

### Main Pages/Routes
```
GET   /student/queries — My queries
GET   /student/queries/create — Create form
POST  /student/queries — Submit query
GET   /student/queries/{id} — View query thread
POST  /student/queries/{id}/reply — Reply to query
GET   /admin/queries — All queries (admin only)
GET   /admin/queries/{id} — View query thread (admin)
POST  /admin/queries/{id}/reply — Admin reply
POST  /admin/queries/{id}/resolve — Mark resolved
POST  /admin/queries/{id}/reopen — Reopen query
```

### Controllers
- `StudentQueryController` (submit, view, reply, admin CRUD)

### Models
- `StudentQuery` (student_id, subject, status, timestamps)
- `StudentQueryReply` (student_query_id, sender_id, message, created_at)

### Database Tables
- `student_queries` — 5 columns
- `student_query_replies` — 5 columns

### Business Rules
1. Query belongs to single student
2. Subject required (max 150 characters)
3. Status: open (new) → replied (after admin reply) → resolved (closed by student or admin)
4. Status can transition: open → replied → resolved → open (reopened)
5. Only super admin can access queries (university admin cannot)
6. Student can submit multiple queries
7. Each reply logged with sender_id and timestamp
8. Replies can be from student or admin (sender_id determines)

### Notifications Generated
- Query submitted confirmation (optional)
- Query replied notification (email to student when admin replies)
- Query resolved notification

### Related Modules
- Students (students submit queries)
- Notifications (email notifications)
- Communication Audit (all actions logged)

---

## Module 15: Portal Notifications

### Purpose
Provide in-system notification system for real-time event alerts and status updates.

### Features
- **Portal Notification Creation** — Create user notifications
- **Deduplication** — dedupe_key prevents duplicate notifications
- **Read Status** — Track when notifications read (read_at timestamp)
- **Unread Count** — Quick count of unread notifications
- **Mark as Read** — User can mark notifications read
- **Notification Types** — Different types (application, merit, document, etc.)
- **Notification URLs** — Click to navigate to relevant page
- **Data Payload** — JSON metadata for context

### User Roles Involved
- All users (view own notifications)

### Main Pages/Routes
```
GET   /notifications — List user's notifications
POST  /notifications/{id}/mark-read — Mark read
POST  /notifications/mark-all-read — Mark all read
GET   /notifications/unread-count — Get unread count
DELETE /notifications/{id} — Delete notification
```

### Controllers
- `NotificationController` (index, mark-read, unread-count, delete)

### Models
- `Notification` (Laravel's notifications table, includes read_at, dedupe_key)

### Database Tables
- `notifications` — 8 columns (including dedupe_key for deduplication)

### Business Rules
1. Notifications stored in notifications table (Laravel standard)
2. Deduplication prevents duplicate notifications for same event
3. dedupe_key unique per [notifiable_type, notifiable_id, dedupe_key]
4. read_at timestamp null until notification read
5. Pagination typically 25 per page
6. Notifications auto-created by services on events

### Notifications Generated
(This system manages portal notifications; see Email Notifications for email delivery)

### Related Modules
- Notifications & Email System (creates notifications)
- All modules (all create notifications on events)

---

## Module 16: Email Notifications

### Purpose
Send email alerts for scholarship events (applications, merit results, etc.).

### Features
- **Event-Driven Emails** — Automatic emails on events
- **Email Queuing** — Database queue for async delivery
- **Deduplication** — NotificationService prevents duplicate emails
- **Template-Based** — Blade email templates for each event type
- **Configurable Delivery** — SMTP, Mailgun, sendmail, or log driver
- **Queue Worker** — Process emails asynchronously
- **Fallback Support** — Log driver for development/testing

### User Roles Involved
- All users (passive recipients)

### Main Pages/Routes
(No routes; handled by queue worker)

### Controllers
- NotificationService (email sending)

### Services
- **NotificationService** — `sendOnce(user, dedupe_key, title, body, type, url, metadata, actor, university_id)`
  - Sends portal notification
  - Queues email job
  - Checks deduplication

### Database Tables
- `jobs` — Queued email jobs
- `failed_jobs` — Failed email attempts

### Business Rules
1. Email driver configured via MAIL_MAILER env var
2. Emails queued asynchronously (QUEUE_CONNECTION=database)
3. Queue worker processes jobs via `php artisan queue:listen`
4. Failed jobs tracked in failed_jobs table
5. Deduplication prevents duplicate emails within time window
6. SMTP configuration required for production (not 'log' driver)
7. Email templates include unsubscribe links (optional future feature)

### Notifications Generated
(See event list in Notifications & Email module)

### Related Modules
- NotificationService (email sending logic)
- All modules (trigger email events)

---

## Module 17: Communication Audit

### Purpose
Track all system actions for security, compliance, and troubleshooting.

### Features
- **Action Logging** — All significant actions logged
- **Actor Tracking** — Track who performed action
- **Recipient Tracking** — Track affected user (if applicable)
- **Subject Type** — Type of entity affected (application, document, etc.)
- **University Scoping** — Log includes university_id for filtering
- **Metadata** — JSON field for additional context
- **Searchable** — Query audits by action, actor, timestamp
- **Compliance** — Full record for audit trails

### User Roles Involved
- Super Admin (view all audits)

### Main Pages/Routes
```
GET   /admin/communication-audits — View audit log
```

### Controllers
- `CommunicationAuditController` (index with filtering)

### Models
- `CommunicationAudit` (actor_id, recipient_id, action, subject_type, subject_id, university_id, metadata, created_at)

### Database Tables
- `communication_audits` — 9 columns

### Business Rules
1. Every significant action logged (application approval, document verification, decision made, etc.)
2. Timestamp auto-recorded
3. Metadata stored as JSON for flexible context
4. Actor_id may be null (system-generated actions)
5. Recipient_id may be null (non-user-specific actions)
6. University_id included for university-scoped filtering
7. Logs never deleted (permanent audit trail)
8. Indexed by action and timestamp for fast queries

### Notifications Generated
- None

### Related Modules
- All modules (all log to audit trail)

---

## Module 18: Budget Management

### Purpose
Create annual scholarship budgets and allocate funds to universities.

### Features
- **Annual Budget Creation** — Create budget for academic year
- **Total Budget Amount** — Global budget for all universities
- **Currency** — Currency of budget (e.g., PKR)
- **University Allocations** — Distribute budget to individual universities
- **Allocation Amount** — Amount allocated to each university
- **Unallocated Balance** — Track remaining unallocated funds
- **Over-Allocation Prevention** — Prevent allocating more than total budget
- **Duplicate Prevention** — One allocation per university per budget
- **Budget Viewing** — University admin can view own allocation (read-only)
- **Description** — Document budget and allocation purposes

### User Roles Involved
- Super Admin (create budgets, make allocations)
- University Admin (view own allocation only)

### Main Pages/Routes
```
GET   /admin/budgets — List budgets
GET   /admin/budgets/create — Create form
POST  /admin/budgets — Store budget
GET   /admin/budgets/{id} — View budget
GET   /admin/allocations — List allocations
GET   /admin/allocations/create — Create form
POST  /admin/allocations — Store allocation
GET   /admin/allocations/{id}/edit — Edit form
PUT   /admin/allocations/{id} — Update allocation
DELETE /admin/allocations/{id} — Delete allocation
GET   /university-admin/allocations/mine — View own allocation (read-only)
```

### Controllers
- `ScholarshipBudgetController` (CRUD)
- `ScholarshipBudgetAllocationController` (CRUD)

### Models
- `ScholarshipBudget` (academic_year, total_amount, currency, description)
- `ScholarshipBudgetAllocation` (scholarship_budget_id, university_id, allocated_amount, description)

### Database Tables
- `scholarship_budgets` — 5 columns
- `scholarship_budget_allocations` — 5 columns

### Business Rules
1. Academic year must be unique per budget
2. Total amount must be > 0
3. Currency defaults to 'PKR'
4. Each university can have one allocation per budget (unique constraint)
5. Sum of allocations cannot exceed total_amount
6. Allocation amount must be >= 0
7. No automatic "spent amount" tracking (would require award/disbursement table)
8. University admin can view own allocation but cannot edit

### Notifications Generated
- None

### Related Modules
- Dashboard (budget summary in dashboard)

---

## Module 19: Reporting and CSV Exports

### Purpose
Generate reports and export data for analysis and compliance.

### Features
- **Application Report** — Export list of all applications with status
- **Merit Entries Report** — Export merit list with scores and rankings
- **Selection Report** — Export final selections with decisions
- **CSV Format** — Standard CSV format for Excel/Sheets import
- **Formula Injection Protection** — Sanitize numeric fields to prevent CSV injection
- **University Filtering** — Reports scoped to user's university (university admin)
- **Status Filtering** — Filter by status or date range (optional)
- **Download** — Direct download of CSV file

### User Roles Involved
- Super Admin (all data)
- University Admin (own university only)

### Main Pages/Routes
```
GET   /admin/reports — Reports dashboard
GET   /admin/reports/applications-csv — Download applications CSV
GET   /admin/reports/merit-entries-csv — Download merit entries CSV
GET   /admin/reports/selections-csv — Download selections CSV
GET   /university-admin/reports/applications-csv — Own university CSV
```

### Controllers
- `ReportController` (CSV generation and download)

### Models
- Uses Application, ScholarshipMeritEntry, ScholarshipSelectionDecision models

### Database Tables
(No dedicated tables; queries from existing tables)

### Business Rules
1. CSV headers auto-generated from model columns
2. Numeric data prefixed with single quote to prevent formula injection (e.g., '123 becomes 123 in CSV but prevents injection)
3. All sensitive data included (not filtered)
4. Reports may contain large datasets; pagination optional
5. No real-time refresh; snapshot at download time

### Notifications Generated
- None

### Related Modules
- Applications (application report source)
- Merit System (merit entries report source)
- Selection System (selection decisions report source)

---

## Module 20: Dashboard and Analytics

### Purpose
Provide role-specific overview of system status and key metrics.

### Features
- **Admin Dashboard** — System-wide statistics
- **University Admin Dashboard** — University-specific statistics
- **Teacher Dashboard** — Assigned students and incomplete assessments
- **Student Dashboard** — Applications, merit status, queries, notifications
- **Statistics** — Key metrics (applications count, selections count, etc.)
- **Quick Links** — Navigation to common tasks
- **Notifications Widget** — Recent notifications summary

### User Roles Involved
- All roles (role-specific dashboard)

### Main Pages/Routes
```
GET   /admin/dashboard — Admin dashboard
GET   /university-admin/dashboard — University admin dashboard
GET   /teacher/dashboard — Teacher dashboard
GET   /student/dashboard — Student dashboard
```

### Controllers
- Dashboard controller methods in respective role controllers

### Models
- Queries across Application, ScholarshipMeritEntry, User, Notification models

### Database Tables
(No dedicated tables; queries from existing tables)

### Business Rules
1. Admin dashboard shows all system data
2. University admin dashboard shows only own university data
3. Teacher dashboard shows only assigned students
4. Student dashboard shows only own data
5. Statistics calculated at page load (no caching)
6. Counts may be approximate if system very large

### Notifications Generated
- None

### Related Modules
- Applications, Merit System, Notifications (data sources)

---

## Module 21: Account Deactivation

### Purpose
Allow admins to disable user accounts immediately without deletion.

### Features
- **Deactivate Account** — Set is_active = false
- **Reactivate Account** — Set is_active = true
- **Immediate Effect** — User logged out immediately
- **Record Preservation** — User record and data preserved
- **No Hard Delete** — Account can be reactivated

### User Roles Involved
- Super Admin (deactivate any user)

### Main Pages/Routes
```
POST  /admin/users/{id}/deactivate — Deactivate user
POST  /admin/users/{id}/activate — Reactivate user
```

### Controllers
- `UserAccountController` (activate, deactivate)

### Models
- `User` (is_active boolean)

### Database Tables
- `users` — 1 column (is_active)

### Business Rules
1. Deactivated user is_active = false
2. User logged out on next request if deactivated
3. API tokens revoked on next use
4. User can be reactivated by admin
5. No hard deletion; records preserved

### Notifications Generated
- Account deactivated notification (optional)
- Account reactivated notification (optional)

### Related Modules
- Authentication (account status checked at login)
- Users (user deactivation)

---

## Module 22: Password Reset

### Purpose
Allow users to securely reset forgotten passwords.

### Features
- **Reset Link Request** — User enters email
- **Email Delivery** — Reset link sent via email
- **Link Expiration** — Link expires after 60 minutes
- **Secure Token** — Cryptographically secure token
- **New Password Entry** — User sets new password
- **Validation** — Password requirements enforced
- **One-Time Use** — Token deleted after use

### User Roles Involved
- Student/Admin/Teacher (self-service reset)

### Main Pages/Routes
```
GET   /forgot-password — Request form
POST  /forgot-password — Send reset link
GET   /reset-password/{token} — Reset form
POST  /reset-password — Process reset
```

### Controllers
- `PasswordResetController` (forgot, reset)

### Models
- `PasswordResetToken` (email, token, created_at)

### Database Tables
- `password_reset_tokens` — 2 columns

### Business Rules
1. Email must exist in users table
2. Token expires after 60 minutes
3. Token must be unique and secure
4. Token deleted after successful reset
5. Password must meet validation rules (min 8 chars, etc.)
6. New password hashed before storage

### Notifications Generated
- Password reset link email

### Related Modules
- Authentication (password reset)
- Users (user accounts)

---

## Module 23: Dependent Select / Cascading Selects

### Purpose
Provide dynamic filtering for form fields (e.g., universities to sessions).

### Features
- **University to Session** — Filter sessions by selected university
- **JSON Response** — Return available options via AJAX
- **Web and API** — Works for both session and token auth

### User Roles Involved
- All users (using form dropdowns)

### Main Pages/Routes
```
GET   /dependent-select/sessions-by-university/{university}
GET   /api/dependent-select/sessions-by-university/{university}
```

### Controllers
- `DependentSelectController` (sessionsByUniversity)

### Models
- AcademicSession (filtered by university)

### Database Tables
(No dedicated tables; queries from existing tables)

### Business Rules
1. Returns only active sessions for selected university
2. JSON format for AJAX consumption
3. Only authenticated users can access

### Notifications Generated
- None

### Related Modules
- Forms across modules (dropdowns use this)

---

## Module 24: Eligibility Service

### Purpose
Centralized eligibility checking for scholarships against student profiles.

### Features
- **Eligibility Evaluation** — Check student against scholarship criteria
- **Missing Profile Detection** — Report missing profile fields
- **Individual Checks** — CGPA, income, semester, age checks
- **Detailed Reasons** — Explain why ineligible
- **Availability Check** — Check application window status

### Services
- `ScholarshipEligibilityService` (evaluate, availability, canApply)

### Business Rules
1. Missing profile = profile not complete, cannot apply
2. CGPA check: student_profile.cgpa >= scholarship.min_cgpa
3. Income check: student_profile.father_income <= scholarship.max_income
4. Semester check: student_profile.semester >= scholarship.min_semester
5. Age check: student_profile.age <= scholarship.max_age
6. All checks must pass if eligibility_strict = true
7. Warnings shown if eligibility_strict = false

### Related Modules
- Applications (eligibility checked before submission)
- Scholarship Management (eligibility criteria defined)
- Student Profile (eligibility data source)

---

## Module 25: Unassigned Scholarship Management

### Purpose
Allow admin to assign global scholarships to specific universities.

### Features
- **View Unassigned** — See scholarships not tied to university
- **Assign to University** — Set university_id for scholarship
- **Bulk Operations** — Assign multiple at once (optional)

### User Roles Involved
- Super Admin (assignment)

### Main Pages/Routes
```
GET   /admin/unassigned-scholarships — List unassigned
GET   /admin/unassigned-scholarships/{id}/assign — Assign form
POST  /admin/unassigned-scholarships/{id}/assign — Process assign
```

### Controllers
- `UnassignedScholarshipController` (index, assignForm, assign)

### Models
- `Scholarship` (university_id = null initially)

### Database Tables
- `scholarships` — 1 column (university_id)

### Business Rules
1. Scholarship created without university_id = unassigned
2. Unassigned scholarships visible globally
3. Admin can assign to specific university to make university-scoped
4. After assignment, only university admin can manage

### Related Modules
- Scholarship Management (scholarships tied to universities)

---

**Next Section:** [04-database-dictionary.md](04-database-dictionary.md)
