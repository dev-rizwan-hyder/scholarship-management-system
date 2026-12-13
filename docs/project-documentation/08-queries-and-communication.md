# Part 8: Student Queries and Communication System

## Student Support Query System

### Overview

The Student Queries system provides a support ticket mechanism for students to ask scholarship-related questions and receive responses from administrators.

**Key Features:**
- Student-initiated queries with subject and message
- Threaded conversation system (query + replies)
- Status tracking (open, replied, resolved)
- Super Admin only access (university admins excluded)
- Email notifications on replies
- Full conversation history preserved

### Query Submission

**Actor:** Student  
**Route:** `POST /student/queries`

**Input:**
- subject (string, 1-150 characters, required)
- message (text, required)

**Process:**
1. Validate inputs
2. Create StudentQuery record
   - student_id = current_user
   - subject = provided subject
   - status = 'open'
   - created_at = now()
3. Create StudentQueryReply record
   - student_query_id = query ID
   - sender_id = current_user (student)
   - message = provided message
   - created_at = now()
4. Send notification to student: "Query submitted"
5. Notify Super Admin: New query received

**Validation:**
- Subject 1-150 chars
- Message required, not empty
- Student authenticated and is_active=true

---

### Admin Query View & Response

**Actor:** Super Admin ONLY (not university admin)  
**Routes:**
- `GET /admin/queries` — List all queries (paginated)
- `GET /admin/queries/{id}` — View full thread
- `POST /admin/queries/{id}/reply` — Send response

**Admin Query List:**
- Display all queries from all students
- Filter by: status (open, replied, resolved)
- Sort by: created_at DESC (newest first)
- Status badge: color-coded (open=red, replied=yellow, resolved=green)

**Query Details:**
- Show full thread history
- Thread format: Chronological order of all replies
- Student messages shown left; admin replies shown right (chat-like)
- Thread locked if status='resolved' (can reopen)

### Admin Reply Process

**Route:** `POST /admin/queries/{id}/reply`

**Input:**
- message (text, required)

**Process:**
1. Validate admin authenticated with role='admin'
2. Create StudentQueryReply record
   - student_query_id = query ID
   - sender_id = current_admin
   - message = provided message
   - created_at = now()
3. Update StudentQuery status = 'replied' (if currently 'open')
4. Send email to student: "Query response received"
5. Create portal notification to student
6. Log communication audit entry

**Output:**
- Reply added to thread
- Student notified
- Status updated to 'replied'

---

### Query Status Management

**Admin Status Controls:**

**Route:** `POST /admin/queries/{id}/resolve`
**Process:**
1. Update StudentQuery status = 'resolved'
2. Record resolution timestamp
3. Send notification to student: "Your query has been resolved"
4. Log audit entry

**Route:** `POST /admin/queries/{id}/reopen`
**Process:**
1. If status = 'resolved': Update status = 'open'
2. Send notification to student: "Query reopened"
3. Log audit entry

**Status Transitions:**
```
open → replied (after admin first response)
     → resolved (admin mark resolved)
     ↓ (can reopen)
     open (reopened by admin or student)
```

---

### Student Query Interaction

**Student View:**
- `GET /student/queries` — List own queries only
- `GET /student/queries/{id}` — View own query thread
- `POST /student/queries/{id}/reply` — Add follow-up message
- Cannot view other students' queries

**Student Follow-up:**
- Student can add replies to own query thread
- Replies visible to admin immediately
- Student notified if admin replies
- Cannot reopen resolved query (admin-only action)

---

## Communication Audit System

### Overview

Comprehensive audit trail logging all significant system actions for security, compliance, and troubleshooting.

### Audit Entry Creation

**Triggered by:**
- Application approval/rejection
- Document verification/rejection
- Merit list generation/approval/publication
- Selection decisions (selected, waiting list, disqualified)
- Query submission/response
- Account deactivation

**Logged Information:**
```
actor_id (who performed action)
recipient_id (affected user, if applicable)
action (action_type, e.g., 'application_approved')
subject_type (entity type, e.g., 'Application')
subject_id (entity ID)
university_id (scope, if applicable)
metadata (additional context, JSON)
created_at (timestamp)
```

### Audit Log Viewing

**Actor:** Super Admin only  
**Route:** `GET /admin/communication-audits`

**Features:**
- List all audit entries (paginated)
- Filter by: action, actor_id, timestamp range
- Search by: subject_id
- Sort by: created_at DESC

**Audit Log Display:**
```
│ Timestamp | Actor | Recipient | Action | Subject | University │
├───────────┼───────┼───────────┼────────┼─────────┼────────────┤
│ 2024-12-15│ Admin │ Student   │ applica│ App#123 │ Univ A     │
│           │       │           │tion_   │         │            │
│           │       │           │approved│         │            │
└───────────┴───────┴───────────┴────────┴─────────┴────────────┘
```

**Metadata Field (JSON):**
```json
{
  "scholarship_name": "Merit Scholarship A",
  "approval_reason": "Meets all criteria",
  "document_count": 5,
  "merit_score": 87.5
}
```

### Use Cases

1. **Security Investigation:** Track who made decisions on sensitive applications
2. **Compliance:** Prove actions taken for regulatory requirements
3. **Troubleshooting:** Understand decision history for specific student
4. **Audit Trail:** Complete record for financial reconciliation

---

## Notification Delivery

### Portal Notifications vs. Email

