# Part 6: Application Workflow

## Overview

The scholarship application lifecycle moves from student registration through final selection with multiple phases, status changes, and approval gates.

## Application Status Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│ Student Registration & Profile Creation                         │
└──────────────────────────┬──────────────────────────────────────┘
                           ↓
┌─────────────────────────────────────────────────────────────────┐
│ Scholarship Discovery & Eligibility Checking                    │
│ • Browse published scholarships within application window       │
│ • Real-time eligibility badge (eligible/ineligible/incomplete) │
│ • View detailed eligibility reasons                             │
└──────────────────────────┬──────────────────────────────────────┘
                           ↓
┌─────────────────────────────────────────────────────────────────┐
│ Application Submission                                          │
│ • Student completes profile (CGPA, semester, age, income)      │
│ • Eligibility validated (if scholarship strict mode)           │
│ • Application created with Pending status                       │
│ • Required documents uploaded                                   │
│ • Unique constraint: one app per student per scholarship        │
└──────────────────────────┬──────────────────────────────────────┘
                           ↓
              ┌────────────────────────────┐
              │ Document Verification      │
              │ Phase (Phase 5)            │
              │ • Admin reviews documents  │
              │ • Verified or Rejected     │
              │ • Student notified         │
              │ • Rejected: can re-upload  │
              └────────────────────────────┘
              ↓
┌─────────────────────────────────────────────────────────────────┐
│ Application Review (Admin)                                      │
│ Status: Pending → Approved / Rejected                           │
│ • Super Admin or University Admin reviews application          │
│ • Approve → Application advances to merit system               │
│ • Reject → Application rejected (can reapply if allowed)       │
│ • Withdrawal: Student can withdraw Pending applications        │
└──────────────────────────┬──────────────────────────────────────┘
                           ↓
┌─────────────────────────────────────────────────────────────────┐
│ Merit System Phase (Phase 4)                                    │
│ • Generate merit list for scholarship/session                  │
│ • Include approved applications in merit calculation            │
│ • Calculate academic + interview scores                         │
│ • Rank candidates (merge rank, sort by final score)            │
│ • Tie-breaking: academic_then_interview                        │
│ • Status: generated → under_review → approved → published      │
└──────────────────────────┬──────────────────────────────────────┘
                           ↓
┌─────────────────────────────────────────────────────────────────┐
│ Final Selection Phase                                           │
│ • Make selection decisions: selected/waiting_list/not_selected │
│ • Committee approval: pending → final (consumes seats)          │
│ • Notify candidates of decisions                               │
│ • Update scholarship remaining_seats                            │
│ • Handle waiting list promotion if seats available             │
└──────────────────────────┬──────────────────────────────────────┘
                           ↓
              ┌────────────────────────────┐
              │ Final Status               │
              │ • Selected                 │
              │ • Waiting List             │
              │ • Not Selected             │
              │ • Disqualified             │
              └────────────────────────────┘
```

## Detailed Workflow Steps

### Step 1: Student Registration

**Actor:** Student (unauthenticated)
**Route:** `POST /signup`
**Input:**
- name (required, max 100 chars)
- email (required, unique, valid format)
- password (required, min 8 chars, hashed with Bcrypt)

**Process:**
1. Validate input
2. Create User with role='student', is_active=true
3. Send welcome email notification
4. Redirect to login

**Output:**
- User created with role=student
- Email sent
- Portal notification created (deduped)

**Restrictions:**
- Email must be unique system-wide
- Password hashed with Bcrypt (12 rounds)
- Login throttled to 10 attempts/minute

---

### Step 2: Student Profile Creation

**Actor:** Student (authenticated)
**Route:** `POST /student/profile`
**Input:**
- cgpa (decimal, 0.00-4.00)
- academic_percentage (0-100)
- semester (integer)
- age (integer)
- father_income (integer)
- university_id (bigint, optional)
- academic_session_id (bigint, optional)

**Process:**
1. Validate all required fields present
2. Create or update StudentProfile
3. Mark profile as "complete" if all fields filled
4. Store affiliation to university/session

**Output:**
- StudentProfile created/updated
- Profile marked complete

**Validation:**
- CGPA: decimal(3,2)
- Income: positive integer
- Semester: positive integer
- Age: positive integer

**Business Rules:**
- Missing any field = incomplete profile
- Cannot apply with incomplete profile
- One profile per student (implicit 1:1)

---

### Step 3: Scholarship Discovery

**Actor:** Student (authenticated or public)
**Routes:** 
- `GET /` — Public listing with filters
- `GET /scholarships` — Browse page

**Features:**
- Display published scholarships within application window
- Filter by: category, funding type, university, search term
- Sort by: closing date, amount, name
- Eligibility badges if profile complete:
  - Green: Eligible (all criteria met)
  - Yellow: Ineligible (specific reasons shown)
  - Gray: Incomplete profile (required)

**Eligibility Check Logic:**

```
If profile incomplete:
  → "Complete profile to check eligibility"
