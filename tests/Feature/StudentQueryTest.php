<?php

namespace Tests\Feature;

use App\Models\CommunicationAudit;
use App\Models\Notification;
use App\Models\StudentQuery;
use App\Models\StudentQueryReply;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Student Queries (replacing Phase 5 messaging): students ↔ Super Admin
 * only. University admins and teachers have no access. Notifications are
 * deduped per recipient/event and audit metadata never stores content.
 */
class StudentQueryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student1;
    private User $student2;
    private User $uniAdmin;
    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $university = University::create([
            'name' => 'Query University', 'code' => 'QU1', 'type' => 'public', 'status' => 'active',
        ]);

        $this->admin = $this->makeUser('admin@queries.test', 'admin');
        $this->student1 = $this->makeUser('s1@queries.test', 'student');
        $this->student2 = $this->makeUser('s2@queries.test', 'student');
        $this->uniAdmin = $this->makeUser('uni@queries.test', 'university_admin', $university->id);
        $this->teacher = $this->makeUser('teacher@queries.test', 'teacher');
    }

    private function makeUser(string $email, string $role, ?int $universityId = null): User
    {
        return User::create([
            'name' => ucfirst(strtok($email, '@')) . ' User',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
            'university_id' => $universityId,
        ]);
    }

    private function submitQuery(User $student, string $subject = 'Fee question', string $message = 'When is the fee deadline?'): StudentQuery
    {
        $this->actingAs($student)->post(route('student.queries.store'), [
            'subject' => $subject,
            'message' => $message,
        ])->assertRedirect();

        return StudentQuery::where('student_id', $student->id)->latest('id')->firstOrFail();
    }

    private function notificationsFor(User $user, ?string $dedupePrefix = null)
    {
        $query = Notification::where('notifiable_type', User::class)->where('notifiable_id', $user->id);
        if ($dedupePrefix !== null) {
            $query->where('dedupe_key', 'like', $dedupePrefix . '%');
        }
        return $query;
    }

    public function test_student_can_submit_and_view_own_query(): void
    {
        $query = $this->submitQuery($this->student1);

        $this->assertSame('open', $query->status);
        $this->assertSame('Fee question', $query->subject);
        $this->assertDatabaseHas('student_query_replies', [
            'student_query_id' => $query->id,
            'sender_id' => $this->student1->id,
            'message' => 'When is the fee deadline?',
        ]);

        $this->actingAs($this->student1)->get(route('student.queries.index'))
            ->assertOk()->assertSee('Fee question');
        $this->actingAs($this->student1)->get(route('student.queries.show', $query))
            ->assertOk()->assertSee('When is the fee deadline?');
        $this->actingAs($this->student1)->get(route('student.queries.create'))
            ->assertOk();
    }

    public function test_student_index_shows_only_own_queries(): void
    {
        $this->submitQuery($this->student1, 'Student one subject');
        $this->submitQuery($this->student2, 'Student two subject');

        $this->actingAs($this->student1)->get(route('student.queries.index'))
            ->assertOk()->assertSee('Student one subject')->assertDontSee('Student two subject');
    }

    public function test_student_cannot_view_or_reply_to_another_students_query(): void
    {
        $query = $this->submitQuery($this->student1);

        $this->actingAs($this->student2)->get(route('student.queries.show', $query))
            ->assertNotFound();
        $this->actingAs($this->student2)->post(route('student.queries.reply', $query), [
            'message' => 'Intruding reply',
        ])->assertNotFound();

        $this->assertSame(1, StudentQueryReply::where('student_query_id', $query->id)->count());
    }

    public function test_student_can_follow_up_on_unresolved_query_and_status_reopens(): void
    {
        $query = $this->submitQuery($this->student1);

        // Admin replies -> status replied.
        $this->actingAs($this->admin)->post(route('admin.queries.reply', $query), [
            'message' => 'The deadline is Friday.',
        ])->assertRedirect(route('admin.queries.show', $query));
        $this->assertSame('replied', $query->fresh()->status);

        // Student follow-up is allowed and moves status back to open.
        $this->actingAs($this->student1)->post(route('student.queries.reply', $query), [
            'message' => 'Thank you, one more question.',
        ])->assertRedirect(route('student.queries.show', $query));
        $this->assertSame('open', $query->fresh()->status);
        $this->assertDatabaseHas('student_query_replies', [
            'student_query_id' => $query->id, 'sender_id' => $this->student1->id,
            'message' => 'Thank you, one more question.',
        ]);
    }

    public function test_student_cannot_reply_to_resolved_query(): void
    {
        $query = $this->submitQuery($this->student1);
        $query->update(['status' => 'resolved']);

        $this->actingAs($this->student1)->post(route('student.queries.reply', $query), [
            'message' => 'Hello?',
        ])->assertSessionHasErrors(['message']);
        $this->assertStringContainsString('resolved', session('errors')->first('message'));
        $this->assertSame(1, StudentQueryReply::where('student_query_id', $query->id)->count());
    }

    public function test_query_validation_rules(): void
    {
        $this->actingAs($this->student1)->post(route('student.queries.store'), [])
            ->assertSessionHasErrors(['subject', 'message']);

        $this->actingAs($this->student1)->post(route('student.queries.store'), [
            'subject' => str_repeat('a', 151),
            'message' => str_repeat('b', 5001),
        ])->assertSessionHasErrors(['subject', 'message']);

        $this->assertSame(0, StudentQuery::count());
    }

    public function test_admin_can_list_filter_view_reply_resolve_and_reopen(): void
    {
        $open = $this->submitQuery($this->student1, 'Open subject');
        $replied = $this->submitQuery($this->student2, 'Replied subject');
        $replied->update(['status' => 'replied']);
        $resolved = $this->submitQuery($this->student1, 'Resolved subject');
        $resolved->update(['status' => 'resolved']);

        // Unfiltered list shows all; status filter narrows correctly.
        $this->actingAs($this->admin)->get(route('admin.queries.index'))
            ->assertOk()->assertSee('Open subject')->assertSee('Replied subject')->assertSee('Resolved subject');
        $this->actingAs($this->admin)->get(route('admin.queries.index', ['status' => 'open']))
            ->assertOk()->assertSee('Open subject')->assertDontSee('Replied subject')->assertDontSee('Resolved subject');
        $this->actingAs($this->admin)->get(route('admin.queries.index', ['status' => 'resolved']))
            ->assertOk()->assertSee('Resolved subject')->assertDontSee('Open subject');

        // Admin detail renders the thread.
        $this->actingAs($this->admin)->get(route('admin.queries.show', $open))
            ->assertOk()->assertSee('Open subject')->assertSee('When is the fee deadline?');

        // Admin reply sets status replied.
        $this->actingAs($this->admin)->post(route('admin.queries.reply', $open), [
            'message' => 'Admin answer.',
        ])->assertRedirect(route('admin.queries.show', $open));
        $this->assertSame('replied', $open->fresh()->status);

        // Resolve, then admin cannot reply until reopened.
        $this->actingAs($this->admin)->post(route('admin.queries.resolve', $open))
            ->assertRedirect(route('admin.queries.show', $open));
        $this->assertSame('resolved', $open->fresh()->status);
        $this->actingAs($this->admin)->post(route('admin.queries.reply', $open), [
            'message' => 'Too late?',
        ])->assertSessionHasErrors(['message']);

        // Reopen -> open, admin reply works again.
        $this->actingAs($this->admin)->post(route('admin.queries.reopen', $open))
            ->assertRedirect(route('admin.queries.show', $open));
        $this->assertSame('open', $open->fresh()->status);
        $this->actingAs($this->admin)->post(route('admin.queries.reply', $open), [
            'message' => 'After reopen.',
        ])->assertRedirect(route('admin.queries.show', $open));
        $this->assertSame('replied', $open->fresh()->status);
    }

    public function test_university_admin_and_teacher_have_no_query_access(): void
    {
        $query = $this->submitQuery($this->student1);

        foreach ([$this->uniAdmin, $this->teacher] as $user) {
            $this->actingAs($user)->get(route('admin.queries.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.queries.show', $query))->assertForbidden();
            $this->actingAs($user)->post(route('admin.queries.reply', $query), ['message' => 'x'])->assertForbidden();
            $this->actingAs($user)->post(route('admin.queries.resolve', $query))->assertForbidden();
            $this->actingAs($user)->post(route('admin.queries.reopen', $query))->assertForbidden();
            $this->actingAs($user)->get(route('student.queries.index'))->assertForbidden();
            $this->actingAs($user)->get(route('student.queries.show', $query))->assertForbidden();
            $this->actingAs($user)->post(route('student.queries.reply', $query), ['message' => 'x'])->assertForbidden();
        }

        // No replies were created by the forbidden attempts.
        $this->assertSame(1, StudentQueryReply::where('student_query_id', $query->id)->count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $query = StudentQuery::create([
            'student_id' => $this->student1->id, 'subject' => 'Guest subject', 'status' => 'open',
        ]);

        $this->get(route('student.queries.index'))->assertRedirect(route('login'));
        $this->get(route('student.queries.create'))->assertRedirect(route('login'));
        $this->get(route('student.queries.show', $query))->assertRedirect(route('login'));
        $this->get(route('admin.queries.index'))->assertRedirect(route('login'));
        $this->get(route('admin.queries.show', $query))->assertRedirect(route('login'));
    }

    public function test_notifications_are_deduped_and_sent_to_correct_recipients_only(): void
    {
        $query = $this->submitQuery($this->student1);

        // Creation: exactly one notification to the Super Admin, none to
        // the student, university admin, or teacher.
        $this->assertSame(1, $this->notificationsFor($this->admin, 'student_query_created:' . $query->id)->count());
        $this->assertSame(0, $this->notificationsFor($this->student1)->count());
        $this->assertSame(0, $this->notificationsFor($this->uniAdmin)->count());
        $this->assertSame(0, $this->notificationsFor($this->teacher)->count());

        // The notification must not contain the student's message content.
        $notification = $this->notificationsFor($this->admin, 'student_query_created:')->firstOrFail();
        $this->assertStringNotContainsString('When is the fee deadline?', $notification->data['body'] ?? '');

        // Student follow-up: admin notified once with the reply dedupe key.
        $this->actingAs($this->student1)->post(route('student.queries.reply', $query), [
            'message' => 'Follow-up text',
        ])->assertRedirect();
        $reply = StudentQueryReply::where('student_query_id', $query->id)->latest('id')->firstOrFail();
        $this->assertSame(1, $this->notificationsFor($this->admin, 'student_query_reply:' . $reply->id)->count());
        $this->assertSame(0, $this->notificationsFor($this->student1, 'student_query_reply:')->count());

        // Admin reply: student notified once; admin not notified.
        $adminNotifsBefore = $this->notificationsFor($this->admin)->count();
        $this->actingAs($this->admin)->post(route('admin.queries.reply', $query), [
            'message' => 'Admin response text',
        ])->assertRedirect();
        $adminReply = StudentQueryReply::where('student_query_id', $query->id)->latest('id')->firstOrFail();
        $this->assertSame(1, $this->notificationsFor($this->student1, 'student_query_replied:' . $adminReply->id)->count());
        $this->assertSame($adminNotifsBefore, $this->notificationsFor($this->admin)->count());

        // Resolve/reopen send no notifications.
        $totalBefore = Notification::count();
        $this->actingAs($this->admin)->post(route('admin.queries.resolve', $query))->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.queries.reopen', $query))->assertRedirect();
        $this->assertSame($totalBefore, Notification::count());
    }

    public function test_audit_metadata_never_contains_message_content(): void
    {
        $secret = 'SECRETQUERYBODY12345';
        $query = $this->submitQuery($this->student1, 'Audit subject', $secret);

        $this->actingAs($this->admin)->post(route('admin.queries.reply', $query), [
            'message' => 'SECRETREPLYBODY67890',
        ])->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.queries.resolve', $query))->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.queries.reopen', $query))->assertRedirect();

        foreach (CommunicationAudit::all() as $audit) {
            $encoded = json_encode($audit->metadata);
            $this->assertStringNotContainsString($secret, (string) $encoded, "Audit {$audit->action} leaked content");
            $this->assertStringNotContainsString('SECRETREPLYBODY67890', (string) $encoded, "Audit {$audit->action} leaked content");
        }

        $this->assertDatabaseHas('communication_audits', [
            'action' => 'student_query_created', 'subject_type' => 'student_query', 'subject_id' => $query->id,
        ]);
        $this->assertDatabaseHas('communication_audits', [
            'action' => 'student_query_reply', 'subject_type' => 'student_query', 'subject_id' => $query->id,
        ]);
        $this->assertDatabaseHas('communication_audits', [
            'action' => 'student_query_resolved', 'subject_type' => 'student_query', 'subject_id' => $query->id,
        ]);
        $this->assertDatabaseHas('communication_audits', [
            'action' => 'student_query_reopened', 'subject_type' => 'student_query', 'subject_id' => $query->id,
        ]);
        // notification_sent audits are also content-free.
        $this->assertDatabaseHas('communication_audits', ['action' => 'notification_sent']);
    }

    public function test_legacy_message_routes_are_gone(): void
    {
        $this->actingAs($this->admin)->get('/admin/messages')->assertNotFound();
        $this->actingAs($this->student1)->get('/student/inbox')->assertNotFound();
        $this->actingAs($this->admin)->getJson('/api/messages')->assertNotFound();
        $this->actingAs($this->admin)->getJson('/api/conversations')->assertNotFound();
    }
}
