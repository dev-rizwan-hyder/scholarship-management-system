# Part 4: Complete Database Dictionary

## Overview

The Scholarship Management System uses 32 database tables organized by functional domain. This section documents every table, column, constraint, and index with complete precision.

---

## Table 1: users

**Purpose:** Store user accounts for all roles (admin, university_admin, teacher, student)

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | User ID |
| name | varchar(100) | YES | - | NULL | User full name |
| email | varchar(100) | YES | UNIQUE | NULL | Email address |
| password | varchar(255) | YES | - | NULL | Bcrypt hashed password |
| role | enum('admin','university_admin','teacher','student') | YES | - | NULL | User role |
| university_id | bigint unsigned | YES | FOREIGN KEY | NULL | Reference to universities.id |
| is_active | tinyint(1) | NO | - | 1 | Account active flag (0=inactive, 1=active) |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: university_id → universities.id (nullOnDelete)
- INDEX: university_id

**Constraints:**
- UNIQUE: email
- FOREIGN KEY: users_university_fk

**Notes:**
- Timestamps (created_at, updated_at) not stored; uses hardcoded values
- No remember_token column (not using "remember me" feature)
- Role enum allows NULL (can represent system accounts)
- is_active triggers immediate logout on false

---

## Table 2: student_profiles

**Purpose:** Store academic and demographic information for students

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Profile ID |
| user_id | integer | YES | - | NULL | Reference to users.id (implicit relationship) |
| cgpa | decimal(3,2) | YES | - | NULL | Cumulative GPA (0.00-4.00) |
| academic_percentage | decimal(6,2) | YES | - | NULL | Academic score percentage (0-100) |
| semester | integer | YES | - | NULL | Current semester number |
| age | integer | YES | - | NULL | Student age |
| father_income | integer | YES | - | NULL | Family yearly income (in selected currency) |
| university_id | bigint unsigned | YES | FOREIGN KEY | NULL | Reference to universities.id |
| academic_session_id | bigint unsigned | YES | FOREIGN KEY | NULL | Reference to academic_sessions.id |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: university_id → universities.id
- FOREIGN KEY: academic_session_id → academic_sessions.id

**Notes:**
- One profile per student (implicit one-to-one with users)
- All fields optional; profile complete only when all filled
- academic_percentage added in Phase 4 for merit calculation
- university_id and academic_session_id added in Phase 2 for university scoping

---

## Table 3: scholarships

**Purpose:** Define scholarship offerings with eligibility criteria and financial details

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Scholarship ID |
| scholarship_code | varchar(50) | YES | UNIQUE | NULL | Unique scholarship code |
| name | varchar(100) | YES | - | NULL | Scholarship name |
| description | text | YES | - | NULL | Detailed description |
| category_id | integer unsigned | YES | FOREIGN KEY | NULL | Reference to scholarship_categories.id |
| university_id | bigint unsigned | YES | FOREIGN KEY | NULL | Reference to universities.id (NULL = global) |
| academic_session_id | bigint unsigned | YES | FOREIGN KEY | NULL | Reference to academic_sessions.id |
| scholarship_type | varchar(100) | YES | - | NULL | Type of scholarship (e.g., merit-based, need-based) |
| scholarship_amount | decimal(12,2) | YES | - | NULL | Total award amount |
| funding_type | enum('full','partial') | YES | - | NULL | Full vs partial funding |
| tuition_coverage | decimal(5,2) | YES | - | NULL | Tuition coverage percentage |
| monthly_stipend | decimal(10,2) | YES | - | NULL | Monthly stipend amount |
| duration | integer | YES | - | NULL | Duration in years/semesters |
| available_seats | integer | YES | - | NULL | Number of seats (NULL = unlimited) |
| academic_weight | unsignedTinyInteger | NO | - | 60 | Academic score weight (default 60%) |
| interview_weight | unsignedTinyInteger | NO | - | 40 | Interview score weight (default 40%) |
| academic_scoring_method | varchar(30) | NO | - | 'cgpa_linear' | Scoring method (cgpa_linear, percentage) |
| cgpa_scale_max | decimal(4,2) | NO | - | 4.00 | Maximum CGPA scale |
| interview_max_per_question | unsignedSmallInteger | NO | - | 100 | Maximum marks per interview question |
| tie_breaking_method | varchar(40) | NO | - | 'academic_then_interview' | Method for breaking ties |
| min_cgpa | decimal(3,2) | YES | - | NULL | Minimum required CGPA |
| max_income | integer | YES | - | NULL | Maximum family income threshold |
| min_semester | integer | YES | - | NULL | Minimum required semester |
| max_age | integer | YES | - | NULL | Maximum age requirement |
| application_opening_date | date | YES | - | NULL | Application opens on date |
| application_closing_date | date | YES | - | NULL | Application closes on date |
| status | enum('draft','published','unpublished','archived') | NO | - | 'draft' | Scholarship status |
| required_documents | json | YES | - | NULL | Required document types (JSON array) |
| eligibility_strict | boolean | NO | - | true | Enforce eligibility strictly or warn |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: category_id → scholarship_categories.id (nullOnDelete)
- FOREIGN KEY: university_id → universities.id
- FOREIGN KEY: academic_session_id → academic_sessions.id
- INDEX: status
- INDEX: funding_type
- INDEX: application_closing_date

