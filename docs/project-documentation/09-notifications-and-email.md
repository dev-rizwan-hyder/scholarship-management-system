# Part 9: Notifications and Email System

## Event-Recipient Matrix

| Event | Recipients | Portal | Email | Deduped |
|-------|-----------|--------|-------|---------|
| Student signup | Student | ✓ | ✓ | Per event |
| Application submitted | Student | ✓ | ✓ | Per scholarship |
| Application approved | Student | ✓ | ✓ | Per application |
| Application rejected | Student | ✓ | ✓ | Per application |
| Document verified | Student | ✓ | ✓ | Per document |
| Document rejected | Student | ✓ | ✓ | Per document |
| Interview assigned | Teacher | ✓ | ✓ | Per panel |
| Interview assigned | Student | ✓ | ✓ | Per panel |
| Merit generated | Admin | ✓ | ✓ | Per scholarship |
| Merit published | All candidates | ✓ | ✓ | Per scholarship |
| Candidate selected | Student | ✓ | ✓ | Per scholarship |
| Waiting list | Student | ✓ | ✓ | Per scholarship |
| Promoted from list | Student | ✓ | ✓ | Per scholarship |
| Disqualified | Student | ✓ | ✓ | Per scholarship |
| Query replied | Student | ✓ | ✓ | Per query |
| Query resolved | Student | ✓ | ✓ | Per query |
| Password reset | User | ✗ | ✓ | Per email |
| Account deactivated | User | ✓ | ✓ | Per account |
| Account reactivated | User | ✓ | ✓ | Per account |

---

## Notification Architecture

### Portal Notifications (In-System)

**Storage:** `notifications` table (Laravel standard)

**Fields:**
```
id (UUID)
notifiable_type (usually 'App\Models\User')
notifiable_id (user ID)
type (notification class name)
data (JSON payload)
dedupe_key (deduplication identifier)
read_at (timestamp when read, NULL = unread)
created_at / updated_at
```

**Access:**
- `GET /notifications` — List user's notifications (paginated)
- `POST /notifications/{id}/mark-read` — Mark read
- `POST /notifications/mark-all-read` — Mark all read
- `GET /notifications/unread-count` — Get count
- `DELETE /notifications/{id}` — Delete

**Deduplication:**
```
Unique constraint: (notifiable_type, notifiable_id, dedupe_key)
Prevents: Multiple identical notifications to same user
```

**Example Deduplication Keys:**
- `application_approved_123` (per application)
- `merit_published_45` (per merit list)
- `password_reset_{email}` (per email reset)

---

### Email Notifications (External Delivery)

**Delivery Method:** Queued asynchronously

**Queue Storage:** `jobs` table

**Flow:**
```
1. Event triggered (application approved, etc.)
2. NotificationService.sendOnce() called
3. Portal notification created
4. Email queued to jobs table
5. Queue worker processes queue
6. Email sent via SMTP/mailer
7. If failed: Logged to failed_jobs table
```

**Queue Processing:**
```bash
# Terminal 1: Start queue worker
php artisan queue:listen

# Or with custom options
php artisan queue:listen --tries=3 --timeout=60
```

**Configuration (.env):**
```
QUEUE_CONNECTION=database
MAIL_MAILER=smtp|log|sendmail|mailgun
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_FROM_ADDRESS=hello@example.com
MAIL_FROM_NAME="Scholarship System"
```

---

## Email Templates

**Location:** `resources/views/emails/`

**Template Structure:**
```blade
<x-mail::message>
    # {{ $title }}
    
    {{ $body }}
    
    @if($url)
    <x-mail::button :url="$url">
        View Details
    </x-mail::button>
    @endif
    
    Thanks,<br>
    {{ config('app.name') }}
</x-mail::message>
```

**Example Email (Application Approved):**
```
Subject: Your Scholarship Application has been Approved

---

Dear [Student Name],

Congratulations! Your application for [Scholarship Name] has been approved.

Your application will now proceed to the merit-based selection phase where 
it will be evaluated along with other approved applications.

Important Dates:
- Merit List Generation: [Date]
- Results Published: [Date]

[View Your Application →] [Application Link]

Best regards,
Scholarship Management System
```

---

## Deduplication Strategy

### NotificationService Logic

```php
public function sendOnce(
    User $user,
    string $dedupeKey,
    string $title,
    string $body,
    string $type,
    ?string $url = null,
    array $metadata = []
): void {
    // Check for existing unread notification with same dedupe key
    $exists = Notification::where('notifiable_id', $user->id)
        ->where('notifiable_type', User::class)
        ->where('dedupe_key', $dedupeKey)
        ->whereNull('read_at')
        ->exists();
    
    if ($exists) {
        return; // Skip if duplicate
    }
    
    // Create portal notification
    $user->notify(new Notifiable(
        $title, $body, $type, $url, $metadata, $dedupeKey
    ));
    
    // Queue email
    Mail::to($user->email)->queue(
        new NotificationMail($title, $body, $url)
    );
    
    // Log communication audit
    CommunicationAudit::create([
        'actor_id' => auth()->id(),
        'recipient_id' => $user->id,
        'action' => 'notification_sent',
        'subject_type' => $type,
    ]);
}
```

