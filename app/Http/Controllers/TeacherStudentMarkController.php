<?php

namespace App\Http\Controllers;

use App\Models\TeacherStudentMark;
use App\Models\User;
use App\Models\TeacherStudent;
use App\Services\CommunicationAuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeacherStudentMarkController extends Controller
{
    public function __construct(
        private NotificationService $notifications,
        private CommunicationAuditService $audits,
        private \App\Services\ScholarshipWorkflowService $workflow,
    ) {
    }

    // API methods
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = $this->validatedPerPage($request);

        $query = TeacherStudentMark::with(['teacher', 'student'])
            ->when($request->filled('student_id'), fn ($q) => $q->where('student_id', (int) $request->input('student_id')))
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', (int) $request->input('teacher_id')))
            ->orderByDesc('id');

        if ($user->isAdmin()) {
            // all
        } elseif ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        } elseif ($user->isUniversityAdmin()) {
            $query->whereHas('student.studentProfile', fn ($q) => $q->where('university_id', $user->university_id));
        } else {
            $query->where('student_id', $user->id);
        }

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        // Panelist "Interview Marks" page: assigned students + their marks
        if ($user->isTeacher()) {
            return view('teacher.total-marks', ['students' => $this->teacherAssessmentRows($user)]);
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        
        // Only the assigned teacher creates an assessment. (Admins previously
        // reached this path and created a mark row under their own id, which
        // the merit calculation then averaged in as an extra assessor.)
        // Admin corrections use update() on the teacher's existing row.
        if (!$user->isTeacher()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Only the assigned teacher can enter interview marks.'], 403);
            }
            return back()->withErrors(['message' => 'Only the assigned teacher can enter interview marks.']);
        }

        $request->validate(['student_id' => 'required|exists:users,id']);
        $max = $this->workflow->interviewMaxPerQuestion((int) $request->input('student_id'));
        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
            'q1' => "nullable|integer|min:0|max:{$max}",
            'q2' => "nullable|integer|min:0|max:{$max}",
            'q3' => "nullable|integer|min:0|max:{$max}",
        ]);

        if ($user->isTeacher()) {
            $assignment = TeacherStudent::where('teacher_id', $user->id)
                ->where('student_id', $validated['student_id'])
                ->first();
            
            if (!$assignment) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Student not assigned to you'], 403);
                }
                return back()->withErrors(['message' => 'Student not assigned to you']);
            }
        }

        // Phase 4.1: blank = unassessed (NULL). Never coerce blank to 0 —
        // an explicit 0 submitted by the teacher stays 0 (awarded zero).
        $q1 = $validated['q1'] ?? null;
        $q2 = $validated['q2'] ?? null;
        $q3 = $validated['q3'] ?? null;

        $existing = TeacherStudentMark::where('teacher_id', $user->id)
            ->where('student_id', $validated['student_id'])
            ->first();
        $wasComplete = $existing?->isComplete() ?? false;

        $marks = TeacherStudentMark::updateOrCreate(
            [
                'teacher_id' => $user->id,
                'student_id' => $validated['student_id'],
            ],
            [
                'q1' => $q1,
                'q2' => $q2,
                'q3' => $q3,
                'total' => ($q1 ?? 0) + ($q2 ?? 0) + ($q3 ?? 0),
            ]
        );

        $this->notifyIfBecameComplete($marks, $wasComplete, $user);

        if ($request->expectsJson()) {
            return response()->json($marks->load('teacher', 'student'), 201);
        }
        
        $message = $marks->isComplete()
            ? 'Marks submitted successfully! Assessment complete.'
            : 'Partial marks saved. Assessment still incomplete — pending: Q' . implode(', Q', $marks->pendingQuestions()) . '.';

        return redirect()->route('teacher.marks.index')->with('success', $message);
    }

    public function show(TeacherStudentMark $teacherStudentMark)
    {
        $user = Auth::user();
        
        if (!$user->isAdmin() && $teacherStudentMark->teacher_id !== $user->id && $teacherStudentMark->student_id !== $user->id) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }
        
        return response()->json($teacherStudentMark->load('teacher', 'student'));
    }

    public function update(Request $request, TeacherStudentMark $teacherStudentMark)
    {
        $user = Auth::user();

        // Ownership (final audit): a teacher may only modify their own mark
        // rows; admins may correct any row. Previously any teacher could
        // alter another teacher's assessment via the API.
        if (!$user->isAdmin() && ($user->role !== 'teacher' || $teacherStudentMark->teacher_id !== $user->id)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $max = $this->workflow->interviewMaxPerQuestion((int) $teacherStudentMark->student_id);
        $validated = $request->validate([
            'q1' => "nullable|integer|min:0|max:{$max}",
            'q2' => "nullable|integer|min:0|max:{$max}",
            'q3' => "nullable|integer|min:0|max:{$max}",
        ]);

        // Phase 4.1: a present-but-blank field clears the question back to
        // unassessed (NULL); an absent field leaves the stored value alone.
        // An explicit 0 is preserved as an awarded zero.
        $q1 = array_key_exists('q1', $validated) ? $validated['q1'] : $teacherStudentMark->q1;
        $q2 = array_key_exists('q2', $validated) ? $validated['q2'] : $teacherStudentMark->q2;
        $q3 = array_key_exists('q3', $validated) ? $validated['q3'] : $teacherStudentMark->q3;
        $wasComplete = $teacherStudentMark->isComplete();

        $teacherStudentMark->update([
            'q1' => $q1,
            'q2' => $q2,
            'q3' => $q3,
            'total' => ($q1 ?? 0) + ($q2 ?? 0) + ($q3 ?? 0),
        ]);

        $this->notifyIfBecameComplete($teacherStudentMark, $wasComplete, $user);

        if ($request->expectsJson()) {
            return response()->json($teacherStudentMark->load('teacher', 'student'));
        }
        
        $message = $teacherStudentMark->isComplete()
            ? 'Marks updated successfully! Assessment complete.'
            : 'Partial marks saved. Assessment still incomplete — pending: Q' . implode(', Q', $teacherStudentMark->pendingQuestions()) . '.';

        return redirect()->back()->with('success', $message);
    }

    public function destroy(TeacherStudentMark $teacherStudentMark)
    {
        $user = Auth::user();
        
        if (!$user->isAdmin() && $teacherStudentMark->teacher_id !== $user->id) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }
        
        $teacherStudentMark->delete();
        
        if (request()->expectsJson()) {
            return response()->json(null, 204);
        }
        
        return redirect()->back()->with('success', 'Marks deleted successfully!');
    }

    // Web view methods for Teacher
    public function create(User $student)
    {
        $user = Auth::user();
        $assignment = TeacherStudent::where('teacher_id', $user->id)
            ->where('student_id', $student->id)
            ->first();
        
        if (!$assignment && !$user->isAdmin()) {
            abort(403);
        }
        
        $existingMarks = TeacherStudentMark::where('teacher_id', $user->id)
            ->where('student_id', $student->id)
            ->first();
        
        $maxPerQuestion = $this->workflow->interviewMaxPerQuestion((int) $student->id);
        $panel = $assignment?->resolvedPanel();

        return view('teacher.marks-students', compact('student', 'existingMarks', 'maxPerQuestion', 'panel'));
    }

    /** Old "Total Marks" URL: the same list now lives on the Interview Marks page. */
    public function totalMarks()
    {
        return redirect()->route('teacher.marks.index');
    }

    /** The teacher's assigned students with their own assessment status and correct maximum. */
    private function teacherAssessmentRows(User $user)
    {
        return TeacherStudent::where('teacher_id', $user->id)
            ->with([
                'student.applications' => fn ($q) => $q->with('scholarship')->orderByRaw("CASE WHEN status = 'Approved' THEN 0 ELSE 1 END")->orderByDesc('id'),
                'panel.university', 'teacher.teacherPanels.panel.university',
                'student.marks' => fn ($q) => $q->where('teacher_id', $user->id),
            ])
            ->get()
            ->filter(fn ($ts) => $ts->student !== null)
            ->map(function ($ts) {
                $mark = $ts->student->marks->first();
                $max = $this->workflow->interviewMaxPerQuestion((int) $ts->student_id);
                $ts->student->total = $mark?->total ?? 0;
                $ts->assessment = [
                    'mark' => $mark,
                    'status' => !$mark || $mark->markedCount() === 0 ? 'Not Started' : ($mark->isComplete() ? 'Completed' : 'In Progress'),
                    'badge' => !$mark || $mark->markedCount() === 0 ? 'secondary' : ($mark->isComplete() ? 'success' : 'warning text-dark'),
                    'marked' => $mark?->markedCount() ?? 0,
                    'total' => $mark?->total ?? 0,
                    'max_total' => 3 * $max,
                ];
                return $ts;
            })
            ->values();
    }

    private function notifyIfBecameComplete(TeacherStudentMark $marks, bool $wasComplete, $actor): void
    {
        if ($wasComplete || !$marks->isComplete()) {
            return;
        }
        $student = $marks->student;
        if (!$student) {
            return;
        }
        $universityId = $student->studentProfile?->university_id ? (int) $student->studentProfile->university_id : null;
        $this->notifications->sendOnce(
            $student,
            'interview_assessed:' . $marks->id . ':' . $marks->total,
            'Interview assessment complete',
            'Your interview assessment by ' . ($marks->teacher?->name ?? 'a teacher') . ' is complete.',
            'interview',
            null,
            ['teacher_student_mark_id' => $marks->id],
            $actor,
            $universityId
        );
        $this->notifications->notifyManagers(
            $universityId,
            'interview_completed:' . $marks->id . ':' . $marks->total,
            'Interview assessment complete',
            $student->name . "'s interview assessment is complete.",
            'interview',
            null,
            ['teacher_student_mark_id' => $marks->id, 'student_id' => $student->id],
            $actor
        );
        $this->audits->log($actor, 'interview_assessment_completed', $student, 'teacher_student_mark', $marks->id, $universityId);
    }
}