**Notes:**
- Phase 2 added category_id, university_id, scholarship_type, etc.
- Phase 4 added merit settings (academic_weight, interview_weight, etc.)
- No timestamps (created_at/updated_at not tracked)
- Status defaults to draft (must be published for visibility)

---

## Table 4: scholarship_categories

**Purpose:** Categorize scholarships for browsing and filtering

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | unsignedInteger | NO | PRIMARY KEY | Auto-increment | Category ID |
| name | varchar(100) | NO | - | - | Category name (required) |
| slug | varchar(120) | YES | UNIQUE | NULL | URL-friendly slug |
| description | text | YES | - | NULL | Category description |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE: slug

---

## Table 5: applications

**Purpose:** Store scholarship applications submitted by students

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Application ID |
| student_id | integer | YES | FOREIGN KEY | NULL | Reference to users.id |
| scholarship_id | integer | YES | FOREIGN KEY | NULL | Reference to scholarships.id |
| status | enum('Pending','Approved','Rejected') | YES | - | 'Pending' | Application status |
| rejection_reason | text | YES | - | NULL | Reason for rejection (if rejected) |
| payslip | varchar(255) | YES | - | NULL | Payslip file path (legacy) |
| marksheet | varchar(255) | YES | - | NULL | Marksheet file path (legacy) |
| withdrawn | boolean | YES | - | NULL | Whether application withdrawn |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: student_id → users.id (cascadeOnDelete)
- FOREIGN KEY: scholarship_id → scholarships.id (cascadeOnDelete)
- UNIQUE CONSTRAINT: [student_id, scholarship_id] — One application per student per scholarship
- INDEX: scholarship_id

**Notes:**
- Unique constraint prevents duplicate applications
- rejection_reason populated when status = Rejected
- withdrawn column added in Phase 5
- payslip, marksheet are legacy (documents now in documents table)

---

## Table 6: documents

**Purpose:** Store application supporting documents with verification tracking

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Document ID |
| application_id | integer | YES | FOREIGN KEY | NULL | Reference to applications.id |
| doc_type | varchar(50) | YES | - | NULL | Document type (transcript, payslip, etc.) |
| file_path | varchar(255) | YES | - | NULL | Path to stored file in storage/app |
| status | varchar(20) | NO | - | 'pending' | Document status (pending, verified, rejected) |
| reviewed_by | integer | YES | FOREIGN KEY | NULL | User ID who reviewed document |
| reviewed_at | timestamp | YES | - | NULL | Timestamp of review |
| rejection_reason | varchar(500) | YES | - | NULL | Reason for rejection (if rejected) |
| updated_at | timestamp | YES | - | NULL | Last update timestamp |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: application_id → applications.id (cascadeOnDelete)
- FOREIGN KEY: reviewed_by → users.id (nullOnDelete)
- INDEX: status

