# Part 7: Interview and Merit System

## Overview

The merit-based selection system combines academic performance (60%) with teacher assessment (40%) to rank candidates fairly and objectively. This section documents the complete interview panel and merit calculation methodology.

---

## Interview Panel Management

### Panel Creation

**Actor:** Super Admin  
**Route:** `POST /admin/panels`

**Input:**
- panel_name (string, identifier)
- panel_date (date)
- panel_start (time, HH:MM:SS)
- panel_end (time, HH:MM:SS)

**Process:**
1. Validate date and times
2. Create Panel record
3. Assign teachers and students to panel (separate operations)

---

### Teacher Assignment to Panel

**Route:** `POST /admin/panels/{id}/assign-teachers`

**Input:**
- teacher_ids[] (array of user IDs with role='teacher')

**Process:**
1. For each teacher_id:
   a. Create TeacherPanel record (teacher_id, panel_id)
   b. Unique constraint prevents duplicate assignments
2. Send notification to teachers: "You are assigned to panel {date}"

**Validation:**
- Teacher must exist and have role='teacher'
- One assignment per teacher per panel (enforced by unique constraint)

---

### Student Assignment to Panel

**Route:** `POST /admin/panels/{id}/assign-students`

**Input:**
- student_ids[] (array of application/user IDs)
- teacher_id (teacher to assign students to)

**Process:**
1. For each student_id:
   a. Create TeacherStudent record (teacher_id, student_id, assigned_at)
   b. Unique constraint prevents duplicate
2. Send notification to students: "You are assigned to interview with {teacher_name} on {panel_date}"

---

## Teacher Assessment Entry

### Marks Submission

**Actor:** Teacher (assigned to student)  
**Route:** `POST /teacher/marks`

**Input:**
- student_id (required, assigned student only)
- q1 (integer, 0-100, Question 1 score)
- q2 (integer, 0-100, Question 2 score)
- q3 (integer, 0-100, Question 3 score)

**Process:**
1. Validate teacher assigned to student
2. Create TeacherStudentMark record
3. Calculate total = q1 + q2 + q3
4. Store timestamps (created_at, updated_at)
5. Mark assessment as incomplete until all teachers submit

**Constraints:**
- Teacher can only enter marks for assigned students
- One mark entry per teacher-student pair (unique constraint)
- Each question scored 0-100 (configurable per scholarship)

**Update:**
- Teacher can update marks before submission
- updated_at timestamp tracks changes

---

### Interview Assessment Completeness

**Logic:**
```
For each scholarship merit list:
  For each application/candidate:
    if interview_percentage exists AND academic_percentage exists:
      assessment_status = 'complete'
    else:
      assessment_status = 'incomplete'
```

**Rules:**
- Incomplete assessments still ranked (using available scores)
- Incomplete assessments flagged in merit list
- Cannot be selected if incomplete (optional business rule)

---

## Merit Calculation Methodology

### Academic Score Calculation

**Source:** StudentProfile.academic_percentage (or derived from CGPA)

**Formula:**
```
academic_percentage = student_profile.academic_percentage

If academic_percentage NULL:
  Can be calculated from CGPA if academic_scoring_method='cgpa_linear':
    academic_percentage = (cgpa / cgpa_scale_max) * 100
    Example: cgpa=3.5, scale=4.0 → (3.5/4.0)*100 = 87.5%
```

**Normalization:**
- Scaled to 0-100 range
- If NULL: treated as 0 or missing (depending on business logic)

---

### Interview Score Calculation

**Source:** TeacherStudentMark total (sum of Q1, Q2, Q3)

**Formula:**
```
interview_raw = q1 + q2 + q3  (0-300 for 3 questions × 100 max)

interview_percentage = (interview_raw / (3 × interview_max_per_question)) × 100

Default: interview_max_per_question = 100 per question
interview_percentage = (interview_raw / 300) × 100
Example: q1=80, q2=85, q3=90 → (255/300)*100 = 85%
```

---

### Merit Score Formula (60/40 Weighted)

**Configured:** Per scholarship (academic_weight, interview_weight)

**Default:** 60% academic, 40% interview

**Calculation:**
```
academic_contribution = academic_percentage × (academic_weight / 100)
interview_contribution = interview_percentage × (interview_weight / 100)

final_merit_score = academic_contribution + interview_contribution

Default Example:
  Academic: 85%, Interview: 90%, Weights: 60/40
  academic_contribution = 85 × 0.60 = 51
  interview_contribution = 90 × 0.40 = 36
  final_merit_score = 51 + 36 = 87
```

