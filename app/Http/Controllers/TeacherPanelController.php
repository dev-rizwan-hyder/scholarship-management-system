<?php

namespace App\Http\Controllers;

use App\Models\TeacherPanel;
use App\Models\Panel;
use App\Models\TeacherStudent;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeacherPanelController extends Controller
{
    // API methods
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = $this->validatedPerPage($request);

        if ($user->isStudent()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = TeacherPanel::with(['teacher', 'panel'])
            ->when($user->isTeacher(), fn ($q) => $q->where('teacher_id', $user->id))
            ->when($user->isUniversityAdmin(), function ($q) use ($user) {
                // Panels of teachers assigned to this university's students.
                $q->whereHas('teacher.assignedStudents.student.studentProfile', fn ($w) => $w->where('university_id', $user->university_id));
            })
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', (int) $request->input('teacher_id')))
            ->when($request->filled('panel_id'), fn ($q) => $q->where('panel_id', (int) $request->input('panel_id')))
            ->orderByDesc('id');

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        if (!Auth::user()?->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'teacher_id' => 'required|exists:users,id',
            'panel_id' => 'required|exists:panels,id',
        ]);

        $teacher = User::findOrFail($validated['teacher_id']);
        if (!$teacher->isTeacher()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'User is not a teacher'], 400);
            }
            return back()->withErrors(['message' => 'User is not a teacher']);
        }

        $teacherPanel = TeacherPanel::firstOrCreate($validated);

        // Phase 5.2: notify the teacher (portal + email) only when the
        // panel assignment is newly created. If the teacher already has
        // assigned students and this panel carries a schedule, those
        // students now receive their interview invitation.
        if ($teacherPanel->wasRecentlyCreated) {
            $this->notifyTeacherPanelAssigned($teacher, $teacherPanel->panel, 'teacher_panel_assigned:' . $teacherPanel->id, Auth::user());
            $this->notifyAssignedStudentsOfInvitation($teacher, $teacherPanel->panel, Auth::user());
        }

        if ($request->expectsJson()) {
            return response()->json($teacherPanel->load('teacher', 'panel'), 201);
        }

        return redirect()->route('admin.panels.index')->with('success', 'Panelist assigned to panel successfully!');
    }

    public function show(TeacherPanel $teacherPanel)
    {
        $user = Auth::user();
        if ($user->isStudent()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->isTeacher() && (int) $teacherPanel->teacher_id !== (int) $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->isUniversityAdmin()) {
            $inScope = TeacherStudent::where('teacher_id', $teacherPanel->teacher_id)
                ->whereHas('student.studentProfile', fn ($q) => $q->where('university_id', $user->university_id))
                ->exists();
            if (!$inScope) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }
        return response()->json($teacherPanel->load('teacher', 'panel'));
    }

    public function update(Request $request, TeacherPanel $teacherPanel)
    {
        if (!Auth::user()?->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'teacher_id' => 'sometimes|required|exists:users,id',
            'panel_id' => 'sometimes|required|exists:panels,id',
        ]);

        $teacherId = $validated['teacher_id'] ?? $teacherPanel->teacher_id;
        $panelId = $validated['panel_id'] ?? $teacherPanel->panel_id;

        $teacher = User::findOrFail($teacherId);
        if (!$teacher->isTeacher()) {
            return response()->json(['message' => 'User is not a teacher'], 400);
        }

        $duplicate = TeacherPanel::where('teacher_id', $teacherId)
            ->where('panel_id', $panelId)
            ->where('id', '!=', $teacherPanel->id)
            ->exists();
        if ($duplicate) {
            return response()->json(['message' => 'Panelist is already assigned to this panel'], 409);
        }

        $oldTeacherId = (int) $teacherPanel->teacher_id;
        $oldPanelId = (int) $teacherPanel->panel_id;
        $oldTeacher = User::find($oldTeacherId);
        $oldPanel = Panel::find($oldPanelId);
        $changed = $oldTeacherId !== (int) $teacherId || $oldPanelId !== (int) $panelId;

        $teacherPanel->update(['teacher_id' => $teacherId, 'panel_id' => $panelId]);

        // Phase 5.2: reassignment — notify the new teacher, and cancel
        // the old teacher's assignment when the teacher changed.
        if ($changed) {
            if ($oldTeacher && $oldTeacherId !== (int) $teacher->id) {
                app(NotificationService::class)->sendOnce(
                    $oldTeacher,
                    'teacher_panel_unassigned:' . $teacherPanel->id . ':' . $oldTeacherId . ':' . $oldPanelId . ':' . $teacherId . ':' . $panelId,
                    'Interview panel assignment cancelled',
                    'You are no longer assigned to the interview panel ' . ($oldPanel?->panel_name ?? '') . '.',
                    'teacher_panel_unassigned',
                    null,
                    [
                        'panel_name' => $oldPanel?->panel_name,
                        'teacher_name' => $oldTeacher->name,
                        'email_template' => 'emails.interview-assignment',
                    ],
                    Auth::user()
                );
            }

            $this->notifyTeacherPanelAssigned(
                $teacher,
                $teacherPanel->panel,
                'teacher_panel_reassigned:' . $teacherPanel->id . ':' . $teacherId . ':' . $panelId,
                Auth::user()
            );
            $this->notifyAssignedStudentsOfInvitation($teacher, $teacherPanel->panel, Auth::user());
        }

        return response()->json($teacherPanel->load('teacher', 'panel'));
    }

    public function destroy(TeacherPanel $teacherPanel)
    {
        if (!Auth::user()?->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $teacher = $teacherPanel->teacher;
        $panel = $teacherPanel->panel;
        $teacherPanelId = $teacherPanel->id;

        $teacherPanel->delete();

        // Phase 5.2: panel-assignment cancellation to the teacher.
        if ($teacher) {
            app(NotificationService::class)->sendOnce(
                $teacher,
                'teacher_panel_removed:' . $teacherPanelId,
                'Interview panel assignment cancelled',
                'You are no longer assigned to the interview panel ' . ($panel?->panel_name ?? '') . '.',
                'teacher_panel_removed',
                null,
                [
                    'panel_name' => $panel?->panel_name,
                    'teacher_name' => $teacher->name,
                    'email_template' => 'emails.interview-assignment',
                ],
                Auth::user()
            );
        }

        return response()->json(null, 204);
    }

    private function notifyTeacherPanelAssigned(User $teacher, ?Panel $panel, string $dedupeKey, $actor): void
    {
        $hasSchedule = $panel && $panel->panel_date && $panel->panel_start && $panel->panel_end;
        $metadata = [
            'panel_name' => $panel?->panel_name,
            'teacher_name' => $teacher->name,
            'email_template' => 'emails.interview-assignment',
        ];
        $body = 'You have been assigned to the interview panel ' . ($panel?->panel_name ?? '') . '.';
        if ($hasSchedule) {
            $metadata['panel_date'] = \Carbon\Carbon::parse($panel->panel_date)->format('d M Y');
            $metadata['panel_start'] = \Carbon\Carbon::parse($panel->panel_start)->format('h:i A');
            $metadata['panel_end'] = \Carbon\Carbon::parse($panel->panel_end)->format('h:i A');
            $metadata['instructions'] = 'Please check the Scholarship Portal for the venue and interview instructions.';
            $body .= ' The panel is scheduled on ' . $metadata['panel_date'] . ' from ' . $metadata['panel_start'] . ' to ' . $metadata['panel_end'] . '.';
        }

        app(NotificationService::class)->sendOnce(
            $teacher,
            $dedupeKey,
            'Interview panel assignment',
            $body,
            'teacher_panel_assigned',
            null,
            $metadata,
            $actor
        );
    }

    /**
     * Students already assigned to this teacher receive an invitation
     * when the teacher's panel has an actual schedule. Uses the same
     * dedupe key as TeacherStudent assignment, so no duplicate sends.
     */
    private function notifyAssignedStudentsOfInvitation(User $teacher, ?Panel $panel, $actor): void
    {
        if (!$panel || !$panel->panel_date || !$panel->panel_start || !$panel->panel_end) {
            return;
        }

        $students = User::where('role', 'student')
            ->whereHas('teacherAssignments', fn ($q) => $q->where('teacher_id', $teacher->id))
            ->get();

        $date = \Carbon\Carbon::parse($panel->panel_date)->format('d M Y');
        $start = \Carbon\Carbon::parse($panel->panel_start)->format('h:i A');
        $end = \Carbon\Carbon::parse($panel->panel_end)->format('h:i A');

        foreach ($students as $student) {
            app(NotificationService::class)->sendOnce(
                $student,
                'panel_assigned:' . $teacher->id . ':' . $student->id . ':' . $panel->id,
                'Interview panel assigned',
                "Your interview is scheduled with {$teacher->name} in {$panel->panel_name} on {$date} from {$start} to {$end}.",
                'panel_assigned',
                route('student.dashboard'),
                [
                    'teacher_id' => $teacher->id,
                    'panel_id' => $panel->id,
                    'teacher_name' => $teacher->name,
                    'panel_name' => $panel->panel_name,
                    'student_name' => $student->name,
                    'panel_date' => $date,
                    'panel_start' => $start,
                    'panel_end' => $end,
                    'instructions' => 'Please check the Scholarship Portal for the venue and interview instructions.',
                    'email_template' => 'emails.interview-invitation',
                ],
                $actor
            );
        }
    }

    // Note: GET /admin/assign-teacher (interview assignment page) is served
    // by TeacherStudentController::interviewAssignmentPage; this controller
    // keeps the panelist-linking endpoint (POST /assign-teacher).

    // Web view methods for Teacher
    public function teacherIndex()
    {
        $teacherId = Auth::id();
        $panels = Panel::with('university')->whereHas('teacherPanels', fn($q) => $q->where('teacher_id', $teacherId))
            ->orderBy('panel_start')
            ->get();

        // teacher_student has no panel_id, so per-panel student counts are the
        // teacher's assigned-student total (same value shown for each panel).
        $studentsCount = TeacherStudent::where('teacher_id', $teacherId)->count();
        $panels->each(fn($panel) => $panel->students_count = $studentsCount);

        return view('teacher.my-panels', compact('panels'));
    }
}