**Notes:**
- Verification fields (status, reviewed_by, reviewed_at, rejection_reason) added in Phase 5
- File stored in storage/app/documents/{applicationId}/{documentId}
- updated_at added in Phase 5 (tracking changes)

---

## Table 7: document_histories

**Purpose:** Audit trail for document verification actions

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | History ID |
| document_id | integer | NO | FOREIGN KEY | - | Reference to documents.id |
| action | varchar(30) | NO | - | - | Action type (verify, reject, replace) |
| actor_id | integer | YES | FOREIGN KEY | NULL | User who performed action |
| old_file_path | varchar(255) | YES | - | NULL | Previous file path (if replaced) |
| new_file_path | varchar(255) | YES | - | NULL | New file path (if replaced) |
| old_doc_type | varchar(50) | YES | - | NULL | Previous document type |
| new_doc_type | varchar(50) | YES | - | NULL | New document type |
| reason | text | YES | - | NULL | Reason for action |
| created_at | timestamp | NO | - | Current | Timestamp of action |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: document_id → documents.id
- FOREIGN KEY: actor_id → users.id
- INDEX: document_id
- INDEX: actor_id

---

## Table 8: approved_students

**Purpose:** Final approved scholarships (legacy; superseded by scholarship_selection_decisions)

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Record ID |
| application_id | integer | NO | FOREIGN KEY | - | Reference to applications.id |
| student_id | integer | NO | FOREIGN KEY | - | Reference to users.id |
| scholarship_id | integer | NO | FOREIGN KEY | - | Reference to scholarships.id |
| approved_at | timestamp | NO | - | Current | Timestamp of approval |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: application_id → applications.id
- FOREIGN KEY: student_id → users.id
- FOREIGN KEY: scholarship_id → scholarships.id
- INDEX: application_id, student_id, scholarship_id

**Notes:**
- Legacy table from Phase 1-2 (superseded by scholarship_selection_decisions in Phase 4)
- May be deprecated in future versions
- Kept for backward compatibility

---

## Table 9: panels

**Purpose:** Interview panels with scheduling information

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Panel ID |
| panel_name | varchar(50) | YES | - | NULL | Panel name/identifier |
| panel_date | date | YES | - | NULL | Date of panel (added in Phase 5) |
| panel_start | time | NO | - | - | Panel start time |
| panel_end | time | NO | - | - | Panel end time |

**Indexes:**
- PRIMARY KEY: id

**Notes:**
- panel_date added in Phase 5 for scheduling
- Times stored as TIME type (HH:MM:SS)

---

## Table 10: teacher_panel

**Purpose:** Join table linking teachers to interview panels

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Record ID |
| teacher_id | integer | NO | FOREIGN KEY | - | Reference to users.id |
| panel_id | integer | NO | FOREIGN KEY | - | Reference to panels.id |
| created_at | timestamp | NO | - | Current | Timestamp of assignment |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE CONSTRAINT: [teacher_id, panel_id]
- INDEX: teacher_id

**Notes:**
- Prevents duplicate teacher assignments to same panel

---

## Table 11: teacher_student

**Purpose:** Join table linking teachers to students for assessment

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Record ID |
| teacher_id | integer | NO | FOREIGN KEY | - | Reference to users.id |
| student_id | integer | NO | FOREIGN KEY | - | Reference to users.id |
| assigned_at | datetime | YES | - | Current | Timestamp of assignment |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE CONSTRAINT: [teacher_id, student_id]
- FOREIGN KEY: teacher_id → users.id (cascadeOnDelete)
- FOREIGN KEY: student_id → users.id (cascadeOnDelete)
- INDEX: student_id

