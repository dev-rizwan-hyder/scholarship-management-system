# Email configuration & deployment guide (Phase 5.2)

Notification emails are sent **directly and synchronously** alongside the
existing in-portal notifications — no queue worker is required. Portal
rows are always created first (deduped per recipient by `dedupe_key`);
the matching email is then sent immediately through Laravel's mailer
(`Mail::to(...)->send(...)`). If sending fails (e.g. SMTP is unreachable),
the failure is logged and audited, and the application or administrative
action that triggered it still succeeds — the portal notification remains
delivered. There is no automatic retry: fix the mail settings and future
events will deliver normally.

No provider is assumed and **no SMTP credentials belong in source code** —
all settings come from `.env`.

## 1. Environment variables

| Variable | Meaning | Example |
| --- | --- | --- |
| `MAIL_MAILER` | Mailer: `log` (development), `array` (tests), `smtp` (real delivery) | `smtp` |
| `MAIL_HOST` | SMTP host from your provider | `smtp.example.com` |
| `MAIL_PORT` | SMTP port (465 implicit TLS, 587 STARTTLS) | `587` |
| `MAIL_USERNAME` | SMTP username | (secret) |
| `MAIL_PASSWORD` | SMTP password | (secret) |
| `MAIL_ENCRYPTION` | `ssl` = implicit TLS, `tls` = STARTTLS, `null` = none/local | `tls` |
| `MAIL_SCHEME` | Optional override: `smtps` (implicit TLS) or `smtp`. Wins over `MAIL_ENCRYPTION` | `null` |
| `MAIL_FROM_ADDRESS` | Sender address (must be allowed by your provider) | `no-reply@example.com` |
| `MAIL_FROM_NAME` | Sender display name | `Scholarship Portal` |

See `.env.example` for a commented template. Development default is
`MAIL_MAILER=log`, which writes rendered emails to `storage/logs/laravel.log`
and delivers nothing externally.

## 2. Password reset

Unchanged: password reset links use Laravel's password broker and the
same `MAIL_*` settings (`MAIL_MAILER` + `smtp` configuration above). If
`MAIL_MAILER=log`, reset links are logged, not delivered.

## 3. Verifying real delivery (important)

`Mail::fake()` tests only prove that the correct email was sent
(recipient, template, subject, content) — they never contact SMTP. To
verify real delivery:

1. Set the `MAIL_*` variables above from your provider and
   `MAIL_MAILER=smtp`.
2. `php artisan config:clear`
3. Register a test account (or submit an application) and confirm the
   email arrives in the inbox/spam folder.
4. If it fails, check `storage/logs/laravel.log` for
   `notification email dispatch failed`, fix the settings, and trigger
   a new event to confirm delivery. The portal notification for the
   failed email remains visible to the recipient throughout.
