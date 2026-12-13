# Part 12: Security and Validation Audit

## Authentication Security

### Password Hashing
- **Algorithm:** Bcrypt
- **Rounds:** 12 (configurable via BCRYPT_ROUNDS=12)
- **Strength:** Industry standard, resistant to dictionary attacks
- **Implementation:** Laravel's Hash::make() automatically

### Session Management
- **Driver:** Database (session table)
- **Lifetime:** 120 minutes of inactivity
- **Storage:** Encrypted session payload
- **Regeneration:** On login to prevent session fixation
- **Revocation:** Immediate on account deactivation (is_active=false)

### API Token Authentication
- **Provider:** Laravel Sanctum
- **Token Type:** Personal access tokens (bearer token)
- **Storage:** Hashed in personal_access_tokens table
- **Expiration:** Optional per token; default: no expiration
- **Revocation:** Immediate on account deactivation

### Password Reset Security
- **Token Generation:** Cryptographically secure (random_bytes)
- **Storage:** Hashed in password_reset_tokens table
- **Expiration:** 60 minutes (checked at reset)
- **One-Time Use:** Token deleted after successful reset
- **Email Delivery:** Via configured SMTP (not logged in plaintext)

---

## Authorization and Access Control

### Role-Based Middleware
- **Location:** `app/Http/Middleware/RoleMiddleware.php`
- **Verification:** Checks `auth()->user()->role` against allowed roles
- **Account Status Check:** Verifies `is_active=true`
- **Response:** 403 Forbidden if unauthorized

### Applied to Routes
```php
Route::middleware('auth:web')->group(function () {
    Route::prefix('admin')->middleware('role:admin')->group(...);
    Route::prefix('university-admin')->middleware('role:university_admin')->group(...);
    Route::prefix('teacher')->middleware('role:teacher')->group(...);
    Route::prefix('student')->middleware('role:student')->group(...);
});
```

### University Data Isolation
- **Enforcement:** UniversityScope concern in controllers
- **Implementation:** All queries filtered by `university_id`
- **Verification:** Admin can access all; university_admin filtered to own university
- **Example:**
```php
if ($user->isUniversityAdmin()) {
    $scholarship->where('university_id', $user->university_id);
}
```

### Record Ownership Verification
```php
// Application ownership
abort_if($application->student_id !== auth()->id(), 403);

// Document ownership
abort_if($document->application->student_id !== auth()->id(), 403);

// Query ownership
abort_if($query->student_id !== auth()->id(), 403);
```

---

## CSRF Protection

### Web Forms
- **Token Field:** Hidden `_token` in all forms
- **Validation:** VerifyCsrfToken middleware verifies token
- **Session:** Token stored in session, regenerated per request
- **Coverage:** All POST, PUT, PATCH, DELETE requests

### API Routes
- **Exemption:** CSRF protection disabled for API (uses Sanctum tokens instead)
- **Header Validation:** X-CSRF-Token or token in body for token-based requests

---

## Input Validation

### Framework
- **Provider:** Laravel Request validation
- **Rules:** Laravel Validator rules
- **Location:** FormRequest classes and inline validation

### Examples

**Application Submission:**
```php
$validated = $request->validate([
    'scholarship_id' => 'required|integer|exists:scholarships,id',
    'documents' => 'required|array',
    'documents.*' => 'file|max:5120', // 5MB max
]);
```

**Scholarship Creation:**
```php
$validated = $request->validate([
    'name' => 'required|string|max:100',
    'min_cgpa' => 'nullable|numeric|between:0,4',
    'max_income' => 'nullable|integer|min:0',
    'scholarship_code' => 'required|unique:scholarships|max:50',
]);
```

**Document Upload:**
```php
$validated = $request->validate([
    'doc_type' => 'required|string|in:transcript,payslip,certificate',
    'file' => 'required|file|mimes:pdf,doc,docx|max:5120',
]);
```

### Validation Rules Applied
- **Present:** `required`
- **Type:** `integer`, `string`, `array`, `numeric`
- **Exists:** `exists:table,column` (referential integrity)
- **Range:** `between:min,max`, `min:value`, `max:value`
- **File:** `file`, `mimes:pdf,jpg`, `max:5120` (bytes)
- **Enum:** `in:value1,value2` (whitelist allowed values)
- **Unique:** `unique:table,column` (prevent duplicates)
- **Date:** `date_format:Y-m-d`

---

## SQL Injection Protection

**Protection Method:** Eloquent ORM (parameterized queries)

**Example - SAFE:**
```php
// Parameterized - SQL injection impossible
Application::where('student_id', $studentId)->get();
// Generates: SELECT * FROM applications WHERE student_id = ?
// Binds: [$studentId] separately
```

**Example - UNSAFE (not done in codebase):**
```php
// Raw concatenation - VULNERABLE
DB::select("SELECT * FROM applications WHERE student_id = " . $studentId);
// If $studentId = "1; DROP TABLE applications;--" would execute
```

