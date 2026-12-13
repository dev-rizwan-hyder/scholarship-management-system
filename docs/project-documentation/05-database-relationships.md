# Part 5: Database Relationships

## Overview

This section documents all entity relationships in the Scholarship Management System, including foreign key constraints, Eloquent relationship methods, cardinality, and delete behavior.

---

## Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    UNIVERSITIES ||--o{ USERS : assigns
    UNIVERSITIES ||--o{ ACADEMIC_SESSIONS : hosts
    UNIVERSITIES ||--o{ SCHOLARSHIPS : publishes
    UNIVERSITIES ||--o{ STUDENT_PROFILES : affiliates
    UNIVERSITIES ||--o{ SCHOLARSHIP_MERIT_LISTS : scopes
    UNIVERSITIES ||--o{ SCHOLARSHIP_BUDGET_ALLOCATIONS : receives
    
    USERS ||--o{ STUDENT_PROFILES : creates
    USERS ||--o{ APPLICATIONS : submits
    USERS ||--o{ TEACHER_STUDENT : assigns
    USERS ||--o{ TEACHER_PANEL : assigns
    USERS ||--o{ TEACHER_STUDENT_MARKS : enters
    USERS ||--o{ INTERVIEW_MARKS : takes
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ STUDENT_QUERIES : submits
    USERS ||--o{ STUDENT_QUERY_REPLIES : sends
    
    SCHOLARSHIPS ||--o{ APPLICATIONS : receives
    SCHOLARSHIPS ||--o{ SCHOLARSHIP_MERIT_LISTS : generates
    SCHOLARSHIPS ||--o{ SCHOLARSHIP_SELECTION_DECISIONS : decides
    
    SCHOLARSHIP_CATEGORIES ||--o{ SCHOLARSHIPS : categorizes
    
    ACADEMIC_SESSIONS ||--o{ SCHOLARSHIPS : binds
    ACADEMIC_SESSIONS ||--o{ STUDENT_PROFILES : aligns
    ACADEMIC_SESSIONS ||--o{ SCHOLARSHIP_MERIT_LISTS : references
    
    APPLICATIONS ||--o{ DOCUMENTS : contains
    APPLICATIONS ||--o{ APPROVED_STUDENTS : records
    APPLICATIONS ||--o{ SCHOLARSHIP_MERIT_ENTRIES : becomes
    APPLICATIONS ||--o{ SCHOLARSHIP_SELECTION_DECISIONS : decides
    
    DOCUMENTS ||--o{ DOCUMENT_HISTORIES : tracks
    
    PANELS ||--o{ TEACHER_PANEL : contains
    PANELS ||--o{ TEACHER_STUDENT : schedules
    PANELS ||--o{ INTERVIEW_MARKS : scores
    
    TEACHER_STUDENT ||--o{ TEACHER_STUDENT_MARKS : enters
    
    SCHOLARSHIP_MERIT_LISTS ||--o{ SCHOLARSHIP_MERIT_ENTRIES : contains
    SCHOLARSHIP_MERIT_LISTS ||--o{ SCHOLARSHIP_SELECTION_AUDITS : audits
    
    SCHOLARSHIP_MERIT_ENTRIES ||--o{ SCHOLARSHIP_SELECTION_DECISIONS : decides
    
    SCHOLARSHIP_BUDGETS ||--o{ SCHOLARSHIP_BUDGET_ALLOCATIONS : allocates
    
    STUDENT_QUERIES ||--o{ STUDENT_QUERY_REPLIES : contains
```

---

## Relationship Documentation by Parent Table

### UNIVERSITIES

**Relationships:**
1. **Has Many Users**
   - FK: users.university_id → universities.id
   - Eloquent: `university()->hasMany(User::class)`
   - Cardinality: 1:N (one university, many users)
   - Delete Behavior: nullOnDelete (users not deleted)
   - Description: Users assigned to university (admin, teachers, students)

2. **Has Many Academic Sessions**
   - FK: academic_sessions.university_id → universities.id
   - Eloquent: `university()->hasMany(AcademicSession::class)`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Academic sessions hosted by university

3. **Has Many Scholarships**
   - FK: scholarships.university_id → universities.id
   - Eloquent: `university()->hasMany(Scholarship::class)`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Scholarships scoped to university (NULL = global)

4. **Has Many Student Profiles**
   - FK: student_profiles.university_id → universities.id
   - Eloquent: `university()->hasMany(StudentProfile::class)`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Students affiliated to university

5. **Has Many Scholarship Budget Allocations**
   - FK: scholarship_budget_allocations.university_id → universities.id
   - Eloquent: `university()->hasMany(ScholarshipBudgetAllocation::class)`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Budget allocations per university

---

### USERS

**Relationships:**
1. **Belongs To University** (Optional)
   - FK: users.university_id → universities.id
   - Eloquent: `user()->belongsTo(University::class)`
   - Cardinality: N:1
   - Delete Behavior: nullOnDelete
   - Description: User affiliated to university (NULL for global admins)

2. **Has One Student Profile**
   - FK: student_profiles.user_id → users.id
   - Eloquent: `user()->hasOne(StudentProfile::class)`
   - Cardinality: 1:1
   - Delete Behavior: cascadeOnDelete
   - Description: Student's academic profile

3. **Has Many Applications**
   - FK: applications.student_id → users.id
   - Eloquent: `user()->hasMany(Application::class, 'student_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Scholarship applications submitted by student

4. **Has Many Interview Marks**
   - FK: interview_marks.student_id → users.id
   - Eloquent: `user()->hasMany(InterviewMark::class, 'student_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Interview scores received by student

5. **Has Many Teacher Panels**
   - FK: teacher_panel.teacher_id → users.id
   - Eloquent: `user()->hasMany(TeacherPanel::class, 'teacher_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Panel assignments for teacher

6. **Has Many Teacher Students**
   - FK: teacher_student.teacher_id → users.id
   - Eloquent: `user()->hasMany(TeacherStudent::class, 'teacher_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Student assignments for teacher

7. **Has Many Teacher Student Marks**
   - FK: teacher_student_marks.teacher_id → users.id
   - Eloquent: `user()->hasMany(TeacherStudentMark::class, 'teacher_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Assessment marks entered by teacher

8. **Has Many Student Marks** (Reverse)
   - FK: teacher_student_marks.student_id → users.id
   - Eloquent: `user()->hasMany(TeacherStudentMark::class, 'student_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Assessment marks received by student

9. **Has Many Student Affiliations** (Reverse)
   - FK: teacher_student.student_id → users.id
   - Eloquent: `user()->hasMany(TeacherStudent::class, 'student_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Teachers assigned to student

10. **Has Many Notifications**
    - Eloquent: `user()->hasMany(Notification::class, 'notifiable_id')`
    - Cardinality: 1:N
    - Description: Portal notifications sent to user (via morphMany)

11. **Has Many Student Queries**
    - FK: student_queries.student_id → users.id
    - Eloquent: `user()->hasMany(StudentQuery::class, 'student_id')`
    - Cardinality: 1:N
    - Delete Behavior: cascadeOnDelete
    - Description: Support queries submitted by student

---

### SCHOLARSHIPS

**Relationships:**
1. **Belongs To Category**
   - FK: scholarships.category_id → scholarship_categories.id
   - Eloquent: `scholarship()->belongsTo(ScholarshipCategory::class, 'category_id')`
   - Cardinality: N:1
   - Delete Behavior: nullOnDelete
   - Description: Scholarship category classification

2. **Belongs To University** (Optional)
   - FK: scholarships.university_id → universities.id
   - Eloquent: `scholarship()->belongsTo(University::class, 'university_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete (university deleted → scholarship deleted)
   - Description: University scoping (NULL = global scholarship)

3. **Belongs To Academic Session** (Optional)
   - FK: scholarships.academic_session_id → academic_sessions.id
   - Eloquent: `scholarship()->belongsTo(AcademicSession::class, 'academic_session_id')`
   - Cardinality: N:1
   - Delete Behavior: nullOnDelete
   - Description: Optional academic session binding

4. **Has Many Applications**
   - FK: applications.scholarship_id → scholarships.id
   - Eloquent: `scholarship()->hasMany(Application::class, 'scholarship_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Applications submitted for scholarship

5. **Has Many Approved Students** (Legacy)
   - FK: approved_students.scholarship_id → scholarships.id
   - Eloquent: `scholarship()->hasMany(ApprovedStudent::class, 'scholarship_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Approved scholarships (Phase 1-2, superseded by selection_decisions)

6. **Has Many Merit Lists**
   - FK: scholarship_merit_lists.scholarship_id → scholarships.id
   - Eloquent: `scholarship()->hasMany(ScholarshipMeritList::class, 'scholarship_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Versioned merit lists for scholarship

7. **Has Many Selection Decisions**
   - FK: scholarship_selection_decisions.scholarship_id → scholarships.id
   - Eloquent: `scholarship()->hasMany(ScholarshipSelectionDecision::class, 'scholarship_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Final selection decisions for scholarship

---

### APPLICATIONS

**Relationships:**
1. **Belongs To Student**
   - FK: applications.student_id → users.id
   - Eloquent: `application()->belongsTo(User::class, 'student_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Student who submitted application

2. **Belongs To Scholarship**
   - FK: applications.scholarship_id → scholarships.id
   - Eloquent: `application()->belongsTo(Scholarship::class, 'scholarship_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Scholarship applied for (unique per student per scholarship)

3. **Has Many Documents**
   - FK: documents.application_id → applications.id
   - Eloquent: `application()->hasMany(Document::class, 'application_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Supporting documents for application

4. **Has One Approved Student** (Legacy)
   - FK: approved_students.application_id → applications.id
   - Eloquent: `application()->hasOne(ApprovedStudent::class, 'application_id')`
   - Cardinality: 1:1
   - Delete Behavior: cascadeOnDelete
   - Description: Approved record (if approved)

5. **Has Many Merit Entries**
   - FK: scholarship_merit_entries.application_id → applications.id
   - Eloquent: `application()->hasMany(ScholarshipMeritEntry::class, 'application_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Entries in merit lists for this application

6. **Has Many Selection Decisions**
   - FK: scholarship_selection_decisions.application_id → applications.id
   - Eloquent: `application()->hasMany(ScholarshipSelectionDecision::class, 'application_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Selection decisions for this application

**Unique Constraint:**
- applications [student_id, scholarship_id] — One application per student per scholarship

---

### DOCUMENTS

**Relationships:**
1. **Belongs To Application**
   - FK: documents.application_id → applications.id
   - Eloquent: `document()->belongsTo(Application::class, 'application_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Application this document supports

2. **Belongs To Reviewer** (Optional)
   - FK: documents.reviewed_by → users.id
   - Eloquent: `document()->belongsTo(User::class, 'reviewed_by')`
   - Cardinality: N:1
   - Delete Behavior: nullOnDelete
   - Description: Admin who verified/rejected document

3. **Has Many Histories**
   - FK: document_histories.document_id → documents.id
   - Eloquent: `document()->hasMany(DocumentHistory::class, 'document_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Audit trail of verification actions

---

### PANELS

**Relationships:**
1. **Has Many Teacher Panels**
   - FK: teacher_panel.panel_id → panels.id
   - Eloquent: `panel()->hasMany(TeacherPanel::class, 'panel_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Teachers assigned to panel (many-to-many through teacher_panel)

2. **Has Many Interview Marks** (Legacy)
   - FK: interview_marks.panel_id → panels.id
   - Eloquent: `panel()->hasMany(InterviewMark::class, 'panel_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Interview scores from panel

---

### TEACHER_PANEL

**Relationships:**
1. **Belongs To Teacher**
   - FK: teacher_panel.teacher_id → users.id
   - Eloquent: `teacherPanel()->belongsTo(User::class, 'teacher_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Teacher assigned to panel

2. **Belongs To Panel**
   - FK: teacher_panel.panel_id → panels.id
   - Eloquent: `teacherPanel()->belongsTo(Panel::class, 'panel_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Panel the teacher is assigned to

**Type:** Pivot/join table (many-to-many between teachers and panels)

**Unique Constraint:**
- teacher_panel [teacher_id, panel_id] — One assignment per teacher per panel

---

### TEACHER_STUDENT

**Relationships:**
1. **Belongs To Teacher**
   - FK: teacher_student.teacher_id → users.id
   - Eloquent: `teacherStudent()->belongsTo(User::class, 'teacher_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Teacher assigned to student

2. **Belongs To Student**
   - FK: teacher_student.student_id → users.id
   - Eloquent: `teacherStudent()->belongsTo(User::class, 'student_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Student assigned to teacher

**Type:** Pivot/join table (many-to-many between teachers and students)

**Unique Constraint:**
- teacher_student [teacher_id, student_id] — One assignment per teacher-student pair

---

### TEACHER_STUDENT_MARKS

**Relationships:**
1. **Belongs To Teacher**
   - FK: teacher_student_marks.teacher_id → users.id
   - Eloquent: `teacherStudentMark()->belongsTo(User::class, 'teacher_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Teacher who entered marks

2. **Belongs To Student**
   - FK: teacher_student_marks.student_id → users.id
   - Eloquent: `teacherStudentMark()->belongsTo(User::class, 'student_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Student being assessed

**Unique Constraint:**
- teacher_student_marks [teacher_id, student_id] — One mark entry per teacher-student pair

---

### SCHOLARSHIP_MERIT_LISTS

**Relationships:**
1. **Belongs To Scholarship**
   - FK: scholarship_merit_lists.scholarship_id → scholarships.id
   - Eloquent: `meritList()->belongsTo(Scholarship::class, 'scholarship_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Scholarship for which merit list generated

2. **Belongs To University** (Optional)
   - FK: scholarship_merit_lists.university_id → universities.id
   - Eloquent: `meritList()->belongsTo(University::class, 'university_id')`
   - Cardinality: N:1
   - Delete Behavior: nullOnDelete
   - Description: Optional university scoping

3. **Belongs To Academic Session** (Optional)
   - FK: scholarship_merit_lists.academic_session_id → academic_sessions.id
   - Eloquent: `meritList()->belongsTo(AcademicSession::class, 'academic_session_id')`
   - Cardinality: N:1
   - Delete Behavior: nullOnDelete
   - Description: Optional academic session reference

4. **Has Many Merit Entries**
   - FK: scholarship_merit_entries.merit_list_id → scholarship_merit_lists.id
   - Eloquent: `meritList()->hasMany(ScholarshipMeritEntry::class, 'merit_list_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Candidate entries in merit list

5. **Has Many Selection Audits**
   - FK: scholarship_selection_audits.merit_list_id → scholarship_merit_lists.id
   - Eloquent: `meritList()->hasMany(ScholarshipSelectionAudit::class, 'merit_list_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Audit trail for merit operations

**Unique Constraint:**
- scholarship_merit_lists [scholarship_id, academic_session_id, version] — One list per scholarship/session/version

---

### SCHOLARSHIP_MERIT_ENTRIES

**Relationships:**
1. **Belongs To Merit List**
   - FK: scholarship_merit_entries.merit_list_id → scholarship_merit_lists.id
   - Eloquent: `meritEntry()->belongsTo(ScholarshipMeritList::class, 'merit_list_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Merit list this entry belongs to

2. **Belongs To Application**
   - FK: scholarship_merit_entries.application_id → applications.id
   - Eloquent: `meritEntry()->belongsTo(Application::class, 'application_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Application for this merit entry

3. **Belongs To Student**
   - FK: scholarship_merit_entries.student_id → users.id
   - Eloquent: `meritEntry()->belongsTo(User::class, 'student_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Student (denormalized for query performance)

4. **Has Many Selection Decisions**
   - FK: scholarship_selection_decisions.merit_entry_id → scholarship_merit_entries.id
   - Eloquent: `meritEntry()->hasMany(ScholarshipSelectionDecision::class, 'merit_entry_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Selection decisions for this entry

**Unique Constraint:**
- scholarship_merit_entries [merit_list_id, application_id] — One entry per list per application

---

### SCHOLARSHIP_SELECTION_DECISIONS

**Relationships:**
1. **Belongs To Merit Entry**
   - FK: scholarship_selection_decisions.merit_entry_id → scholarship_merit_entries.id
   - Eloquent: `decision()->belongsTo(ScholarshipMeritEntry::class, 'merit_entry_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Merit entry for which decision made

2. **Belongs To Application**
   - FK: scholarship_selection_decisions.application_id → applications.id
   - Eloquent: `decision()->belongsTo(Application::class, 'application_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Application for which decision made

3. **Belongs To Scholarship**
   - FK: scholarship_selection_decisions.scholarship_id → scholarships.id
   - Eloquent: `decision()->belongsTo(Scholarship::class, 'scholarship_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Scholarship for which decision made

4. **Belongs To University** (Optional)
   - FK: scholarship_selection_decisions.university_id → universities.id
   - Eloquent: `decision()->belongsTo(University::class, 'university_id')`
   - Cardinality: N:1
   - Delete Behavior: nullOnDelete
   - Description: Optional university scoping

5. **Belongs To User** (Optional)
   - FK: scholarship_selection_decisions.decided_by → users.id
   - Eloquent: `decision()->belongsTo(User::class, 'decided_by')`
   - Cardinality: N:1
   - Delete Behavior: nullOnDelete
   - Description: Admin who made decision

---

### ACADEMIC_SESSIONS

**Relationships:**
1. **Belongs To University**
   - FK: academic_sessions.university_id → universities.id
   - Eloquent: `academicSession()->belongsTo(University::class, 'university_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: University hosting the session

2. **Has Many Scholarships**
   - FK: scholarships.academic_session_id → academic_sessions.id
   - Eloquent: `academicSession()->hasMany(Scholarship::class, 'academic_session_id')`
   - Cardinality: 1:N
   - Delete Behavior: nullOnDelete (scholarship reference cleared)
   - Description: Scholarships linked to this session

3. **Has Many Student Profiles**
   - FK: student_profiles.academic_session_id → academic_sessions.id
   - Eloquent: `academicSession()->hasMany(StudentProfile::class, 'academic_session_id')`
   - Cardinality: 1:N
   - Delete Behavior: nullOnDelete
   - Description: Students affiliated to this session

4. **Has Many Merit Lists**
   - FK: scholarship_merit_lists.academic_session_id → academic_sessions.id
   - Eloquent: `academicSession()->hasMany(ScholarshipMeritList::class, 'academic_session_id')`
   - Cardinality: 1:N
   - Delete Behavior: nullOnDelete
   - Description: Merit lists for this session

---

### SCHOLARSHIP_BUDGETS

**Relationships:**
1. **Has Many Allocations**
   - FK: scholarship_budget_allocations.scholarship_budget_id → scholarship_budgets.id
   - Eloquent: `budget()->hasMany(ScholarshipBudgetAllocation::class, 'scholarship_budget_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: University allocations from this budget

---

### SCHOLARSHIP_BUDGET_ALLOCATIONS

**Relationships:**
1. **Belongs To Budget**
   - FK: scholarship_budget_allocations.scholarship_budget_id → scholarship_budgets.id
   - Eloquent: `allocation()->belongsTo(ScholarshipBudget::class, 'scholarship_budget_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Annual budget for this allocation

2. **Belongs To University**
   - FK: scholarship_budget_allocations.university_id → universities.id
   - Eloquent: `allocation()->belongsTo(University::class, 'university_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: University receiving allocation

**Unique Constraint:**
- scholarship_budget_allocations [scholarship_budget_id, university_id] — One allocation per university per budget

---

### STUDENT_QUERIES

**Relationships:**
1. **Belongs To Student**
   - FK: student_queries.student_id → users.id
   - Eloquent: `query()->belongsTo(User::class, 'student_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Student who submitted query

2. **Has Many Replies**
   - FK: student_query_replies.student_query_id → student_queries.id
   - Eloquent: `query()->hasMany(StudentQueryReply::class, 'student_query_id')`
   - Cardinality: 1:N
   - Delete Behavior: cascadeOnDelete
   - Description: Replies in query thread

---

### STUDENT_QUERY_REPLIES

**Relationships:**
1. **Belongs To Query**
   - FK: student_query_replies.student_query_id → student_queries.id
   - Eloquent: `reply()->belongsTo(StudentQuery::class, 'student_query_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: Query this reply is part of

2. **Belongs To Sender**
   - FK: student_query_replies.sender_id → users.id
   - Eloquent: `reply()->belongsTo(User::class, 'sender_id')`
   - Cardinality: N:1
   - Delete Behavior: cascadeOnDelete
   - Description: User who sent reply (student or admin)

---

## Relationship Summary Matrix

| Parent | Child | Cardinality | Delete | Key |
|--------|-------|-------------|--------|-----|
| universities | users | 1:N | nullOnDelete | university_id |
| universities | academic_sessions | 1:N | cascadeOnDelete | university_id |
| universities | scholarships | 1:N | cascadeOnDelete | university_id |
| universities | student_profiles | 1:N | cascadeOnDelete | university_id |
| universities | scholarship_budget_allocations | 1:N | cascadeOnDelete | university_id |
| users | student_profiles | 1:1 | cascadeOnDelete | user_id |
| users | applications | 1:N | cascadeOnDelete | student_id |
| users | teacher_panels | 1:N | cascadeOnDelete | teacher_id |
| users | teacher_students | 1:N | cascadeOnDelete | teacher_id/student_id |
| users | teacher_student_marks | 1:N | cascadeOnDelete | teacher_id/student_id |
| users | student_queries | 1:N | cascadeOnDelete | student_id |
| scholarships | applications | 1:N | cascadeOnDelete | scholarship_id |
| scholarships | merit_lists | 1:N | cascadeOnDelete | scholarship_id |
| scholarships | selection_decisions | 1:N | cascadeOnDelete | scholarship_id |
| scholarship_categories | scholarships | 1:N | nullOnDelete | category_id |
| academic_sessions | scholarships | 1:N | nullOnDelete | academic_session_id |
| academic_sessions | student_profiles | 1:N | nullOnDelete | academic_session_id |
| academic_sessions | merit_lists | 1:N | nullOnDelete | academic_session_id |
| applications | documents | 1:N | cascadeOnDelete | application_id |
| applications | merit_entries | 1:N | cascadeOnDelete | application_id |
| documents | document_histories | 1:N | cascadeOnDelete | document_id |
| panels | teacher_panels | 1:N | cascadeOnDelete | panel_id |
| scholarship_merit_lists | merit_entries | 1:N | cascadeOnDelete | merit_list_id |
| scholarship_merit_entries | selection_decisions | 1:N | cascadeOnDelete | merit_entry_id |
| scholarship_budgets | budget_allocations | 1:N | cascadeOnDelete | scholarship_budget_id |
| student_queries | query_replies | 1:N | cascadeOnDelete | student_query_id |

---

## Delete Cascade Implications

**When deleted:**
1. **University deleted** → Academic sessions, scholarships, student affiliations deleted; users set to NULL (admin deleted but users preserved)
2. **Scholarship deleted** → Applications, merit lists, selection decisions deleted
3. **Application deleted** → Documents, merit entries, selection decisions deleted
4. **Document deleted** → Document histories deleted
5. **Merit list deleted** → Merit entries, selection audits deleted
6. **Student deleted** → Applications, profiles, queries deleted
7. **User (teacher) deleted** → Panel assignments, student assignments, marks deleted

**Orphaned Records:**
- Budget allocations orphaned if university deleted (but cascaded)
- Notifications remain if user deleted (soft delete not implemented for notifications)

---

## Orphan Prevention via Constraints

The system uses foreign key constraints to prevent orphaned records:
- Cascading deletes propagate when parent deleted
- Null deletes allowed only when relationship is optional
- Unique constraints prevent duplicates (e.g., one application per student per scholarship)

---

**Next Section:** [06-application-workflow.md](06-application-workflow.md)