---

## Table 12: teacher_student_marks

**Purpose:** Store assessment marks given by teachers to students

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Mark ID |
| teacher_id | integer | NO | FOREIGN KEY | - | Reference to users.id |
| student_id | integer | NO | FOREIGN KEY | - | Reference to users.id |
| q1 | integer | YES | - | 0 | Question 1 score |
| q2 | integer | YES | - | 0 | Question 2 score |
| q3 | integer | YES | - | 0 | Question 3 score |
| total | integer | YES | - | 0 | Total marks (Q1+Q2+Q3) |
| created_at | datetime | YES | - | NULL | Creation timestamp |
| updated_at | datetime | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE CONSTRAINT: [teacher_id, student_id]

**Notes:**
- Marks are integers (0-100 typical range)
- total auto-calculated as Q1+Q2+Q3
- Timestamps tracked for audit

---

## Table 13: interview_marks

**Purpose:** Legacy interview scores (may be superseded)

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Record ID |
| student_id | integer | YES | FOREIGN KEY | NULL | Reference to users.id |
| panel_id | integer | YES | FOREIGN KEY | NULL | Reference to panels.id |
| marks | integer | YES | - | NULL | Interview marks |

**Indexes:**
- PRIMARY KEY: id

**Notes:**
- Legacy from Phase 1-2
- May be replaced by teacher_student_marks and merit system

---

## Table 14: scholarship_merit_lists

**Purpose:** Versioned merit lists for scholarship candidate ranking

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Merit list ID |
| scholarship_id | integer | NO | FOREIGN KEY | - | Reference to scholarships.id |
| university_id | bigint unsigned | YES | FOREIGN KEY | NULL | Reference to universities.id (optional) |
| academic_session_id | bigint unsigned | YES | FOREIGN KEY | NULL | Reference to academic_sessions.id |
| version | unsignedSmallInteger | NO | - | 1 | Merit list version number |
| academic_weight | unsignedTinyInteger | NO | - | - | Academic score weight (%) |
| interview_weight | unsignedTinyInteger | NO | - | - | Interview score weight (%) |
| scoring_configuration_snapshot | json | YES | - | NULL | Snapshot of scoring config |
| status | varchar(20) | NO | - | 'generated' | Status (generated, under_review, approved, published) |
| total_candidates | unsignedInteger | NO | - | 0 | Total candidate count |
| ranked_candidates | unsignedInteger | NO | - | 0 | Number of ranked candidates |
| generated_by | integer | YES | FOREIGN KEY | NULL | Admin user who generated |
| generated_at | timestamp | YES | - | NULL | Generation timestamp |
| approved_by | integer | YES | FOREIGN KEY | NULL | Admin user who approved |
| approved_at | timestamp | YES | - | NULL | Approval timestamp |
| published_by | integer | YES | FOREIGN KEY | NULL | Admin user who published |
| published_at | timestamp | YES | - | NULL | Publication timestamp |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE CONSTRAINT: [scholarship_id, academic_session_id, version]
- FOREIGN KEY: scholarship_id → scholarships.id (cascadeOnDelete)
- FOREIGN KEY: university_id → universities.id (nullOnDelete)
- FOREIGN KEY: academic_session_id → academic_sessions.id (nullOnDelete)
- FOREIGN KEY: generated_by, approved_by, published_by → users.id (nullOnDelete)
- INDEX: [scholarship_id, status]
- INDEX: university_id

**Notes:**
- Versioning allows multiple merit lists per scholarship
- Status transitions: generated → under_review → approved → published
- Snapshot preserves configuration at generation time

---

## Table 15: scholarship_merit_entries

