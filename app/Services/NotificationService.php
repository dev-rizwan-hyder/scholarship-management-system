<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Panel;
use App\Models\TeacherStudent;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Phase 5 database notifications with per-recipient de-duplication.
 *
 * sendOnce() guarantees at-most-once delivery per (recipient, dedupe_key):
 * the unique index on (notifiable_type, notifiable_id, dedupe_key) is the
 * backstop against concurrent duplicate sends. Inactive recipients are
 * never notified. Every delivery is mirrored to communication_audits.
 *
 * Phase 5.2: when a notification carries an email template (explicitly via
 * $metadata['email_template'], or via the type map below) the matching
 * email is sent directly and synchronously alongside the portal row —
 * using the same dedupe key, so a duplicate event sends neither a second
 * portal row nor a second email. Email failures are caught and logged;
 * they never roll back the portal notification or the caller's workflow
 * action. Events without a template stay portal-only (minor/internal
 * events). No queue worker is required for email delivery.
 */
class NotificationService
{
    public function __construct(private CommunicationAuditService $audits)
    {
    }

    public function sendOnce(User $recipient, string $dedupeKey, string $title, string $body, string $type, ?string $url = null, array $metadata = [], ?User $actor = null, ?int $universityId = null): ?Notification
    {
        if (!$recipient->isActive()) {
            return null;
        }

        $existing = Notification::where('notifiable_type', User::class)
            ->where('notifiable_id', $recipient->id)
            ->where('dedupe_key', $dedupeKey)
            ->first();
        if ($existing) {
            return null;
        }

        try {
            $notification = Notification::create([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\SystemAlert',
                'notifiable_type' => User::class,
                'notifiable_id' => $recipient->id,
                'data' => [
                    'title' => $title,
                    'body' => $body,
                    'type' => $type,
                    'url' => $url,
                    'dedupe_key' => $dedupeKey,
                    'metadata' => $metadata,
                ],
                'dedupe_key' => $dedupeKey,
            ]);
        } catch (QueryException $e) {
            // Lost a concurrent race on the dedupe unique index.
            if (str_contains($e->getMessage(), 'notifications_dedupe_unique') || str_contains($e->getMessage(), 'Duplicate entry')) {
                return null;
            }
            throw $e;
        }

        $this->audits->log($actor, 'notification_sent', $recipient, 'notification', $recipient->id, $universityId, [
            'dedupe_key' => $dedupeKey,
            'notification_type' => $type,
        ]);

        $this->sendEmailDirectly($recipient, $dedupeKey, $title, $body, $type, $url, $metadata, $actor, $universityId);

        return $notification;
    }

    /**
     * Interview schedule-change notifications (portal + sync email) to
     * the panel's teachers and to the students assigned to its teachers
     * (plus any students with interview marks on the panel). The dedupe
     * hash covers the new schedule, so unchanged saves send nothing and
     * each distinct schedule is sent exactly once per recipient.
     * $excludeStudentIds/$excludeTeacherIds let a brand-new assignment
     * (which sends its own invitation) skip the duplicate changed-mail.
     */
    public function notifyInterviewScheduleChanged(Panel $panel, string $oldSchedule, ?User $actor, array $excludeStudentIds = [], array $excludeTeacherIds = []): void
    {
        $newSchedule = self::scheduleLabel($panel);
        $hash = sha1($newSchedule);
        $dedupeBase = 'interview_schedule_changed:' . $panel->id . ':' . $hash;

        $metadata = [
            'panel_name' => $panel->panel_name,
            'schedule_old' => $oldSchedule,
            'schedule_new' => $newSchedule,
            'instructions' => 'Please check the Scholarship Portal for the venue and updated interview instructions.',
            'email_template' => 'emails.interview-schedule-changed',
        ];
        if ($panel->interview_location) {
            $metadata['venue'] = $panel->interview_location;
        }
        if ($panel->university) {
            $metadata['university_name'] = $panel->university->name;
        }
        if ($panel->panel_date) {
            $metadata['panel_date'] = \Carbon\Carbon::parse($panel->panel_date)->format('d M Y');
        }
        if ($panel->panel_start) {
            $metadata['panel_start'] = \Carbon\Carbon::parse($panel->panel_start)->format('h:i A');
        }
        if ($panel->panel_end) {
            $metadata['panel_end'] = \Carbon\Carbon::parse($panel->panel_end)->format('h:i A');
        }

        $body = "The interview schedule for panel {$panel->panel_name} has changed. Previous schedule: {$oldSchedule}. New schedule: {$newSchedule}.";

        $teacherIds = $panel->teacherPanels()->pluck('teacher_id')->all();
        $teachers = User::whereIn('id', $teacherIds)->where('role', 'teacher')->get();
        foreach ($teachers as $teacher) {
            if (in_array((int) $teacher->id, $excludeTeacherIds, true)) {
                continue;
            }
            $this->sendOnce($teacher, $dedupeBase . ':teacher:' . $teacher->id, 'Interview schedule changed', $body, 'interview_schedule_changed', null, $metadata, $actor);
        }

        $studentIds = TeacherStudent::whereIn('teacher_id', $teacherIds)->pluck('student_id')
            ->merge(TeacherStudent::where('panel_id', $panel->id)->pluck('student_id'))
            ->merge($panel->interviewMarks()->pluck('student_id'))
            ->unique()
            ->all();
        $students = User::whereIn('id', $studentIds)->where('role', 'student')->get();
        foreach ($students as $student) {
            if (in_array((int) $student->id, $excludeStudentIds, true)) {
                continue;
            }
            $this->sendOnce($student, $dedupeBase . ':student:' . $student->id, 'Interview schedule changed', $body, 'interview_schedule_changed', route('student.dashboard'), $metadata, $actor);
        }
    }