---

### Ranking Algorithm

**Step 1: Calculate Scores**
- For each approved application in merit list:
  - Calculate academic_percentage, interview_percentage
  - Calculate academic_contribution, interview_contribution
  - Calculate final_merit_score

**Step 2: Sort by Final Score**
```sql
ORDER BY final_merit_score DESC, merit_rank ASC
```

**Step 3: Assign Initial Ranks**
- merit_rank = row_number() over (order by final_merit_score desc)

**Step 4: Group Ties**
```
If final_merit_score[i] == final_merit_score[i+1]:
  Assign tie_group = {score}_{start_rank}_{end_rank}
  Example: tie_group = "87_5_8" (score 87, ranks 5-8)
```

**Step 5: Break Ties**
```
Within tie_group, sort by academic_percentage DESC:
  highest academic score gets better rank

Tiebreaker method: academic_then_interview (default)
If needed: interview_then_academic (future option)
```

---

### Tie-Breaking Example

```
Candidates with final_merit_score = 87:
┌─────────┬──────────┬──────────┬───────────┬───────────┐
│ Rank    │ Academic │ Interview│ Final     │ Tie Group │
├─────────┼──────────┼──────────┼───────────┼───────────┤
│ 5 (1)   │ 92       │ 80       │ 87.2      │ 87_5_8    │
│ 6 (2)   │ 90       │ 82       │ 87.2      │ 87_5_8    │
│ 7 (3)   │ 85       │ 90       │ 87.0      │ 87_5_8    │
│ 8 (4)   │ 80       │ 95       │ 87.0      │ 87_5_8    │
└─────────┴──────────┴──────────┴───────────┴───────────┘

After tiebreaker (academic_then_interview):
1. Rank 5: Academic 92 (highest)
2. Rank 6: Academic 90
3. Rank 7: Academic 85
4. Rank 8: Academic 80
```

---

## Merit List Status Transitions

```
generated
    ↓ (admin review)
under_review
    ↓ (admin approval)
approved
    ↓ (admin publication)
published
    ↓ (new merit list generated)
superseded
```

**States:**
- **generated:** Initial creation; can be regenerated or approved
- **under_review:** Awaiting super admin approval
- **approved:** Locked for publication
- **published:** Visible to students; final decisions made
- **superseded:** New merit list generated for same scholarship/session

---

## Merit List Versioning

**Versioning Logic:**
```
For each scholarship + academic_session pair:
  version = max_version + 1

Allows multiple merit lists (audit trail of changes):
  v1: Initial generation (may have incomplete assessments)
  v2: Regenerated after more assessments
  v3: Final version for selection
```

**Scenario:**
- Day 1: Generate merit list v1 with 50/80 students assessed
- Day 3: 10 more teachers submit marks → Regenerate v2
- Day 5: All assessments complete → Approve v2 and publish
- Day 10: One student disqualified → v2 superseded by v3

---

## Scoring Configuration Snapshot

**Recorded at Generation Time:**
```json
{
  "academic_weight": 60,
  "interview_weight": 40,
  "academic_scoring_method": "cgpa_linear",
  "cgpa_scale_max": 4.00,
  "interview_max_per_question": 100,
  "tie_breaking_method": "academic_then_interview",
  "generated_at": "2024-12-15T10:30:00Z",
  "generated_by_user_id": 1
}
```

**Purpose:** Preserves exact configuration used for merit calculation (audit trail for disputes)

---

## Merit List Generation Process

**Actor:** Super Admin or University Admin  
**Route:** `POST /admin/merit-lists/generate`

**Input:**
- scholarship_id
- academic_session_id (optional)

**Process:**

```php
1. Retrieve all Approved applications for scholarship/session
2. Create ScholarshipMeritList record
   - status = 'generated'
   - version = previous_version + 1
   - Save scholarship settings snapshot
   - generated_by = current_user
   - generated_at = now()
3. For each application:
   - Get student academic_percentage or calculate from CGPA
   - Get teacher marks (sum of Q1+Q2+Q3)
   - Calculate interview_percentage
   - Calculate contributions and final_score
   - Determine assessment_status (complete/incomplete)
   - Create ScholarshipMeritEntry
4. Sort all entries by final_merit_score DESC
5. Assign merit_rank and tie_group
6. Break ties within each tie_group
7. Send notification: "Merit list generated"
```

**Output:**
- ScholarshipMeritList created (status='generated')
- ScholarshipMeritEntry records created for all candidates
- Audit trail recorded

---

## Merit Submission & Approval Flow