**Purpose:** Individual candidate entries in merit lists with scores and rankings

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Entry ID |
| merit_list_id | bigint unsigned | NO | FOREIGN KEY | - | Reference to scholarship_merit_lists.id |
| application_id | integer | NO | FOREIGN KEY | - | Reference to applications.id |
| student_id | integer | NO | FOREIGN KEY | - | Reference to users.id |
| academic_percentage | decimal(6,2) | YES | - | NULL | Academic score (0-100) |
| interview_percentage | decimal(6,2) | YES | - | NULL | Interview score (0-100) |
| academic_contribution | decimal(6,2) | YES | - | NULL | Academic contribution to final score |
| interview_contribution | decimal(6,2) | YES | - | NULL | Interview contribution to final score |
| final_merit_score | decimal(6,2) | YES | - | NULL | Final merit score (academic + interview) |
| merit_rank | unsignedInteger | YES | - | NULL | Ranking position |
| tie_group | varchar(80) | YES | - | NULL | Tie-breaking group identifier |
| assessment_status | varchar(20) | NO | - | 'incomplete' | Status (complete, incomplete) |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE CONSTRAINT: [merit_list_id, application_id]
- FOREIGN KEY: merit_list_id → scholarship_merit_lists.id (cascadeOnDelete)
- FOREIGN KEY: application_id → applications.id (cascadeOnDelete)
- FOREIGN KEY: student_id → users.id (cascadeOnDelete)
- INDEX: [merit_list_id, merit_rank]

---

## Table 16: scholarship_selection_decisions

**Purpose:** Append-only history of final selection decisions (Phase 4)

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Decision ID |
| merit_entry_id | bigint unsigned | NO | FOREIGN KEY | - | Reference to scholarship_merit_entries.id |
| application_id | integer | NO | FOREIGN KEY | - | Reference to applications.id |
| scholarship_id | integer | NO | FOREIGN KEY | - | Reference to scholarships.id |
| university_id | bigint unsigned | YES | FOREIGN KEY | NULL | Reference to universities.id |
| decision | varchar(20) | NO | - | - | Decision type (selected, waiting_list, not_selected, disqualified) |
| decision_reason | text | YES | - | NULL | Reason for decision |
| decided_by | integer | YES | FOREIGN KEY | NULL | User who decided |
| decided_at | timestamp | YES | - | NULL | Decision timestamp |
| committee_approval_status | varchar(20) | NO | - | 'pending' | Status (pending, final) |
| is_current | boolean | NO | - | true | Whether this is latest decision |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: merit_entry_id → scholarship_merit_entries.id (cascadeOnDelete)
- FOREIGN KEY: application_id, scholarship_id, university_id, decided_by → respective tables
- INDEX: decision
- INDEX: committee_approval_status
- INDEX: is_current
- INDEX: [scholarship_id, decision, committee_approval_status, is_current] (seat allocation query)

**Notes:**
- Append-only design preserves decision history
- is_current = true only for latest decision
- committee_approval_status = 'final' decisions consume seats
- decision_reason required for disqualifications

---

## Table 17: scholarship_selection_audits

**Purpose:** Audit trail for selection decisions and merit operations

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Audit ID |
| merit_list_id | bigint unsigned | YES | FOREIGN KEY | NULL | Reference to scholarship_merit_lists.id |
| action | varchar(100) | NO | - | - | Action type (generate, approve, publish, decision) |
| actor_id | integer | YES | FOREIGN KEY | NULL | User who performed action |
| metadata | json | YES | - | NULL | Additional context (JSON) |
| created_at | timestamp | NO | - | Current | Action timestamp |

**Indexes:**
- PRIMARY KEY: id

---

## Table 18: universities