### Benefits

1. **No Duplicate Notifications:** Same event doesn't create multiple notifications
2. **User Control:** Reading notification removes it from dedup (can resend)
3. **Flexible Timing:** Resent notification after a time period or status change
4. **Performance:** Reduces database bloat and email queue

---

## Email Failure Handling

### Failed Jobs Table

**When Email Fails:**
```
1. Queue worker attempts delivery
2. SMTP connection fails or error returned
3. Retry logic kicks in (default: 3 attempts)
4. After max retries exhausted: Logged to failed_jobs table
5. Admin notified (optional) or logged for manual review
```

**Failed Jobs Table:**
```
id | uuid | connection | queue | payload | exception | failed_at
```

### Manual Retry

**Command:**
```bash
# Retry specific failed job
php artisan queue:retry {uuid}

# Retry all failed jobs
php artisan queue:retry all

# View failed jobs
php artisan queue:failed
```

### Production Considerations

**Setup:**
1. Configure real SMTP credentials (.env)
2. Test email delivery before launch
3. Monitor failed_jobs table
4. Set up alerts if failure rate exceeds threshold
5. Create process to retry failed emails

**Best Practices:**
- Use reputable SMTP provider (AWS SES, SendGrid, Mailgun)
- Monitor delivery rates and bounces
- Implement logging for all mail events
- Test with real email addresses before launch
- Include unsubscribe link in templates (future)

---

## Password Reset Email

**Workflow:**
```
1. User enters email: POST /forgot-password
2. System checks if email exists in users table
3. Generate secure token (hash_equals for comparison)
4. Store token in password_reset_tokens table (email, token, created_at)
5. Send email: "Click link to reset password"
6. Email includes: /reset-password/{token}
7. Token expires after 60 minutes
8. User clicks link, opens form, enters new password
9. POST /reset-password validates token and updates password
10. Token deleted from table
11. User redirected to login
```

**Security:**
- Token is cryptographically secure
- One-time use (deleted after use)
- Expires after 60 minutes
- Password hashed with Bcrypt before storage
- No plaintext passwords stored

---

## Notification Types

**System tracks multiple notification types:**

| Type | Class | Triggered By |
|------|-------|--------------|
| application_submitted | Notifiable | ApplicationController::store |
| application_approved | Notifiable | ApplicationController::approve |
| application_rejected | Notifiable | ApplicationController::reject |
| document_verified | Notifiable | DocumentController::verify |
| document_rejected | Notifiable | DocumentController::reject |
| merit_generated | Notifiable | MeritListController::generate |
| merit_published | Notifiable | MeritListController::publish |
| selection_decided | Notifiable | MeritListController::decide |
| query_replied | Notifiable | StudentQueryController::reply |
| interview_assigned | Notifiable | PanelController (assign students) |

**Usage:**
```php
// Create notification
$user->notify(new ApplicationApproved($application));

// Email queued automatically
// Portal notification created automatically
```

---

## Configuration & Deployment Requirements

### Development Setup

```env
MAIL_MAILER=log  # Notifications logged to laravel.log, not sent
QUEUE_CONNECTION=sync  # Execute jobs synchronously
```

**Result:** Notifications appear in logs, no actual emails sent

### Production Setup

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your_email@example.com
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@scholarships.example.com
MAIL_FROM_NAME="Scholarship System"

QUEUE_CONNECTION=database
```

**Additional:**
1. Start queue worker: `php artisan queue:listen`
2. Monitor with supervisor for auto-restart on failure
3. Configure logging for queue jobs
4. Set up monitoring/alerts for failed jobs

---

## Notification Testing

### Send Test Notification

```php
// In Tinker
$user = User::find(1);
$user->notify(new ApplicationApproved($application));

// Check notifications table
Notification::where('notifiable_id', 1)->get();

// Check jobs table
Job::all();
```

### View Sent Emails (Log Driver)

```
# When MAIL_MAILER=log
tail -f storage/logs/laravel.log | grep -i "sent"

# Output shows email details (from, to, subject)
```

---

## Best Practices

1. **Use Deduplication:** Always provide dedupe_key to prevent spam
2. **Queue Emails:** Always queue, never send synchronously
3. **Monitor Queue:** Check failed_jobs regularly
4. **Test Thoroughly:** Test all notification scenarios before launch
5. **Document Templates:** Keep email templates clear and professional
6. **Include URLs:** Provide direct links to relevant actions
7. **Brand Consistently:** Use consistent sender name and styling
8. **Optimize Templates:** Keep emails mobile-friendly and fast to render
9. **Error Handling:** Log all notification errors for troubleshooting
10. **User Preferences:** Future feature: Allow users to unsubscribe from types

---

**Next Section:** [10-budget-management.md](10-budget-management.md)