**Result:** All queries use parameterized bindings; SQL injection not possible

---

## Login Throttling

**Route:** `POST /login`  
**Throttle:** `throttle:10,1` (10 attempts per 1 minute)

**Configuration:**
```php
Route::post('/login', function () { ... })->middleware('throttle:10,1');
```

**Result:** After 10 failed attempts, user locked out for 1 minute

---

## Password Requirements

**Validation:**
- Minimum 8 characters (enforced in registration)
- Hashed with Bcrypt before storage
- Never logged or displayed in plaintext
- Reset via email link only

---

## Private Document Storage

**Storage Method:** Local filesystem (storage/app/documents/)

**Access Control:**
1. **File Storage:** Private directory (not web-accessible)
2. **Download:** Only via DocumentController
3. **Authentication:** Route requires auth:web
4. **Ownership:** Controller verifies user owns application/document

```php
// In DocumentController::download()
$document = Document::find($id);

// Verify ownership
abort_if($document->application->student_id !== auth()->id(), 403);

// Stream file from private storage
return Storage::download($document->file_path);
```

**Result:**
- Files not directly downloadable via URL
- Must go through authenticated controller
- Full audit trail of downloads

---

## File Upload Validation

**Validation Rules:**
```php
'file' => 'required|file|mimes:pdf,doc,docx,jpg,png|max:5120'
```

**Checks:**
- **Required:** File must be uploaded
- **File:** Must be actual file upload (not string)
- **Mimes:** Whitelist allowed MIME types (pdf, doc, docx, jpg, png)
- **Max:** Maximum 5MB file size
- **No Executable:** `.exe`, `.sh`, `.php` files blocked

**Storage:**
```
storage/app/documents/{applicationId}/{documentId}.{ext}
```

**Stored Information:**
- Actual file on disk
- File path in database
- Document type (pdf, transcript, etc.)
- Verification status (pending, verified, rejected)

---

## Account Deactivation

**Security Effect:**
1. **Web Session Invalidated:** User logged out immediately
2. **API Tokens Revoked:** Bearer tokens no longer valid
3. **Record Preserved:** No data deleted, can reactivate
4. **Audit Trail:** Logged who deactivated and when

**Implementation:**
```php
// On next request with deactivated account
if (!auth()->user()->isActive()) {
    Auth::logout();
    Session::invalidate();
    return redirect('/login')->withError('Account deactivated');
}
```

---

## Communication Audit Logging

**Logged Actions:**
- Application approval/rejection
- Document verification/rejection
- Merit generation/publication
- Selection decisions
- Query submission/response
- Account deactivation

**Information Stored:**
- actor_id (who performed action)
- recipient_id (who affected)
- action (action type)
- subject_id (entity affected)
- timestamp (when)
- metadata (context, JSON)
- university_id (scope)

**Access:**
- Super Admin only: `GET /admin/communication-audits`
- Filtered by: action, actor, timestamp range
- Exported: Available for compliance review

---

## Known Security Considerations

### Identified Risks

1. **Local File Storage:**
   - Risk: Server compromise exposes all documents
   - Mitigation: Use cloud storage (S3, etc.) in production
   - Current: Local filesystem only

2. **No Rate Limiting on API:**
   - Risk: API endpoints can be hammered (DoS)
   - Mitigation: Add `api_limit` middleware
   - Current: Web routes throttled; API not throttled

3. **Session-Based Only:**
   - Risk: Cookies can be stolen if HTTPS not enforced
   - Mitigation: Set `SESSION_SECURE_COOKIES=true` in production
   - Current: Not configured for production

4. **No Encryption at Rest:**
   - Risk: Sensitive data readable from database backup
   - Mitigation: Encrypt database or specific columns
   - Current: Not implemented

5. **Email Delivery:**
   - Risk: Password reset links can be intercepted in unencrypted email
   - Mitigation: Enforce HTTPS; require email confirmation
   - Current: HTTP possible in dev; ensure HTTPS in production

---

## Production Security Checklist

- [ ] Set `APP_DEBUG=false`
- [ ] Set `APP_ENV=production`
- [ ] Configure HTTPS/SSL certificate
- [ ] Set `SESSION_SECURE_COOKIES=true`
- [ ] Configure real SMTP (not log driver)
- [ ] Set strong `APP_KEY`
- [ ] Enable database backups (encrypted)
- [ ] Configure firewall (block non-80/443 ports)
- [ ] Set file permissions (storage/ and bootstrap/cache/ writable)
- [ ] Monitor error logs for suspicious activity
- [ ] Enable logging for all authentication attempts
- [ ] Regular security updates for PHP and Laravel
- [ ] SQL backup encryption key management
- [ ] DDoS protection (Cloudflare, AWS Shield)
- [ ] Rate limiting on API endpoints
- [ ] Web Application Firewall (WAF)

---

**Next Section:** [13-routes-and-code-architecture.md](13-routes-and-code-architecture.md)
