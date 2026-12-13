# Part 1: Project Overview

## Project Name
**Scholarship Management System** (SMS)

## Project Purpose

The Scholarship Management System is a comprehensive, multi-role web application designed to manage the complete lifecycle of scholarship programs at universities. It supports:

- Centralized scholarship catalog and eligibility management
- Student applications with document verification
- Merit-based selection using academic and interview assessments
- Interview scheduling and panelist management
- Financial budget planning and university allocations
- Transparent student communications and query management

## Problem Statement

Universities face significant challenges in managing scholarship programs manually:

1. **Fragmented Application Process** — No centralized platform for students to discover, apply for, and track scholarships
2. **Manual Eligibility Verification** — Time-consuming manual checks against eligibility criteria
3. **Document Management Complexity** — Difficulty in tracking, verifying, and managing applicant documents
4. **Merit Calculation Errors** — Inconsistent and error-prone manual ranking and selection processes
5. **Communication Gaps** — Poor visibility into application status and selection outcomes for students
6. **Budget Mismanagement** — Lack of centralized budget planning and university-wise allocation tracking
7. **Administrative Overhead** — Significant manual work for coordinators and administrators

## Solution Overview

The Scholarship Management System addresses these challenges through:

- **Centralized Portal** — Single platform for all stakeholders (students, teachers, administrators)
- **Automated Eligibility Checking** — Real-time validation of student profiles against scholarship criteria
- **Structured Document Workflow** — Verification tracking with audit history and rejection/resubmission
- **Merit-Based Selection** — Automated calculation using 60% academic + 40% interview methodology
- **Transparent Communication** — Portal notifications, email alerts, and query support system
- **Financial Controls** — Budget allocation and utilization tracking per university
- **Role-Based Access Control** — Secure, isolated views for each user role

## Target Users

### 1. Super Administrator
- Central portal management
- University and administrator account management
- Scholarship creation and publication across universities
- Merit list generation and final selection decisions
- Financial budget management
- System-wide reporting and audit trails

### 2. University Administrator
- University-scoped scholarship management
- Student application oversight
- Document verification coordination
- Merit list submission and review
- Budget allocation viewing
- University-specific reporting

### 3. Teacher / Interview Panelist
- Student assessment and scoring
- Interview panel participation
- Marks submission for interview evaluation
- Dashboard view of assigned students

### 4. Student
- Profile creation and maintenance
- Scholarship browsing and eligibility checking
- Application submission with document uploads
- Application status tracking
- Interview schedule visibility
- Merit results and selection outcome viewing
- Support query submission and tracking

## Technology Stack

### Backend
- **Framework:** Laravel 12.0 (PHP Framework)
- **Language:** PHP 8.2+
- **API:** RESTful with JSON response format
- **Authentication:** Laravel Sanctum (token-based API auth) + Session-based web auth

### Database
- **Primary:** MySQL 8.0+ (production)
- **Testing:** SQLite (in-memory)
- **ORM:** Eloquent ORM (Laravel)
- **Migrations:** Laravel Schema Builder with 46 migration files