Else:
  For each scholarship:
    Check CGPA >= min_cgpa
    Check income <= max_income
    Check semester >= min_semester
    Check age <= max_age
    If eligibility_strict = true AND any check fails:
      → Ineligible (show reason)
    Else:
      → Eligible or Warning shown
```

**Visible Scholarships:**
- status = 'published'
- application_opening_date <= today OR NULL
- application_closing_date >= today OR NULL
- university is active (if university_id set) OR NULL
- If tied to academic_session: session must accept applications AND within session window

---

### Step 4: Application Submission

**Actor:** Student (authenticated with complete profile)
**Route:** `POST /student/apply`

**Input:**
- scholarship_id (required, must be open)
- Required documents (file uploads)

**Pre-Submission Validation:**
1. User authenticated and is_active=true
2. User has complete profile
3. Scholarship published and within application window
4. No existing application for student+scholarship (unique constraint)
5. If eligibility_strict=true: all eligibility checks pass
6. All required documents uploaded

**Process:**
1. Create Application record (status='Pending')
2. Store document files in private storage
3. Create Document records for each document (status='pending')
4. Send application confirmation email
5. Create portal notification
6. Log audit entry (communication_audit)

**Output:**
- Application created with Pending status
- Documents stored and tracked
- Notifications sent
- Audit trail recorded

**Duplicate Prevention:**
```sql
UNIQUE CONSTRAINT applications (student_id, scholarship_id)
```
Prevents: Same student applying twice to same scholarship

**Reapplication Logic:**
- Rejected application: Can reapply after rejection
- Withdrawn application: Can reapply after withdrawal
- Pending application: Cannot apply again (unique constraint prevents)
- Approved application: Advances to merit, cannot reapply

---

### Step 5: Document Verification (Phase 5)

**Actor:** Super Admin or University Admin (for own university applications)
**Routes:** 
- `GET /admin/documents` — List documents
- `POST /documents/{id}/verify` — Verify document
- `POST /documents/{id}/reject` — Reject document
- `POST /documents/{id}/replace` — Request re-upload

**Process - Verify Document:**
1. Reviewer examines document
2. If acceptable: Set status='verified', record reviewed_by, reviewed_at
3. If reject: Set status='rejected', record rejection_reason, reviewed_by, reviewed_at
4. Create DocumentHistory entry with action
5. Send notification to student

**Document Status Workflow:**
```
pending → verified (approved for submission)
       → rejected (can re-upload)

If re-uploaded:
previous document marked archived (implicit)
new document created with status='pending'
cycle repeats
```

**Business Rules:**
- Documents required per scholarship.required_documents (JSON array)
- Rejection reason mandatory if status='rejected'
- Student can re-upload rejected documents
- Application cannot advance to merit until all documents verified

---

### Step 6: Application Review (Admin)

**Actor:** Super Admin (all) or University Admin (own university only)
**Route:** `PUT /admin/applications/{id}`

**Input:**
- status ('Approved' or 'Rejected')
- rejection_reason (required if rejected, text field)

**Process - Approve:**
1. Update application status = 'Approved'
2. Send approval notification to student
3. Application eligible for merit list generation
4. Log audit entry

**Process - Reject:**
1. Update application status = 'Rejected'
2. Store rejection_reason
3. Send rejection notification to student
4. Record why rejected (e.g., incomplete docs, ineligible, duplicate)
5. Student may reapply if scholarship allows

**Withdrawal - Student:**
**Route:** `POST /student/applications/{id}/withdraw`
**Process:**
1. If application status = 'Pending': Allow withdrawal
2. Set withdrawn = true
3. Send notification
4. Student can reapply after withdrawal

**Withdrawal - Admin:**
1. Admin can delete application (cascades to documents, merit entries)
2. Audit trail recorded

---

### Step 7: Merit List Generation

**Actor:** Super Admin or University Admin
**Route:** `POST /admin/merit-lists`

**Input:**
- scholarship_id (required)
- academic_session_id (optional)

**Process:**
1. Query all Approved applications for scholarship
2. Create ScholarshipMeritList record (status='generated', version incremented)
3. For each approved application:
   a. Get student academic_percentage from StudentProfile
   b. Get teacher marks (TeacherStudentMark) for student
   c. Calculate interview_percentage = sum_of_teacher_marks / max_per_question * 100
   d. Calculate contributions:
      - academic_contribution = academic_percentage * (academic_weight / 100)
      - interview_contribution = interview_percentage * (interview_weight / 100)
   e. Calculate final_merit_score = academic_contribution + interview_contribution
   f. Create ScholarshipMeritEntry with scores and assessment_status
4. Sort entries by final_merit_score descending
5. Assign merit_rank = row_number
6. Group tied entries (same final_merit_score) in tie_group
7. Within tie_group, apply tiebreaker (academic_then_interview) → resort within group
8. Send notification: "Merit list generated"

**Scoring Formula (60/40 split):**
```
Final Score = (Academic % × 0.60) + (Interview % × 0.40)
Example:
  Academic: 85%, Interview: 90%
  Final = (85 × 0.60) + (90 × 0.40) = 51 + 36 = 87