### University Admin Submits for Review

**Route:** `POST /admin/merit-lists/{id}/submit-review`

**Process:**
1. Validate merit list status = 'generated'
2. Update status = 'under_review'
3. Record submitted_by = current_user
4. Send notification to super admin: "Merit list submitted for review"

---

### Super Admin Approves Merit List

**Route:** `POST /admin/merit-lists/{id}/approve`

**Process:**
1. Validate merit list status = 'under_review'
2. Update status = 'approved'
3. Record approved_by = current_user, approved_at = now()
4. Lock merit list (cannot modify entries)
5. Send notification: "Merit list approved"

---

### Super Admin Publishes Merit Results

**Route:** `POST /admin/merit-lists/{id}/publish`

**Process:**
1. Validate merit list status = 'approved'
2. Update status = 'published'
3. Record published_by = current_user, published_at = now()
4. Create notification to all candidates: "Merit results published"
5. Send email to all students in list with their rank

---

## Merit Entry Decision Making

### Select Candidate

**Route:** `POST /admin/merit-entries/{id}/select`

**Input:**
- merit_entry_id
- decision_reason (optional)

**Process:**
1. Create ScholarshipSelectionDecision
   - decision = 'selected'
   - committee_approval_status = 'pending' (stage 1)
   - decided_by = current_user
   - decided_at = now()
   - is_current = true (mark previous decisions is_current=false)
2. Send notification: "You have been selected"

### Super Admin Approves Selection

**Process:**
1. Update decision committee_approval_status = 'final'
2. Decrement scholarship.remaining_seats (if finite)
3. Create ApprovedStudent record (legacy)
4. Send confirmation email

---

### Waiting List Placement

**Route:** `POST /admin/merit-entries/{id}/waiting-list`

**Process:**
1. Create ScholarshipSelectionDecision
   - decision = 'waiting_list'
   - committee_approval_status = 'pending'
   - is_current = true
2. Send notification: "You are on the waiting list"

### Promotion from Waiting List

**Route:** `POST /admin/merit-entries/{id}/promote`

**Process:**
1. Find first waiting_list entry by merit_rank
2. Update decision to 'selected'
3. Set committee_approval_status = 'final'
4. Decrement remaining_seats
5. Send notification: "Promoted from waiting list"
6. Mark previous decision is_current = false

---

### Disqualification

**Route:** `POST /admin/merit-entries/{id}/disqualify`

**Input:**
- decision_reason (required, text)

**Process:**
1. Create ScholarshipSelectionDecision
   - decision = 'disqualified'
   - decision_reason = provided reason
   - committee_approval_status = 'final' (immediate)
   - is_current = true
2. Send notification: "You have been disqualified"
3. Mark previous decisions is_current = false

---

## Remaining Seats Calculation

**Formula:**
```
IF available_seats IS NULL:
  RETURN NULL (unlimited seats)
ELSE:
  RETURN available_seats - COUNT(
    WHERE decision='selected' 
    AND committee_approval_status='final' 
    AND is_current=true
  )
```

**Example:**
- Scholarship available_seats = 10
- Selected (final) candidates = 7
- Remaining = 10 - 7 = 3

---

## Merit List Audit Trail

**Recorded in scholarship_selection_audits:**
- merit_list_id
- action (generate, submit, approve, publish, decision)
- actor_id (admin who performed action)
- metadata (JSON with context)
- created_at

**Provides:** Complete history of merit operations for disputes/appeals

---

## Key Merit System Business Rules

1. **60% Academic / 40% Interview (Default)**
   - Configurable per scholarship
   - Both weights should sum to 100

2. **Tie-Breaking: Academic Then Interview**
   - Candidates with identical final scores grouped
   - Within group, sorted by academic_percentage descending
   - Provides deterministic ranking

3. **Incomplete Assessments Allowed**
   - assessment_status = 'incomplete' if missing scores
   - Still ranked (using available data)
   - Flagged in merit list UI

4. **Merit List Versioning**
   - Multiple lists per scholarship/session
   - Each version independent
   - New generation doesn't delete old versions

5. **Committee Approval**
   - Two-tier approval (pending → final)
   - Only final decisions consume seats
   - Provides governance control

6. **Append-Only Decisions**
   - New decision created for each change
   - Previous decisions marked is_current=false
   - Full history preserved for audit

7. **Waiting List Management**
   - Automatic promotion when seats available
   - Candidates promoted in merit order
   - Notifications sent on promotion

---

**Next Section:** [08-queries-and-communication.md](08-queries-and-communication.md)