### Frontend
- **Templates:** Blade (Laravel's templating engine)
- **Styling:** Modern CSS with responsive design
- **Build Tool:** Vite (frontend build optimizer)
- **Interactivity:** JavaScript (vanilla/minimal framework)

### DevOps & Deployment
- **Queue System:** Database-driven Laravel Queue
- **Cache:** Database-backed caching
- **Sessions:** Database-stored sessions (120-minute lifetime)
- **Email:** Configurable SMTP or log-based delivery
- **Storage:** Local filesystem with private storage for documents
- **CLI:** Artisan (Laravel CLI tool)

### Development & Testing
- **Testing Framework:** PHPUnit 11.5+
- **Code Quality:** Laravel Pint (linting)
- **Development Server:** PHP built-in server or Sail (Docker)
- **Package Manager:** Composer (PHP dependency management)

### Dependencies
**Production:**
- `laravel/framework` ^12.0 — Core framework
- `laravel/sanctum` ^4.5 — API token authentication
- `laravel/tinker` ^2.10.1 — Interactive shell

**Development:**
- `fakerphp/faker` — Seed data generation
- `laravel/pail` — Log viewer
- `laravel/pint` — Code linting
- `laravel/sail` — Docker container support
- `mockery/mockery` — Test mocking
- `phpunit/phpunit` ^11.5 — Test runner

## System Architecture

### Layered Architecture

```
┌─────────────────────────────────────┐
│   Web / API Layer (Routes)          │
│   ├─ Public routes (/)              │
│   ├─ Auth routes (login/signup)     │
│   └─ Protected routes (by role)     │
├─────────────────────────────────────┤
│   Controllers (HTTP Request Logic)  │
│   ├─ Schema validation              │
│   ├─ Authorization checks           │
│   └─ Response formatting            │
├─────────────────────────────────────┤
│   Services (Business Logic)         │
│   ├─ ScholarshipEligibilityService  │
│   ├─ ScholarshipMeritService        │
│   ├─ NotificationService            │
│   ├─ ScholarshipBudgetService       │
│   └─ CommunicationAuditService      │
├─────────────────────────────────────┤
│   Models (Data & Relationships)     │
│   └─ 25 Eloquent models             │
├─────────────────────────────────────┤
│   Database (MySQL/SQLite)           │
│   └─ 32 tables with 46 migrations   │
└─────────────────────────────────────┘
```

### Request Flow

1. **HTTP Request** arrives at public entry point (index.php)
2. **Router** (routes/web.php or routes/api.php) matches URL to controller
3. **Middleware** applied (authentication, role-checking, rate limiting)
4. **Controller** validates input and calls appropriate service/model
5. **Service** executes business logic (eligibility checking, merit calculation, etc.)
6. **Model** fetches or persists data via Eloquent ORM
7. **Database** executes SQL query
8. **Response** formatted (Blade view or JSON) and returned

### Middleware Pipeline

```
Request
  ↓
Route Middleware (web/api)
  ↓
Authenticate (verify user session/token)
  ↓
RoleMiddleware (verify role authorization)
  ↓
UniversityScope (enforce university isolation if applicable)
  ↓
ThrottleRequests (rate limiting)
  ↓
VerifyCsrfToken (CSRF protection for web forms)
  ↓
Controller
  ↓
Response
```

## Database Architecture

### Database Engine
- **Production:** MySQL 8.0+ with InnoDB engine
- **Testing:** SQLite (in-memory, single-user)
- **Development:** MySQL or SQLite (configurable via .env)

### Schema Organization
- **32 Tables** organized by functional domain:
  - **Users & Authentication:** users, password_reset_tokens, personal_access_tokens
  - **Scholarships:** scholarships, scholarship_categories, scholarship_budgets, scholarship_budget_allocations
  - **Applications:** applications, approved_students, documents, document_histories
  - **Merit System:** scholarship_merit_lists, scholarship_merit_entries, scholarship_selection_decisions, scholarship_selection_audits
  - **Academic Structure:** universities, academic_sessions, student_profiles
  - **Interviews & Assessment:** panels, interview_marks, teacher_panel, teacher_student, teacher_student_marks
  - **Communication:** notifications, student_queries, student_query_replies, communication_audits
  - **System Tables:** cache, failed_jobs, jobs

### Relationships
- **46 Foreign Keys** enforcing referential integrity
- **Cascading deletes** for most parent-child relationships
- **Null-on-delete** for optional relationships
- **Unique constraints** preventing duplicates (e.g., one application per student per scholarship)
- **Indexes** on frequently queried columns (status, university_id, scholarship_id, etc.)

### Data Integrity
- **Referential Integrity:** Foreign key constraints enforced by database
- **Unique Constraints:** Prevent duplicate applications, budget allocations, etc.
- **Enum Constraints:** Status fields limited to predefined values
- **Default Values:** Sensible defaults for boolean and status fields
- **Timestamps:** Automatic created_at/updated_at tracking where applicable

## Authentication Mechanism

### Web Authentication
- **Driver:** Laravel Session-based authentication
- **Session Duration:** 120 minutes of inactivity (configurable)
- **Session Storage:** Database-backed (table: `sessions`)
- **Password Hashing:** Bcrypt with 12 rounds (configurable)
- **Remember Me:** Optional persistent session (cookie-based)
- **Multi-role Support:** Users assigned single role (admin, university_admin, teacher, student)
- **Account Deactivation:** `is_active` boolean flag with immediate web/token revocation

### API Authentication
- **Driver:** Laravel Sanctum
- **Token Type:** Personal access tokens (bearer token in Authorization header)
- **Token Format:** `Bearer <token>`
- **Token Expiration:** Configurable per token (default: no expiration)
- **Token Revocation:** Immediate on account deactivation
- **Scope-Based Permissions:** Optional scopes can be defined per token (future enhancement)

### Authentication Flow

```
Login Request
  ↓
Email + Password validation
  ↓
User exists and password correct?
  ├─ No: Return 401 Unauthorized
  └─ Yes: Continue
  ↓
User account active (is_active = true)?
  ├─ No: Logout and return error
  └─ Yes: Continue
  ↓
Create session (web) or token (API)
  ↓
Redirect based on role
  ├─ admin → /admin/dashboard
  ├─ university_admin → /university-admin/dashboard
  ├─ teacher → /teacher/dashboard
  └─ student → /student/dashboard
```

## File Storage Approach

### Storage Organization
- **Driver:** Local filesystem (`storage/app`)
- **Visibility:** Private by default (not web-accessible)
- **Access:** Controlled via DocumentController with authentication

### Document Storage
- **Location:** `storage/app/documents/{applicationId}/{documentId}.{ext}`
- **Access Control:** Only application owner, document reviewer, and admin can access
- **Download:** Streamed via DocumentController (prevents direct URL sharing)
- **Retention:** Permanent (no automatic cleanup)
- **Backup:** Should be included in database backups

### Production Deployment
- **Recommended:** Configure `storage/app` on a separate persistent volume
- **Alternative:** Migrate to S3 or cloud storage (not currently implemented)
- **Permissions:** Ensure `storage/app` and `bootstrap/cache` are writable by web server

## Notification and Email Architecture

### Portal Notifications
- **Storage:** `notifications` table (Laravel notifications table)
- **Delivery:** Immediate (database write, then fetched on page load)
- **Recipient:** Specific user (tracked via `notifiable_id` and `notifiable_type`)
- **Deduplication:** `dedupe_key` column prevents duplicate notifications for same event
- **Read Status:** `read_at` timestamp tracks when user views notification
- **Indexing:** Optimized for fast "unread count" queries

### Email Notifications
- **Driver:** Configurable (SMTP, Mailgun, sendmail, log)
- **Delivery:** Queued to database job queue, processed asynchronously by queue worker
- **Templates:** Blade email templates in `resources/views/emails/`
- **Recipients:** Determined by NotificationService based on event and user role
- **Deduplication:** Prevents duplicate emails to same recipient for same event within short time window
- **Fallback:** Log mailer for development/testing (no actual email sent)

### Notification Events
- Application confirmation
- Interview invitation
- Merit result publication
- Document verification/rejection
- Password reset
- Account activation/deactivation
- Student query reply
- Scholarship closure alert

### Configuration
```
MAIL_MAILER=log|smtp              # Email driver
MAIL_HOST=smtp.mailtrap.io        # SMTP server
MAIL_PORT=2525                    # SMTP port
MAIL_USERNAME=xxxx                # SMTP username
MAIL_PASSWORD=xxxx                # SMTP password
MAIL_FROM_ADDRESS=hello@example   # From address
MAIL_FROM_NAME="Scholarship SMS"  # From name
QUEUE_CONNECTION=database         # Queue driver
```

## System Status & Deployment Readiness

### Current Status
- **Phase:** 5.1 (Complete)
- **Status:** Production-Ready
- **Last Updated:** December 2026
- **Test Coverage:** Unit and Feature tests available

### Production Checklist
✅ Authentication and authorization implemented  
✅ Database schema complete (46 migrations)  
✅ Core workflows tested  
✅ Merit calculation system implemented  
✅ Document verification workflow operational  
✅ Notification system configured  
✅ Budget management implemented  
✅ Security audit completed  
⚠️ SMTP configuration required (currently set to log)  
⚠️ HTTPS/SSL certificate required  
⚠️ Database backup strategy needed  
⚠️ Queue worker monitoring required  

### Known Limitations
- File storage is local only (no cloud integration)
- Real-time notifications not implemented (polling model)
- Dashboard reports are basic (no advanced analytics)
- No multi-language support
- Merit formula is fixed (60% academic, 40% interview)
- Tie-breaking method is fixed (academic_then_interview)

## Deployment Options

### Option 1: Traditional Server
- PHP 8.2+ with Apache/Nginx
- MySQL 8.0+ database server
- Separate queue worker process
- Local file storage with backup

### Option 2: Docker (Laravel Sail)
- Containerized PHP, Nginx, MySQL
- Pre-configured development environment
- Easily scalable for production
- Database persistence volumes

### Option 3: Cloud Platforms
- **Laravel Forge** — Automated Laravel deployment to VPS
- **AWS** — EC2 + RDS + S3 storage
- **DigitalOcean** — Droplets with App Platform
- **Azure** — App Service + SQL Database
- **GCP** — Cloud Run with Cloud SQL

---

**Next Section:** [02-user-roles-and-permissions.md](02-user-roles-and-permissions.md)