```

**Tie-Breaking:**
```
If two candidates have same final_merit_score:
  Within tie_group, sort by academic_percentage descending
  Highest academic score ranked first
```

**Assessment Status Logic:**
```
If interview_percentage AND academic_percentage: status='complete'
Else: status='incomplete'
```

---

### Step 8: Merit List Review & Approval

**Actor:** Super Admin
**Route:** `POST /admin/merit-lists/{id}/approve`

**Process:**
1. Update merit list status = 'approved'
2. Lock merit list (cannot be modified)
3. Record approved_by, approved_at
4. Transition to final selection phase

**Route:** `POST /admin/merit-lists/{id}/publish`
**Process:**
1. Update merit list status = 'published'
2. Record published_by, published_at
3. Merit results now visible to students
4. Send email: "Merit results published"

---

### Step 9: Final Selection Decisions

**Actor:** Super Admin or University Admin (for own university)
**Routes:** 
- `POST /admin/merit-entries/{id}/select` — Select candidate
- `POST /admin/merit-entries/{id}/waiting-list` — Add to waiting list
- `POST /admin/merit-entries/{id}/disqualify` — Disqualify candidate

**Selection Status Transitions:**

```
Merit Entry (Ranked) → Selection Decision

Decision options:
1. selected (candidate awarded scholarship)
   - Consumes available_seat (if finite)
   - Only final committee_approval_status decisions count
   - is_current=true marks latest decision

2. waiting_list (reserve if seat opens)
   - Does NOT consume seat immediately
   - Can be promoted to selected if seat available

3. not_selected (rejected from scholarship)
   - Candidate not selected
   - Does not consume seat

4. disqualified (removed from consideration)
   - Requires decision_reason
   - Cannot reverse without new merit list
```

**Process - Select Candidate:**
1. Create ScholarshipSelectionDecision record
2. Set decision='selected'
3. Set committee_approval_status='pending' (recommendation)
4. Record decided_by=current_user, decided_at=now
5. Set is_current=true
6. Mark previous decision is_current=false (append-only history)
7. If committee_approval_status='final':
   a. Decrement scholarship.remaining_seats
   b. Create ApprovedStudent record (legacy)
8. Send notification: "You have been selected"
9. Log audit entry

**Committee Approval:**
```
pending: University Admin recommendation (stage 1)
final: Super Admin approval (stage 2, seat-consuming)

Only final decisions with decision='selected' consume seats.
```

**Waiting List Management:**
1. If no seats available → candidate placed on waiting_list
2. If seat opens (another selected candidate disqualified):
   a. Query first waiting_list candidate by merit_rank
   b. Update decision to 'selected'
   c. Set committee_approval_status='final'
   d. Send notification: "Promoted from waiting list"
   e. Decrement remaining_seats

**Remaining Seats Logic:**
```
remaining_seats = available_seats - count(where decision='selected' AND committee_approval_status='final' AND is_current=true)

If available_seats = NULL: unlimited seats (NULL returned)
If available_seats = 0: no seats available
```

---

## Application Statuses

| Status | Meaning | Can Transition To | Notes |
|--------|---------|------------------|-------|
| Pending | Submitted, awaiting review | Approved, Rejected | Default on submission |
| Approved | Approved by admin | (Merit phase) | Enters merit system |
| Rejected | Rejected by admin | (None) | Can reapply; reason stored |
| Withdrawn | Student withdrew | (None) | Can reapply |

**Note:** Final selection tracked separately in `scholarship_selection_decisions` with statuses: selected, waiting_list, not_selected, disqualified

---

## Key Business Rules

1. **One Application Per Student Per Scholarship**
   - Enforced by UNIQUE constraint [student_id, scholarship_id]
   - Prevents duplicate submissions

2. **Complete Profile Required**
   - All profile fields (CGPA, semester, age, income) must be filled
   - Application cannot be submitted without complete profile

3. **Application Window**
   - Scholarship must be published
   - Current date between application_opening_date and application_closing_date
   - If tied to academic_session: session must accept applications within window

4. **Eligibility Enforcement**
   - If eligibility_strict=true: All criteria must be met
   - If eligibility_strict=false: Warnings shown but application allowed

5. **Reapplication Rules**
   - After rejection: Allowed (unless scholarship forbids)
   - After withdrawal: Allowed
   - During pending: Not allowed (unique constraint)

6. **Merit System Separation**
   - Initial application approval (admin decision) separate from final selection (merit-based)
   - Approved applications feed into merit lists
   - Merit ranking determines final selection

7. **Seat Allocation**
   - available_seats can be NULL (unlimited) or finite integer
   - Only final/approved selection decisions consume seats
   - Waiting list doesn't consume seats
   - Remaining seats calculated at query time

---

**Next Section:** [07-interview-and-merit-system.md](07-interview-and-merit-system.md)
