<?php

namespace App\Http\Controllers;

use App\Models\StudentQuery;
use App\Models\StudentQueryReply;
use App\Models\User;
use App\Services\CommunicationAuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentQueryController extends Controller
{
    public function __construct(
        private NotificationService $notifications,
        private CommunicationAuditService $audits
    ) {
    }

    // ------------------------------------------------------------------
    // Student
    // ------------------------------------------------------------------

    public function index()
    {
        $queries = StudentQuery::query()
            ->where('student_id', auth()->id())
            ->latest('updated_at')
            ->get();

        return view('student.queries.index', compact('queries'));
    }

    public function create()
    {
        return view('student.queries.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:5000',
        ]);

        $student = auth()->user();

        $query = DB::transaction(function () use ($validated, $student) {
            $query = StudentQuery::create([
                'student_id' => $student->id,
                'subject' => $validated['subject'],
                'status' => 'open',
            ]);

            StudentQueryReply::create([
                'student_query_id' => $query->id,
                'sender_id' => $student->id,
                'message' => $validated['message'],
                'created_at' => now(),
            ]);

            return $query;
        });

        // Notify every Super Admin (central admins only — never teachers
        // or university admins), at most once per admin per query.
        foreach (User::where('role', 'admin')->get() as $admin) {
            $this->notifications->sendOnce(
                $admin,
                'student_query_created:' . $query->id,
                'New student query',
                'A student has submitted a new query.',
                'student_query_created',
                route('admin.queries.show', $query),
                [
                    'student_query_id' => $query->id,
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'query_subject' => $query->subject,
                    'email_template' => 'emails.student-query-response',
                ],
                $student
            );
        }

        $this->audits->log($student, 'student_query_created', null, 'student_query', $query->id, $student->university_id, [
            'status' => 'open',
            'student_id' => $student->id,
        ]);

        return redirect()->route('student.queries.show', $query)
            ->with('success', 'Your query has been submitted.');
    }

    public function show(StudentQuery $query)
    {
        $this->ensureOwn($query);

        return view('student.queries.show', [
            'query' => $query->load('replies.sender'),
        ]);
    }

    public function reply(Request $request, StudentQuery $query)
    {
        $this->ensureOwn($query);

        $validated = $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        if ($query->isResolved()) {
            throw ValidationException::withMessages([
                'message' => 'This query is resolved and can no longer receive follow-ups.',
            ]);
        }

        $student = auth()->user();

        $reply = DB::transaction(function () use ($query, $validated, $student) {
            $reply = StudentQueryReply::create([
                'student_query_id' => $query->id,
                'sender_id' => $student->id,
                'message' => $validated['message'],
                'created_at' => now(),
            ]);

            $query->update(['status' => 'open']);

            return [$query, $reply];
        });
        [$query, $reply] = $reply;

        foreach (User::where('role', 'admin')->get() as $admin) {
            $this->notifications->sendOnce(
                $admin,
                'student_query_reply:' . $reply->id,
                'Student follow-up on a query',
                'A student sent a follow-up on a query.',
                'student_query_reply',
                route('admin.queries.show', $query),
                [
                    'student_query_id' => $query->id,
                    'reply_id' => $reply->id,
                    'student_name' => $student->name,
                    'query_subject' => $query->subject,
                    'email_template' => 'emails.student-query-response',
                ],
                $student
            );
        }

        $this->audits->log($student, 'student_query_reply', null, 'student_query', $query->id, $student->university_id, [
            'status' => 'open',
            'student_id' => $student->id,
        ]);

        return redirect()->route('student.queries.show', $query);
    }

    // ------------------------------------------------------------------
    // Super Admin
    // ------------------------------------------------------------------

    public function adminIndex(Request $request)
    {
        $this->ensureAdmin();

        $status = $request->query('status');
        $queries = StudentQuery::query()
            ->with('student')
            ->when(in_array($status, StudentQuery::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest('updated_at')
            ->get();

        return view('admin.queries.index', compact('queries'));
    }

    public function adminShow(StudentQuery $query)
    {
        $this->ensureAdmin();

        return view('admin.queries.show', [
            'query' => $query->load(['student', 'replies.sender']),
        ]);
    }

    public function adminReply(Request $request, StudentQuery $query)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        if ($query->isResolved()) {
            throw ValidationException::withMessages([
                'message' => 'This query is resolved. Reopen it before sending another response.',
            ]);
        }

        $admin = auth()->user();
        $student = $query->student;

        $reply = DB::transaction(function () use ($query, $validated, $admin) {
            $reply = StudentQueryReply::create([
                'student_query_id' => $query->id,
                'sender_id' => $admin->id,
                'message' => $validated['message'],
                'created_at' => now(),
            ]);

            $query->update(['status' => 'replied']);

            return $reply;
        });

        if ($student) {
            $this->notifications->sendOnce(
                $student,
                'student_query_replied:' . $reply->id,
                'Super Admin replied to your query',
                'The Super Admin responded to your query.',
                'student_query_replied',
                route('student.queries.show', $query),
                [
                    'student_query_id' => $query->id,
                    'reply_id' => $reply->id,
                    'student_name' => $student->name,
                    'query_subject' => $query->subject,
                    'reply_excerpt' => \Illuminate\Support\Str::limit(trim($validated['message']), 300),
                    'email_template' => 'emails.student-query-response',
                ],
                $admin
            );
        }

        $this->audits->log($admin, 'student_query_reply', $student, 'student_query', $query->id, $student?->university_id, [
            'status' => 'replied',
            'student_id' => $query->student_id,
        ]);

        return redirect()->route('admin.queries.show', $query);
    }

    public function resolve(StudentQuery $query)
    {
        $this->ensureAdmin();

        $query->update(['status' => 'resolved']);

        $this->audits->log(auth()->user(), 'student_query_resolved', $query->student, 'student_query', $query->id, $query->student?->university_id, [
            'status' => 'resolved',
            'student_id' => $query->student_id,
        ]);

        return redirect()->route('admin.queries.show', $query)
            ->with('success', 'Query marked as resolved.');
    }

    public function reopen(StudentQuery $query)
    {
        $this->ensureAdmin();

        $query->update(['status' => 'open']);

        $this->audits->log(auth()->user(), 'student_query_reopened', $query->student, 'student_query', $query->id, $query->student?->university_id, [
            'status' => 'open',
            'student_id' => $query->student_id,
        ]);

        return redirect()->route('admin.queries.show', $query)
            ->with('success', 'Query reopened.');
    }

    private function ensureOwn(StudentQuery $query): void
    {
        abort_unless((int) $query->student_id === (int) auth()->id(), 404);
    }

    private function ensureAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }
}