**Portal Notifications:**
- Stored in `notifications` table
- Visible in `/notifications` page
- In-system only (no external delivery)
- Deduped via dedupe_key to prevent duplicates
- read_at tracks read status

**Email Notifications:**
- Sent via configured SMTP/mailer
- Delivered to user email address
- Queued asynchronously in jobs table
- Deduped by NotificationService to prevent spam
- May fail and be logged in failed_jobs table

### Notification Events

**Application Events:**
- Application submitted → Email + Portal notification
- Application approved → Email + Portal notification
- Application rejected → Email + Portal notification

**Document Events:**
- Document verified → Email + Portal notification
- Document rejected → Email + Portal notification

**Merit Events:**
- Merit list generated → Email + Portal notification to admins
- Merit results published → Email + Portal notification to all candidates

**Selection Events:**
- Candidate selected → Email + Portal notification
- Waiting list placement → Email + Portal notification
- Promoted from waiting list → Email + Portal notification
- Disqualified → Email + Portal notification

**Query Events:**
- Query submitted → Email to student (optional)
- Query replied → Email + Portal notification to student
- Query resolved → Email + Portal notification

**Account Events:**
- Password reset link → Email to user
- Account deactivated → Email + Portal notification
- Account reactivated → Email + Portal notification

**Administrative Events:**
- Student signup welcome → Email to new student
- Scholarship closing alert → Email to students (if implemented)

---

## NotificationService

### Service Class

**Location:** `app/Services/NotificationService.php`

**Key Method:**
```php
public function sendOnce(
    User $user,
    string $dedupeKey,
    string $title,
    string $body,
    string $type,
    ?string $url = null,
    array $metadata = [],
    ?User $actor = null,
    ?int $universityId = null
): void
```

### Parameters

| Param | Type | Purpose |
|-------|------|---------|
| $user | User | Recipient user |
| $dedupeKey | string | Unique key for deduplication (prevents duplicate notifications) |
| $title | string | Notification title |
| $body | string | Notification body/message |
| $type | string | Notification type (application_approved, etc.) |
| $url | string | URL to click (links to relevant page) |
| $metadata | array | Additional context data |
| $actor | User | User who triggered notification (optional) |
| $universityId | int | University scope (optional) |

### Deduplication Logic

```php
// Check if notification already exists for this user with this key
$existing = Notification::where('notifiable_id', $user->id)
    ->where('dedupe_key', $dedupeKey)
    ->whereNull('read_at')  // Only dedupe unread
    ->first();

if ($existing) {
    return; // Skip duplicate
}

// Create new notification + queue email
```

**Deduplication Time Window:**
- Unread notifications with same dedupe_key prevented
- Once read or deleted, can be recreated
- Prevents notification spam for same event

### Email Delivery

**Queue-based delivery (asynchronous):**
```php
Mail::to($user->email)->queue(
    new NotificationMail($title, $body, $url, $metadata)
);
```

**Queue Worker:**
```bash
php artisan queue:listen
```

**Configuration:**
- `QUEUE_CONNECTION=database` (default)
- `MAIL_MAILER=smtp` (production) or `log` (development)

**Failure Handling:**
- Failed jobs logged in `failed_jobs` table
- Can be retried manually or via queue retry
- Max attempts: 3 (configurable)
- Backoff: Exponential (3s, 10s, 30s)

---

## Email Templates

**Location:** `resources/views/emails/`

**Example Template:**
```blade
<h2>{{ $title }}</h2>
<p>{{ $body }}</p>
@if($url)
    <a href="{{ $url }}" class="btn btn-primary">View Details</a>
@endif
```

**Sent By:**
- Configured sender email (MAIL_FROM_ADDRESS)
- Configured sender name (MAIL_FROM_NAME)

---

## CommunicationAuditService

### Purpose

Log all significant actions for audit trail and compliance.

### Audit Entry Creation

**Method:**
```php
public function logAction(
    string $action,
    ?User $actor,
    ?User $recipient,
    string $subjectType = null,
    int $subjectId = null,
    int $universityId = null,
    array $metadata = []
): void
```

### Log Entry Examples

```
ACTION: application_approved
ACTOR: Super Admin (id=1)
RECIPIENT: Student (id=25)
SUBJECT: Application #123
UNIVERSITY: University A (id=1)
METADATA: { scholarship_name: "Merit A", score: 87.5 }

ACTION: document_verified
ACTOR: University Admin (id=5)
RECIPIENT: Student (id=30)
SUBJECT: Document #456
UNIVERSITY: University B (id=2)
METADATA: { doc_type: "transcript", reviewer_comment: "Approved" }

ACTION: selection_decision_made
ACTOR: Super Admin (id=1)
RECIPIENT: Student (id=25)
SUBJECT: ScholarshipSelectionDecision #789
UNIVERSITY: University A (id=1)
METADATA: { decision: "selected", merit_rank: 5, scholarship: "Merit A" }
```

---

## Communication Isolation

**Rule:** University Admins Cannot Access Student Queries

**Implementation:**
```php
// In StudentQueryController
if (!auth()->user()->isAdmin()) {
    abort(403, 'Unauthorized'); // University admin denied
}

// Only Super Admin role can view queries
```

**Rationale:**
- Queries contain direct student feedback about university admin performance
- Prevents conflicts of interest
- Super admin reviews queries for all universities

---

**Next Section:** [09-notifications-and-email.md](09-notifications-and-email.md)