**Purpose:** Store university/organizational information

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | University ID |
| name | varchar(200) | NO | - | - | University name (required) |
| code | varchar(50) | NO | UNIQUE | - | Unique university code |
| logo | varchar(255) | YES | - | NULL | Logo file path |
| type | enum('public','private') | NO | - | 'public' | University type |
| description | text | YES | - | NULL | Detailed description |
| website | varchar(255) | YES | - | NULL | Website URL |
| email | varchar(255) | YES | - | NULL | Contact email |
| phone | varchar(50) | YES | - | NULL | Contact phone |
| country | varchar(100) | YES | - | NULL | Country |
| province | varchar(100) | YES | - | NULL | Province/state |
| city | varchar(100) | YES | - | NULL | City |
| address | text | YES | - | NULL | Full address |
| established_year | year | YES | - | NULL | Founding year |
| accreditation | varchar(255) | YES | - | NULL | Accreditation info |
| status | enum('active','inactive') | NO | - | 'active' | University status |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE: code
- INDEX: status
- INDEX: type

---

## Table 19: academic_sessions

**Purpose:** Store academic years and application periods per university

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Session ID |
| university_id | bigint unsigned | NO | FOREIGN KEY | - | Reference to universities.id |
| name | varchar(150) | NO | - | - | Session name |
| academic_year | varchar(50) | YES | - | NULL | Academic year (e.g., "2024-2025") |
| start_date | date | YES | - | NULL | Session start date |
| end_date | date | YES | - | NULL | Session end date |
| application_status | enum('open','closed') | NO | - | 'closed' | Application status |
| session_status | enum('draft','upcoming','active','completed','archived') | NO | - | 'upcoming' | Session lifecycle status |
| application_open_date | date | YES | - | NULL | Application opens |
| application_close_date | date | YES | - | NULL | Application closes |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: university_id → universities.id (cascadeOnDelete)
- INDEX: university_id
- INDEX: session_status
- INDEX: application_status

**Notes:**
- application_open_date and application_close_date added in Phase 5
- session_status added in Phase 5

---

## Table 20: notifications

**Purpose:** Portal notifications for all users (Laravel notifications table)

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | char(36) | NO | PRIMARY KEY | - | UUID identifier |
| type | varchar(255) | NO | - | - | Notification class name |
| notifiable_type | varchar(255) | NO | - | - | Notifiable model class |
| notifiable_id | bigint unsigned | NO | - | - | Notifiable model ID |
| data | longtext | NO | - | - | Notification data (JSON) |
| dedupe_key | varchar(191) | YES | UNIQUE (composite) | NULL | Deduplication key |
| read_at | timestamp | YES | - | NULL | Read timestamp (NULL = unread) |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE CONSTRAINT: [notifiable_type, notifiable_id, dedupe_key]
- INDEX: [notifiable_type, notifiable_id, read_at] (unread count query)

---

## Table 21: communication_audits

**Purpose:** Comprehensive audit trail for all system actions

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | integer | NO | PRIMARY KEY | Auto-increment | Audit ID |
| actor_id | integer | YES | FOREIGN KEY | NULL | User who performed action |
| recipient_id | integer | YES | FOREIGN KEY | NULL | Affected user (if applicable) |
| action | varchar(60) | NO | - | - | Action type (application_approved, document_verified, etc.) |
| subject_type | varchar(60) | YES | - | NULL | Entity type (Application, Document, etc.) |
| subject_id | integer | YES | - | NULL | Entity ID |
| university_id | integer | YES | - | NULL | University scope |
| metadata | text | YES | - | NULL | Additional context (JSON) |
| created_at | timestamp | NO | - | Current | Action timestamp |

**Indexes:**
- PRIMARY KEY: id
- INDEX: action
- INDEX: [subject_type, subject_id]
- INDEX: actor_id
- INDEX: recipient_id

---

## Table 22: student_queries

**Purpose:** Student support query tickets

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Query ID |
| student_id | integer | NO | FOREIGN KEY | - | Reference to users.id |
| subject | varchar(150) | NO | - | - | Query subject |
| status | enum('open','replied','resolved') | NO | - | 'open' | Query status |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: student_id → users.id (cascadeOnDelete)
- INDEX: [student_id, status]
- INDEX: status

