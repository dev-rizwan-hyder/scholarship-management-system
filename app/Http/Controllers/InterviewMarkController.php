<?php

namespace App\Http\Controllers;

use App\Models\InterviewMark;
use App\Models\Panel;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InterviewMarkController extends Controller
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = $this->validatedPerPage($request);

        $query = InterviewMark::with(['student', 'panel'])
            ->when($user->isUniversityAdmin(), fn ($q) => $q->whereHas('student.studentProfile', fn ($w) => $w->where('university_id', $user->university_id)))
            ->when($request->filled('panel_id'), fn ($q) => $q->where('panel_id', (int) $request->input('panel_id')))
            ->when($request->filled('student_id'), fn ($q) => $q->where('student_id', (int) $request->input('student_id')))
            ->orderByDesc('id');

        if ($user->isTeacher()) {
            $panelIds = $user->teacherPanels()->pluck('panel_id');
            $query->whereIn('panel_id', $panelIds);
        } elseif ($user->isStudent()) {
            $query->where('student_id', $user->id);
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->isTeacher() && !$user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
            'panel_id' => 'required|exists:panels,id',
            'marks' => 'required|integer|min:0|max:100',
        ]);

        $panel = Panel::findOrFail($validated['panel_id']);
        
        if ($user->isTeacher() && !$panel->teacherPanels()->where('teacher_id', $user->id)->exists()) {
            return response()->json(['message' => 'Not assigned to this panel'], 403);
        }

        $interviewMark = InterviewMark::updateOrCreate(
            [
                'student_id' => $validated['student_id'],
                'panel_id' => $validated['panel_id'],
            ],
            ['marks' => $validated['marks']]
        );

        $this->notifyInterviewMark($interviewMark, $user);

        return response()->json($interviewMark->load('student', 'panel'), 201);
    }

    public function show(InterviewMark $interviewMark)
    {
        $user = Auth::user();

        if ($user->isTeacher()) {
            // Phase 5: panel membership required (mirrors update/destroy).
            if (!$interviewMark->panel?->teacherPanels()->where('teacher_id', $user->id)->exists()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        } elseif ($user->isUniversityAdmin()) {
            $owns = $interviewMark->student?->studentProfile?->university_id !== null
                && (int) $interviewMark->student->studentProfile->university_id === (int) $user->university_id;
            if (!$owns) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        } elseif (!$user->isAdmin() && $interviewMark->student_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($interviewMark->load('student', 'panel'));
    }

    public function update(Request $request, InterviewMark $interviewMark)
    {
        $user = Auth::user();

        // Final audit: teachers may only edit marks on panels they belong
        // to (mirrors store()); previously any teacher could edit any mark.
        if (!$user->isAdmin()
            && (!$user->isTeacher() || !$interviewMark->panel?->teacherPanels()->where('teacher_id', $user->id)->exists())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'marks' => 'required|integer|min:0|max:100',
        ]);

        $interviewMark->update($validated);
        $this->notifyInterviewMark($interviewMark, $user);
        return response()->json($interviewMark->load('student', 'panel'));
    }

    private function notifyInterviewMark(InterviewMark $mark, $actor): void
    {
        $student = $mark->student;
        if (!$student) {
            return;
        }
        $this->notifications->sendOnce(
            $student,
            'interview_mark:' . $mark->id . ':' . $mark->marks,
            'Interview mark recorded',
            'Your interview mark (' . $mark->panel?->panel_name . ') was recorded: ' . $mark->marks . '.',
            'interview',
            null,
            ['interview_mark_id' => $mark->id, 'panel_id' => $mark->panel_id],
            $actor
        );
        $this->notifications->notifyManagers(
            $student->studentProfile?->university_id ? (int) $student->studentProfile->university_id : null,
            'interview_mark_recorded:' . $mark->id . ':' . $mark->marks,
            'Interview mark recorded',
            $student->name . ' received an interview mark of ' . $mark->marks . '.',
            'interview',
            null,
            ['interview_mark_id' => $mark->id, 'student_id' => $student->id],
            $actor
        );
    }

    public function destroy(InterviewMark $interviewMark)
    {
        $user = Auth::user();

        if (!$user->isAdmin()
            && (!$user->isTeacher() || !$interviewMark->panel?->teacherPanels()->where('teacher_id', $user->id)->exists())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        $interviewMark->delete();
        return response()->json(null, 204);
    }
}