    public static function scheduleLabel(Panel $panel): string
    {
        $date = $panel->panel_date ? \Carbon\Carbon::parse($panel->panel_date)->format('d M Y') : 'No date';
        $start = $panel->panel_start ? \Carbon\Carbon::parse($panel->panel_start)->format('h:i A') : '--:--';
        $end = $panel->panel_end ? \Carbon\Carbon::parse($panel->panel_end)->format('h:i A') : '--:--';

        $location = trim((string) $panel->interview_location);

        return "{$date}, {$start} - {$end}" . ($location !== '' ? " at {$location}" : '');
    }

    /**
     * Template for a notification type, or null for portal-only events.
     * An explicit $metadata['email_template'] always wins (used where one
     * portal type covers several email templates, e.g. type "merit").
     */
    private function emailTemplateFor(string $type, array $metadata): ?string
    {
        if (!empty($metadata['email_template']) && is_string($metadata['email_template'])) {
            return $metadata['email_template'];
        }

        return match ($type) {
            'registration' => 'emails.registration-confirmation',
            'application_submitted', 'application_submitted_student' => 'emails.application-submitted',
            'application' => 'emails.application-status-changed',
            'panel_assigned' => !empty($metadata['panel_date'] ?? $metadata['interview_date'] ?? null)
                ? 'emails.interview-invitation'
                : 'emails.interview-assignment',
            'teacher_panel_assigned', 'teacher_student_assigned' => 'emails.interview-assignment',
            'interview_schedule_changed' => 'emails.interview-schedule-changed',
            'student_query_replied' => 'emails.student-query-response',
            'profile_verification' => 'emails.profile-verification',
            'selection' => match ($metadata['decision'] ?? null) {
                'selected' => 'emails.final-selection',
                'waiting_list' => 'emails.waiting-list',
                'disqualified', 'not_selected' => 'emails.final-rejection',
                default => null,
            },
            default => null,
        };
    }

    /**
     * Whitelisted human-readable detail rows for the email templates.
     * Internal ids stay generic ("Application reference #12"); file
     * paths, storage keys and other metadata never reach the email.
     */
    private function emailDetails(array $metadata): array
    {
        $labels = [
            'scholarship_name' => 'Scholarship',
            'student_name' => 'Student',
            'teacher_name' => 'Panelist',
            'panel_name' => 'Interview Panel',
            'panel_date' => 'Interview Date',
            'interview_date' => 'Interview Date',
            'panel_start' => 'Start Time',
            'panel_end' => 'End Time',
            'schedule_new' => 'New Schedule',
            'schedule_old' => 'Previous Schedule',
            'venue' => 'Venue',
            'instructions' => 'Instructions',
            'doc_type' => 'Document',
            'status' => 'Status',
            'outcome' => 'Outcome',
            'decision' => 'Decision',
            'query_subject' => 'Subject',
            'reply_excerpt' => 'Response',
            'merit_rank' => 'Merit Rank',
            'published_version' => 'Merit List',
            'university_name' => 'University',
            'verification_status' => 'Verification Status',
        ];

        $details = [];
        foreach ($labels as $key => $label) {
            $value = $metadata[$key] ?? null;
            if ($value !== null && $value !== '' && is_scalar($value)) {
                $details[$label] = (string) $value;
            }
        }

        $reason = $metadata['rejection_reason'] ?? $metadata['decision_reason'] ?? $metadata['reason'] ?? null;
        if ($reason !== null && $reason !== '' && is_scalar($reason)) {
            $details['Reason'] = (string) $reason;
        }

        $applicationId = $metadata['application_id'] ?? null;
        if ($applicationId !== null && is_scalar($applicationId)) {
            $details['Application Reference'] = '#' . $applicationId;
        }

        if (isset($details['Document'])) {
            $details['Document'] = ucfirst($details['Document']);
        }
        if (isset($details['Decision'])) {
            $details['Decision'] = ucfirst(str_replace('_', ' ', $details['Decision']));
        }

        return $details;
    }