---

## Table 23: student_query_replies

**Purpose:** Replies in query threads

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Reply ID |
| student_query_id | bigint unsigned | NO | FOREIGN KEY | - | Reference to student_queries.id |
| sender_id | integer | NO | FOREIGN KEY | - | Reference to users.id (sender) |
| message | longtext | NO | - | - | Reply text |
| created_at | timestamp | YES | - | NULL | Timestamp |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: student_query_id → student_queries.id (cascadeOnDelete)
- FOREIGN KEY: sender_id → users.id (cascadeOnDelete)
- INDEX: student_query_id

---

## Table 24: scholarship_budgets

**Purpose:** Annual scholarship budgets

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Budget ID |
| academic_year | varchar(20) | NO | UNIQUE | - | Academic year (e.g., "2024-2025") |
| total_amount | decimal(15,2) | NO | - | - | Total budget amount |
| currency | varchar(3) | NO | - | 'PKR' | Currency code |
| description | text | YES | - | NULL | Budget description |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE: academic_year

---

## Table 25: scholarship_budget_allocations

**Purpose:** University-wise budget allocations

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Allocation ID |
| scholarship_budget_id | bigint unsigned | NO | FOREIGN KEY | - | Reference to scholarship_budgets.id |
| university_id | bigint unsigned | NO | FOREIGN KEY | - | Reference to universities.id |
| allocated_amount | decimal(15,2) | NO | - | - | Amount allocated to university |
| description | text | YES | - | NULL | Allocation description |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- FOREIGN KEY: scholarship_budget_id → scholarship_budgets.id (cascadeOnDelete)
- FOREIGN KEY: university_id → universities.id (cascadeOnDelete)
- UNIQUE CONSTRAINT: [scholarship_budget_id, university_id]

---

## Table 26: password_reset_tokens

**Purpose:** Password reset links for email-based reset

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| email | varchar(255) | NO | PRIMARY KEY | - | Email address |
| token | varchar(255) | NO | - | - | Reset token (hashed) |
| created_at | timestamp | YES | - | NULL | Creation timestamp |

**Indexes:**
- PRIMARY KEY: email

**Notes:**
- Tokens expire after 60 minutes (checked at reset)
- One token per email at a time

---

## Table 27: personal_access_tokens

**Purpose:** Sanctum API authentication tokens

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Token ID |
| tokenable_type | varchar(255) | NO | - | - | Model type (usually User) |
| tokenable_id | bigint unsigned | NO | - | - | Model ID (user ID) |
| name | varchar(255) | NO | - | - | Token name |
| token | varchar(80) | NO | UNIQUE | - | Token value (hashed) |
| abilities | json | YES | - | NULL | Token abilities/scopes |
| last_used_at | timestamp | YES | - | NULL | Last use timestamp |
| expires_at | timestamp | YES | - | NULL | Expiration timestamp (if set) |
| created_at | timestamp | YES | - | NULL | Creation timestamp |
| updated_at | timestamp | YES | - | NULL | Update timestamp |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE: token
- INDEX: [tokenable_type, tokenable_id]

---

## Table 28: cache

**Purpose:** Database cache store

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| key | varchar(255) | NO | PRIMARY KEY | - | Cache key |
| value | longtext | NO | - | - | Cached value |
| expiration | int | NO | - | - | Expiration timestamp |

**Indexes:**
- PRIMARY KEY: key

---

## Table 29: jobs

**Purpose:** Queued job records

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Job ID |
| queue | varchar(255) | NO | - | 'default' | Queue name |
| payload | longtext | NO | - | - | Job data (JSON) |
| attempts | unsignedTinyInteger | NO | - | 0 | Number of attempts |
| reserved_at | int unsigned | YES | - | NULL | Reserved timestamp |
| available_at | int unsigned | NO | - | - | Available timestamp |
| created_at | int unsigned | NO | - | - | Creation timestamp |

**Indexes:**
- PRIMARY KEY: id
- INDEX: queue
- INDEX: reserved_at
- INDEX: available_at

---

## Table 30: failed_jobs

**Purpose:** Failed job records

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | bigint unsigned | NO | PRIMARY KEY | Auto-increment | Record ID |
| uuid | varchar(255) | NO | UNIQUE | - | Unique identifier |
| connection | text | NO | - | - | Queue connection |
| queue | varchar(255) | NO | - | - | Queue name |
| payload | longtext | NO | - | - | Job data (JSON) |
| exception | longtext | NO | - | - | Exception message |
| failed_at | timestamp | NO | - | Current | Failure timestamp |

**Indexes:**
- PRIMARY KEY: id
- UNIQUE: uuid

---

## Table 31: sessions

**Purpose:** User session storage

| Column | Type | Nullable | Key/Constraint | Default | Description |
|--------|------|----------|----------------|---------|-------------|
| id | varchar(255) | NO | PRIMARY KEY | - | Session ID |
| user_id | bigint unsigned | YES | - | NULL | User ID (if authenticated) |
| ip_address | varchar(45) | YES | - | NULL | IP address |
| user_agent | text | YES | - | NULL | User agent string |
| payload | longtext | NO | - | - | Session data (serialized) |
| last_activity | int | NO | - | - | Last activity timestamp |

**Indexes:**
- PRIMARY KEY: id
- INDEX: user_id
- INDEX: last_activity

**Notes:**
- Session lifetime: 120 minutes of inactivity

---

## Summary of All Tables

| # | Table Name | Rows | Purpose |
|---|------------|------|---------|
| 1 | users | ★ | User accounts (admin, teacher, student) |
| 2 | student_profiles | ★ | Student academic and demographic data |
| 3 | scholarships | ★ | Scholarship offerings and criteria |
| 4 | scholarship_categories | ★ | Scholarship classification |
| 5 | applications | ★ | Student scholarship applications |
| 6 | documents | ★ | Application supporting documents |
| 7 | document_histories | ★ | Document verification audit trail |
| 8 | approved_students | ★ | Approved scholarships (legacy) |
| 9 | panels | ★ | Interview panels |
| 10 | teacher_panel | ★ | Teacher-panel join table |
| 11 | teacher_student | ★ | Teacher-student assignment join |
| 12 | teacher_student_marks | ★ | Teacher assessment marks |
| 13 | interview_marks | ★ | Interview scores (legacy) |
| 14 | scholarship_merit_lists | ★ | Versioned merit lists |
| 15 | scholarship_merit_entries | ★ | Merit list candidate entries |
| 16 | scholarship_selection_decisions | ★ | Final selection decisions (append-only) |
| 17 | scholarship_selection_audits | ★ | Selection audit trail |
| 18 | universities | ★ | University/organizational units |
| 19 | academic_sessions | ★ | Academic years and periods |
| 20 | notifications | ★ | Portal notifications |
| 21 | communication_audits | ★ | Comprehensive action audit log |
| 22 | student_queries | ★ | Student support tickets |
| 23 | student_query_replies | ★ | Query thread replies |
| 24 | scholarship_budgets | ★ | Annual budgets |
| 25 | scholarship_budget_allocations | ★ | University allocations |
| 26 | password_reset_tokens | ★ | Password reset links |
| 27 | personal_access_tokens | ★ | Sanctum API tokens |
| 28 | cache | ★ | Cache storage |
| 29 | jobs | ★ | Queued jobs |
| 30 | failed_jobs | ★ | Failed jobs |
| 31 | sessions | ★ | User sessions |
| 32 | (messages) | — | Dropped in Phase 5 |

**Legend:** ★ = Active and in use

---

**Next Section:** [05-database-relationships.md](05-database-relationships.md)