    /**
     * Send the email counterpart directly and synchronously, if the
     * event has one. Any failure (invalid address, SMTP unreachable,
     * transport error) is logged and audited — never thrown into the
     * caller's workflow, so the already-committed action stands.
     */
    private function sendEmailDirectly(User $recipient, string $dedupeKey, string $title, string $body, string $type, ?string $url, array $metadata, ?User $actor, ?int $universityId): void
    {
        $template = $this->emailTemplateFor($type, $metadata);
        if ($template === null) {
            return;
        }

        $email = trim((string) ($recipient->email ?? ''));
        if ($email === '') {
            return;
        }

        try {
            Mail::to($email)->send(new \App\Mail\PortalNotificationMail(
                template: $template,
                title: $title,
                bodyText: $body,
                url: $url,
                details: $this->emailDetails($metadata),
                recipientName: (string) ($recipient->name ?? $email),
            ));

            try {
                $this->audits->log($actor, 'notification_email_dispatched', $recipient, 'notification', $recipient->id, $universityId, [
                    'dedupe_key' => $dedupeKey,
                    'notification_type' => $type,
                    'email_template' => $template,
                ]);
            } catch (\Throwable $auditError) {
                Log::warning('email dispatch audit failed', ['dedupe_key' => $dedupeKey, 'error' => $auditError->getMessage()]);
            }
        } catch (\Throwable $e) {
            Log::warning('notification email dispatch failed', [
                'dedupe_key' => $dedupeKey,
                'notification_type' => $type,
                'email_template' => $template,
                'recipient_id' => $recipient->id,
                'error' => $e->getMessage(),
            ]);

            try {
                $this->audits->log($actor, 'notification_email_failed', $recipient, 'notification', $recipient->id, $universityId, [
                    'dedupe_key' => $dedupeKey,
                    'notification_type' => $type,
                    'email_template' => $template,
                    'error' => Str::limit($e->getMessage(), 500),
                ]);
            } catch (\Throwable $auditError) {
                // Logging must never break the workflow either.
            }
        }
    }

    /**
     * Notify all active central admins plus (when a university is given)
     * that university's active university admins.
     */
    public function notifyManagers(?int $universityId, string $dedupeKey, string $title, string $body, string $type, ?string $url = null, array $metadata = [], ?User $actor = null): void
    {
        $recipients = User::where('is_active', true)
            ->where(function ($q) use ($universityId) {
                $q->where('role', 'admin');
                if ($universityId !== null) {
                    $q->orWhere(fn ($w) => $w->where('role', 'university_admin')->where('university_id', $universityId));
                }
            })
            ->get();

        foreach ($recipients as $recipient) {
            $this->sendOnce($recipient, $dedupeKey, $title, $body, $type, $url, $metadata, $actor, $universityId);
        }
    }

    public function unreadCount(User $user): int
    {
        return Notification::where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    public function markRead(User $user, Notification $notification): bool
    {
        if ((string) $notification->notifiable_type !== User::class || (int) $notification->notifiable_id !== (int) $user->id) {
            return false;
        }
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }
        $this->audits->log($user, 'notification_read', $user, 'notification', $user->id);
        return true;
    }

    public function markAllRead(User $user): int
    {
        $count = Notification::where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        if ($count > 0) {
            $this->audits->log($user, 'notification_read_all', $user, 'notification', $user->id, null, ['count' => $count]);
        }
        return $count;
    }
}
