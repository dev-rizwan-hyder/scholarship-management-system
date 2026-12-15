<?php

namespace App\Http\Controllers;

use App\Models\TeacherStudent;
use App\Models\Panel;
use App\Models\TeacherPanel;
use App\Models\User;
use App\Models\Application;
use App\Models\Scholarship;
use App\Models\University;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class TeacherStudentController extends Controller
{
    // API methods
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = $this->validatedPerPage($request);

        $query = TeacherStudent::with(['teacher', 'student'])->orderByDesc('id');
        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        } elseif (!$user->isAdmin()) {
            $query->where('student_id', $user->id);
        }
        $query->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', (int) $request->input('teacher_id')))
            ->when($request->filled('student_id'), fn ($q) => $q->where('student_id', (int) $request->input('student_id')));

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        // Teacher view - assigned students for a specific panel
        if ($user->isTeacher() && $request->filled('panel_id')) {
            $students = User::where('role', 'student')
                ->whereHas('teacherAssignments', fn($q) => $q->where('teacher_id', $user->id))
                ->get();
            return view('teacher.assigned-student', compact('students'));
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if (!$user->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Only admins can assign students to teachers'], 403);
            }
            return back()->withErrors(['message' => 'Only admins can assign students to teachers']);
        }

        $validated = $request->validate([
            'teacher_id' => 'required|exists:users,id',
            'student_id' => 'required|exists:users,id',
        ]);

        $teacher = User::findOrFail($validated['teacher_id']);
        $student = User::findOrFail($validated['student_id']);

        if (!$teacher->isTeacher()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'User is not a teacher'], 400);
            }
            return back()->withErrors(['message' => 'User is not a teacher']);
        }

        if (!$student->isStudent()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'User is not a student'], 400);
            }
            return back()->withErrors(['message' => 'User is not a student']);
        }

        $assignment = TeacherStudent::firstOrCreate($validated);

        // Phase 5.2: notify student + assigned teacher (portal + email) on
        // BOTH web and API paths, but only when the assignment is newly
        // created — re-saving an existing assignment sends nothing. An
        // interview *invitation* email is only sent when the teacher's
        // panel has an actual date and start/end time; otherwise the
        // assignment email states the schedule will be confirmed.
        if ($assignment->wasRecentlyCreated) {
            $resolvedPanel = $this->panelForTeacher($teacher);
            if ($resolvedPanel && !$assignment->panel_id) {
                $assignment->update(['panel_id' => $resolvedPanel->id]);
            }
            $this->notifyPanelAssignment(
                $student,
                $teacher,
                'panel_assigned:' . $teacher->id . ':' . $student->id . ':' . ($resolvedPanel?->id ?? 0),
                'teacher_student_assigned:' . $assignment->id,
                Auth::user(),
                $resolvedPanel
            );
        }

        if ($request->expectsJson()) {
            return response()->json($assignment->load('teacher', 'student'), 201);
        }

        return redirect()->route('admin.teachers.show', $teacher->id)
            ->with('msg', 'assigned');
    }

    private function panelForTeacher(User $teacher): ?Panel
    {
        return TeacherPanel::where('teacher_id', $teacher->id)
            ->with('panel')
            ->orderBy('id')
            ->first()?->panel;
    }

    /**
     * Student panel-assignment + teacher assessment-assignment
     * notifications (portal + email via NotificationService dedupe).
     * The student only receives the interview-invitation template when
     * the panel actually has a date and start/end time.
     */
    private function notifyPanelAssignment(User $student, User $teacher, string $studentDedupeKey, string $teacherDedupeKey, $actor, ?Panel $knownPanel = null): void
    {
        $panel = $knownPanel ?? $this->panelForTeacher($teacher);
        $hasSchedule = $panel && $panel->panel_date && $panel->panel_start && $panel->panel_end;

        if ($panel) {
            $start = \Carbon\Carbon::parse($panel->panel_start)->format('h:i A');
            $end = \Carbon\Carbon::parse($panel->panel_end)->format('h:i A');
            $datePart = $panel->panel_date ? ' on ' . \Carbon\Carbon::parse($panel->panel_date)->format('d M Y') : '';
            $locationPart = $panel->interview_location ? " at {$panel->interview_location}" : '';
            $message = "Your interview is scheduled with {$teacher->name} in {$panel->panel_name}{$datePart} from {$start} to {$end}{$locationPart}.";
        } else {
            $message = "You have been assigned interview panelist {$teacher->name}. Your interview panel and schedule will be confirmed shortly.";
        }

        $studentApplication = Application::where('student_id', $student->id)
            ->orderByRaw("CASE WHEN status = 'Approved' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->with('scholarship')
            ->first();

        $scheduleMetadata = $hasSchedule ? [
            'panel_date' => \Carbon\Carbon::parse($panel->panel_date)->format('d M Y'),
            'panel_start' => \Carbon\Carbon::parse($panel->panel_start)->format('h:i A'),
            'panel_end' => \Carbon\Carbon::parse($panel->panel_end)->format('h:i A'),
            'instructions' => 'Please check the Scholarship Portal for the venue and interview instructions.',
        ] : [];
        if ($hasSchedule && $panel->interview_location) {
            $scheduleMetadata['venue'] = $panel->interview_location;
        }
        if ($hasSchedule && $panel->university) {
            $scheduleMetadata['university_name'] = $panel->university->name;
        }

        $service = app(NotificationService::class);

        $service->sendOnce(
            $student,
            $studentDedupeKey,
            'Interview panel assigned',
            $message,
            'panel_assigned',
            route('student.dashboard'),
            array_merge([
                'teacher_id' => $teacher->id,
                'panel_id' => $panel?->id,
                'teacher_name' => $teacher->name,
                'panel_name' => $panel?->panel_name,
                'scholarship_name' => $studentApplication?->scholarship?->name,
                'student_name' => $student->name,
                'email_template' => $hasSchedule ? 'emails.interview-invitation' : 'emails.interview-assignment',
            ], $scheduleMetadata),
            $actor
        );

        $teacherBody = "You have been assigned to interview and assess {$student->name}."
            . ($panel ? " Panel: {$panel->panel_name}." : '')
            . ($hasSchedule
                ? ' Interview scheduled on ' . $scheduleMetadata['panel_date'] . ' from ' . $scheduleMetadata['panel_start'] . ' to ' . $scheduleMetadata['panel_end'] . '.'
                : ' The interview schedule will be confirmed separately.');

        $service->sendOnce(
            $teacher,
            $teacherDedupeKey,
            'New interview assessment assignment',
            $teacherBody,
            'teacher_student_assigned',
            null,
            array_merge([
                'teacher_id' => $teacher->id,
                'student_id' => $student->id,
                'teacher_name' => $teacher->name,
                'panel_name' => $panel?->panel_name,
                'scholarship_name' => $studentApplication?->scholarship?->name,
                'student_name' => $student->name,
                'email_template' => 'emails.interview-assignment',
            ], $scheduleMetadata),
            $actor
        );
    }

    public function show(TeacherStudent $teacherStudent)
    {
        $user = Auth::user();

        if (!$user->isAdmin() && $teacherStudent->teacher_id !== $user->id && $teacherStudent->student_id !== $user->id) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if (request()->expectsJson()) {
            return response()->json($teacherStudent->load('teacher', 'student'));
        }

        // Admin view - show teacher with students
        if ($user->isAdmin()) {
            $teacher = $teacherStudent->teacher;
            $approvedStudents = User::where('role', 'student')
                ->whereHas('applications', fn($q) => $q->where('status', 'Approved'))
                ->whereDoesntHave('teacherAssignments')
                ->get();
            $assignedStudents = $teacher->assignedStudents()->with('student')->get();
            return view('admin.view-teacher', compact('teacher', 'approvedStudents', 'assignedStudents'));
        }

        return response()->json($teacherStudent->load('teacher', 'student'));
    }

    public function update(Request $request, TeacherStudent $teacherStudent)
    {
        if (!Auth::user()?->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'teacher_id' => 'sometimes|required|exists:users,id',
            'student_id' => 'sometimes|required|exists:users,id',
        ]);

        $teacherId = $validated['teacher_id'] ?? $teacherStudent->teacher_id;
        $studentId = $validated['student_id'] ?? $teacherStudent->student_id;

        $teacher = User::findOrFail($teacherId);
        $student = User::findOrFail($studentId);

        if (!$teacher->isTeacher()) {
            return response()->json(['message' => 'User is not a teacher'], 400);
        }

        if (!$student->isStudent()) {
            return response()->json(['message' => 'User is not a student'], 400);
        }

        $duplicate = TeacherStudent::where('teacher_id', $teacherId)
            ->where('student_id', $studentId)
            ->where('id', '!=', $teacherStudent->id)
            ->exists();
        if ($duplicate) {
            return response()->json(['message' => 'Student is already assigned to this teacher'], 409);
        }

        $oldTeacher = $teacherStudent->teacher;
        $oldStudent = $teacherStudent->student;
        $changed = (int) $teacherId !== (int) $teacherStudent->teacher_id
            || (int) $studentId !== (int) $teacherStudent->student_id;

        $teacherStudent->update(['teacher_id' => $teacherId, 'student_id' => $studentId]);

        // Phase 5.2: reassignment — cancel the old teacher's assignment,
        // notify the new pair, and cancel the old student's assignment
        // when the student changed. Unchanged saves send nothing.
        if ($changed) {
            $service = app(NotificationService::class);
            $actor = Auth::user();

            if ($oldTeacher && (int) $oldTeacher->id !== (int) $teacher->id) {
                $service->sendOnce(
                    $oldTeacher,
                    'teacher_student_unassigned:' . $teacherStudent->id . ':' . $oldTeacher->id . ':' . $oldStudent?->id . ':' . $teacher->id . ':' . $student->id,
                    'Interview assignment cancelled',
                    'You are no longer assigned to interview ' . ($oldStudent?->name ?? 'a student') . '.',
                    'teacher_student_unassigned',
                    null,
                    [
                        'student_name' => $oldStudent?->name,
                        'teacher_name' => $oldTeacher->name,
                        'email_template' => 'emails.interview-assignment',
                    ],
                    $actor
                );
            }

            if ($oldStudent && (int) $oldStudent->id !== (int) $student->id) {
                $service->sendOnce(
                    $oldStudent,
                    'panel_unassigned:' . $teacherStudent->id . ':' . $oldStudent->id . ':' . $oldTeacher?->id,
                    'Interview panel assignment cancelled',
                    'Your interview panel assignment with ' . ($oldTeacher?->name ?? 'a panelist') . ' has been cancelled.',
                    'panel_unassigned',
                    route('student.dashboard'),
                    [
                        'teacher_name' => $oldTeacher?->name,
                        'student_name' => $oldStudent->name,
                        'email_template' => 'emails.interview-assignment',
                    ],
                    $actor
                );
            }

            $this->notifyPanelAssignment(
                $student,
                $teacher,
                'panel_assigned_reassigned:' . $teacherStudent->id . ':' . $teacher->id . ':' . $student->id,
                'teacher_student_reassigned:' . $teacherStudent->id . ':' . $teacher->id . ':' . $student->id,
                $actor
            );
        }

        return response()->json($teacherStudent->load('teacher', 'student'));
    }

    /**
     * Teacher view: students assigned to this teacher for a given panel.
     * (teacher_student has no panel_id; panel membership of the teacher is verified.)
     */
    public function panelStudents(Panel $panel)
    {
        $user = Auth::user();

        $isPanelTeacher = TeacherPanel::where('panel_id', $panel->id)
            ->where('teacher_id', $user->id)
            ->exists();
        if (!$isPanelTeacher && !$user->isAdmin()) {
            abort(403);
        }

        $students = User::where('role', 'student')
            ->whereHas('teacherAssignments', fn($q) => $q->where('teacher_id', $user->id))
            ->orderBy('name')
            ->get();

        return view('teacher.assigned-student', compact('students', 'panel'));
    }

    public function destroy(TeacherStudent $teacherStudent)
    {
        $user = Auth::user();

        if (!$user->isAdmin() && $teacherStudent->teacher_id !== $user->id) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $teacher = $teacherStudent->teacher;
        $student = $teacherStudent->student;
        $panel = $teacher ? $this->panelForTeacher($teacher) : null;
        $assignmentId = $teacherStudent->id;

        $teacherStudent->delete();

        // Phase 5.2: cancellation notifications (teacher + student).
        $service = app(NotificationService::class);
        if ($teacher) {
            $service->sendOnce(
                $teacher,
                'teacher_student_removed:' . $assignmentId,
                'Interview assignment cancelled',
                'You are no longer assigned to interview ' . ($student?->name ?? 'a student') . '.',
                'teacher_student_removed',
                null,
                [
                    'student_name' => $student?->name,
                    'teacher_name' => $teacher->name,
                    'panel_name' => $panel?->panel_name,
                    'email_template' => 'emails.interview-assignment',
                ],
                $user
            );
        }
        if ($student) {
            $service->sendOnce(
                $student,
                'panel_assignment_cancelled:' . $assignmentId,
                'Interview panel assignment cancelled',
                'Your interview panel assignment with ' . ($teacher?->name ?? 'a panelist') . ' has been cancelled.',
                'panel_assignment_cancelled',
                route('student.dashboard'),
                [
                    'teacher_name' => $teacher?->name,
                    'panel_name' => $panel?->panel_name,
                    'student_name' => $student->name,
                    'email_template' => 'emails.interview-assignment',
                ],
                $user
            );
        }

        if (request()->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->back()->with('success', 'Student unassigned successfully!');
    }

    // ---------------------------------------------------------------
    // Interview assignment management page (/admin/assign-teacher)
    // Super Admin only (route group is role:admin; re-checked here).
    // Reuses approved applications, panels (panel-level schedule),
    // teacher_panel and teacher_student — no new assignment tables.
    // ---------------------------------------------------------------

    private function ensureSuperAdmin(): void
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403, 'Unauthorized');
        }
    }

    public function interviewAssignmentPage(Request $request)
    {
        $this->ensureSuperAdmin();

        $search = trim((string) $request->input('q', ''));
        $universityId = $request->filled('university_id') ? (int) $request->input('university_id') : null;
        $scholarshipId = $request->filled('scholarship_id') ? (int) $request->input('scholarship_id') : null;

        $studentSearch = function ($query) use ($search) {
            if ($search === '') {
                return;
            }
            $query->whereHas('student', fn ($w) => $w->where(function ($nameQuery) use ($search) {
                $nameQuery->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            }));
        };

        // Approved applications (incl. their approved_students record
        // when present) whose student has no interview assignment yet.
        $awaiting = Application::with(['student.studentProfile.university', 'scholarship.university', 'approvedStudent'])
            ->where('status', 'Approved')
            ->whereDoesntHave('student.teacherAssignments')
            ->when($search !== '', $studentSearch)
            ->when($universityId, fn ($q) => $q->whereHas('student.studentProfile', fn ($w) => $w->where('university_id', $universityId)))
            ->when($scholarshipId, fn ($q) => $q->where('scholarship_id', $scholarshipId))
            ->orderByDesc('id')
            ->get();

        $assigned = TeacherStudent::with(['student.studentProfile.university', 'student.applications.scholarship', 'teacher', 'panel'])
            ->when($search !== '', $studentSearch)
            ->when($universityId, fn ($q) => $q->whereHas('student.studentProfile', fn ($w) => $w->where('university_id', $universityId)))
            ->when($scholarshipId, fn ($q) => $q->whereHas('student.applications', fn ($w) => $w->where('scholarship_id', $scholarshipId)))
            ->orderByDesc('id')
            ->get();

        $panels = Panel::with(['teacherPanels.teacher', 'university'])->orderBy('panel_name')->get();
        $panelsData = $panels->mapWithKeys(fn ($panel) => [
            (string) $panel->id => [
                'id' => $panel->id,
                'name' => $panel->panel_name,
                'date' => $panel->panel_date ? Carbon::parse($panel->panel_date)->format('Y-m-d') : '',
                'dateLabel' => $panel->panel_date ? Carbon::parse($panel->panel_date)->format('d M Y') : '',
                'start' => $panel->panel_start ? Carbon::parse($panel->panel_start)->format('H:i') : '',
                'end' => $panel->panel_end ? Carbon::parse($panel->panel_end)->format('H:i') : '',
                'teachers' => $panel->teacherPanels->map(fn ($tp) => ['id' => $tp->teacher->id, 'name' => $tp->teacher->name])->values()->all(),
            ],
        ])->toArray();
        $teachers = User::where('role', 'teacher')->orderBy('name')->get();
        $universities = University::where('status', 'active')->orderBy('name')->get();
        $scholarships = Scholarship::whereHas('applications', fn ($q) => $q->where('status', 'Approved'))->orderBy('name')->get();

        $selectedApplication = $request->filled('application_id')
            ? Application::with(['student.studentProfile.university', 'scholarship.university'])->find((int) $request->input('application_id'))
            : null;

        return view('admin.assign-teacher', compact(
            'awaiting', 'assigned', 'panels', 'panelsData', 'teachers', 'universities', 'scholarships', 'selectedApplication'
        ));
    }

    private function normalizeScheduleTimes(Request $request): void
    {
        foreach (['panel_start', 'panel_end'] as $key) {
            $value = $request->input($key);
            if (is_string($value) && preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', trim($value))) {
                $request->merge([$key => Carbon::parse(trim($value))->format('H:i:s')]);
            }
        }
    }

    /** Effective [date, start, end] after applying submitted schedule fields to a panel. */
    private function effectivePanelSchedule(Panel $panel, array $validated): array
    {
        $date = !empty($validated['panel_date'])
            ? Carbon::parse($validated['panel_date'])->format('Y-m-d')
            : ($panel->panel_date ? Carbon::parse($panel->panel_date)->format('Y-m-d') : null);
        $start = !empty($validated['panel_start'])
            ? Carbon::parse($validated['panel_start'])->format('H:i:s')
            : ($panel->panel_start ? Carbon::parse($panel->panel_start)->format('H:i:s') : null);
        $end = !empty($validated['panel_end'])
            ? Carbon::parse($validated['panel_end'])->format('H:i:s')
            : ($panel->panel_end ? Carbon::parse($panel->panel_end)->format('H:i:s') : null);

        return [$date, $start, $end];
    }

    private function assertScheduleValid(array $effective): void
    {
        [, $start, $end] = $effective;
        if ($start && $end && $end <= $start) {
            throw ValidationException::withMessages([
                'panel_end' => 'The interview end time must be later than the start time.',
            ]);
        }
    }

    public function storeInterviewAssignment(Request $request)
    {
        $this->ensureSuperAdmin();
        $this->normalizeScheduleTimes($request);

        $validated = $request->validate([
            'application_id' => 'required|exists:applications,id',
            'panel_id' => 'required|exists:panels,id',
            'teacher_id' => 'required|exists:users,id',
            'panel_date' => 'nullable|date',
            'panel_start' => 'nullable|date_format:H:i:s',
            'panel_end' => 'nullable|date_format:H:i:s',
        ]);

        $application = Application::with(['student', 'scholarship'])->findOrFail($validated['application_id']);
        if ($application->status !== 'Approved' || !$application->student?->isStudent()) {
            throw ValidationException::withMessages([
                'application_id' => 'Only approved applications can be assigned to an interview.',
            ]);
        }
        $student = $application->student;

        $teacher = User::findOrFail($validated['teacher_id']);
        if (!$teacher->isTeacher()) {
            throw ValidationException::withMessages([
                'teacher_id' => 'The selected user is not a teacher/panelist.',
            ]);
        }

        $panel = Panel::findOrFail($validated['panel_id']);
        $belongs = TeacherPanel::where('teacher_id', $teacher->id)->where('panel_id', $panel->id)->exists();
        if (!$belongs) {
            throw ValidationException::withMessages([
                'teacher_id' => 'The selected teacher is not a panelist of the selected panel.',
            ]);
        }

        if (TeacherStudent::where('student_id', $student->id)->exists()) {
            throw ValidationException::withMessages([
                'application_id' => 'This student is already assigned to an interview. Use reassignment to change the assignment.',
            ]);
        }

        [$date, $start, $end] = $this->effectivePanelSchedule($panel, $validated);
        $this->assertScheduleValid([$date, $start, $end]);

        $oldTuple = [
            $panel->panel_date ? Carbon::parse($panel->panel_date)->format('Y-m-d') : null,
            $panel->panel_start ? Carbon::parse($panel->panel_start)->format('H:i:s') : null,
            $panel->panel_end ? Carbon::parse($panel->panel_end)->format('H:i:s') : null,
        ];
        $scheduleChanged = [$date, $start, $end] !== $oldTuple;
        $oldLabel = NotificationService::scheduleLabel($panel);

        $assignment = DB::transaction(function () use ($teacher, $student, $panel, $date, $start, $end, $scheduleChanged) {
            if ($scheduleChanged) {
                $panel->update([
                    'panel_date' => $date,
                    'panel_start' => $start,
                    'panel_end' => $end,
                ]);
            }

            return TeacherStudent::create([
                'teacher_id' => $teacher->id,
                'student_id' => $student->id,
                'panel_id' => $panel->id,
            ]);
        });

        $panel->refresh();

        $this->notifyPanelAssignment(
            $student,
            $teacher,
            'panel_assigned:' . $teacher->id . ':' . $student->id . ':' . $panel->id,
            'teacher_student_assigned:' . $assignment->id,
            Auth::user(),
            $panel
        );

        if ($scheduleChanged) {
            // Existing panel members learn the schedule changed; the new
            // student/teacher just received their invitation/assignment.
            app(NotificationService::class)->notifyInterviewScheduleChanged(
                $panel,
                $oldLabel,
                Auth::user(),
                excludeStudentIds: [$student->id],
                excludeTeacherIds: [$teacher->id]
            );
        }

        return redirect()->route('admin.teacher-panels.create')
            ->with('success', 'Student assigned to interview panel successfully.');
    }

    public function updateInterviewAssignment(Request $request, TeacherStudent $assignment)
    {
        $this->ensureSuperAdmin();
        $this->normalizeScheduleTimes($request);

        $validated = $request->validate([
            'panel_id' => 'sometimes|nullable|exists:panels,id',
            'teacher_id' => 'sometimes|nullable|exists:users,id',
            'panel_date' => 'nullable|date',
            'panel_start' => 'nullable|date_format:H:i:s',
            'panel_end' => 'nullable|date_format:H:i:s',
        ]);

        $student = $assignment->student;
        $oldTeacher = $assignment->teacher;
        $oldPanel = $assignment->resolvedPanel();

        $newPanel = !empty($validated['panel_id'])
            ? Panel::findOrFail($validated['panel_id'])
            : $oldPanel;
        $newTeacherId = !empty($validated['teacher_id']) ? (int) $validated['teacher_id'] : (int) $assignment->teacher_id;
        $newTeacher = User::findOrFail($newTeacherId);

        $pairChangedInput = array_key_exists('teacher_id', $validated) || array_key_exists('panel_id', $validated);
        if ($pairChangedInput) {
            if (!$newTeacher->isTeacher()) {
                throw ValidationException::withMessages([
                    'teacher_id' => 'The selected user is not a teacher/panelist.',
                ]);
            }
            if (!$newPanel) {
                throw ValidationException::withMessages([
                    'panel_id' => 'Please select an interview panel first.',
                ]);
            }
            $belongs = TeacherPanel::where('teacher_id', $newTeacher->id)->where('panel_id', $newPanel->id)->exists();
            if (!$belongs) {
                throw ValidationException::withMessages([
                    'teacher_id' => 'The selected teacher is not a panelist of the selected panel.',
                ]);
            }
        }

        $scheduleSubmitted = array_key_exists('panel_date', $validated)
            || array_key_exists('panel_start', $validated)
            || array_key_exists('panel_end', $validated);
        $scheduleChanged = false;
        $oldLabel = null;
        $effective = null;
        if ($scheduleSubmitted && $newPanel) {
            $effective = $this->effectivePanelSchedule($newPanel, $validated);
            $this->assertScheduleValid($effective);
            $oldTuple = [
                $newPanel->panel_date ? Carbon::parse($newPanel->panel_date)->format('Y-m-d') : null,
                $newPanel->panel_start ? Carbon::parse($newPanel->panel_start)->format('H:i:s') : null,
                $newPanel->panel_end ? Carbon::parse($newPanel->panel_end)->format('H:i:s') : null,
            ];
            $scheduleChanged = $effective !== $oldTuple;
            $oldLabel = NotificationService::scheduleLabel($newPanel);
        }

        $teacherChanged = (int) $assignment->teacher_id !== $newTeacherId;
        $panelChanged = $newPanel && (!$oldPanel || (int) $oldPanel->id !== (int) $newPanel->id);

        // Marks (teacher_student_marks / interview_marks) are keyed by
        // teacher/panel and are intentionally left untouched here, so
        // completed assessments survive reassignment as history.
        DB::transaction(function () use ($assignment, $newTeacherId, $newPanel, $scheduleChanged, $effective) {
            if ($scheduleChanged && $newPanel && $effective) {
                $newPanel->update([
                    'panel_date' => $effective[0],
                    'panel_start' => $effective[1],
                    'panel_end' => $effective[2],
                ]);
            }
            $assignment->update([
                'teacher_id' => $newTeacherId,
                'panel_id' => $newPanel?->id ?? $assignment->panel_id,
            ]);
        });

        $actor = Auth::user();
        $newPanel?->refresh();

        if ($teacherChanged && $oldTeacher) {
            app(NotificationService::class)->sendOnce(
                $oldTeacher,
                'teacher_student_unassigned:' . $assignment->id . ':' . $oldTeacher->id . ':' . $student?->id . ':' . $newTeacherId . ':' . $student?->id,
                'Interview assignment cancelled',
                'You are no longer assigned to interview ' . ($student?->name ?? 'a student') . '.',
                'teacher_student_unassigned',
                null,
                [
                    'student_name' => $student?->name,
                    'teacher_name' => $oldTeacher->name,
                    'panel_name' => $oldPanel?->panel_name,
                    'email_template' => 'emails.interview-assignment',
                ],
                $actor
            );
        }

        if (($teacherChanged || $panelChanged) && $student) {
            $this->notifyPanelAssignment(
                $student,
                $newTeacher,
                'panel_assigned_reassigned:' . $assignment->id . ':' . $newTeacherId . ':' . $student->id,
                'teacher_student_reassigned:' . $assignment->id . ':' . $newTeacherId . ':' . $student->id,
                $actor,
                $newPanel
            );
        }

        if ($scheduleChanged && $newPanel) {
            app(NotificationService::class)->notifyInterviewScheduleChanged($newPanel, $oldLabel, $actor);
        }

        return redirect()->route('admin.teacher-panels.create')
            ->with('success', 'Interview assignment updated successfully.');
    }

    public function destroyInterviewAssignment(TeacherStudent $assignment)
    {
        $this->ensureSuperAdmin();

        $teacher = $assignment->teacher;
        $student = $assignment->student;
        $panel = $assignment->resolvedPanel();
        $assignmentId = $assignment->id;

        // Only the assignment pivot is removed; historical marks stay.
        $assignment->delete();

        $service = app(NotificationService::class);
        $actor = Auth::user();
        if ($teacher) {
            $service->sendOnce(
                $teacher,
                'teacher_student_removed:' . $assignmentId,
                'Interview assignment cancelled',
                'You are no longer assigned to interview ' . ($student?->name ?? 'a student') . '.',
                'teacher_student_removed',
                null,
                [
                    'student_name' => $student?->name,
                    'teacher_name' => $teacher->name,
                    'panel_name' => $panel?->panel_name,
                    'email_template' => 'emails.interview-assignment',
                ],
                $actor
            );
        }
        if ($student) {
            $service->sendOnce(
                $student,
                'panel_assignment_cancelled:' . $assignmentId,
                'Interview panel assignment cancelled',
                'Your interview panel assignment with ' . ($teacher?->name ?? 'a panelist') . ' has been cancelled.',
                'panel_assignment_cancelled',
                route('student.dashboard'),
                [
                    'teacher_name' => $teacher?->name,
                    'panel_name' => $panel?->panel_name,
                    'student_name' => $student->name,
                    'email_template' => 'emails.interview-assignment',
                ],
                $actor
            );
        }

        return redirect()->route('admin.teacher-panels.create')
            ->with('success', 'Interview assignment cancelled.');
    }

    // Admin methods for teachers list
    public function teacherIndex()
    {
        $teachers = User::where('role', 'teacher')->orderBy('name')->paginate(15);
        return view('admin.teachers', compact('teachers'));
    }

    public function teacherStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'role' => 'teacher',
        ]);

        return redirect()->route('admin.teachers.index')->with('success', 'Panelist added successfully!');
    }

    public function teacherShow(User $teacher)
    {
        $approvedStudents = User::where('role', 'student')
            ->whereHas('applications', fn($q) => $q->where('status', 'Approved'))
            ->whereDoesntHave('teacherAssignments')
            ->get();
        $assignedStudents = $teacher->assignedStudents()->with('student')->get();
        return view('admin.view-teacher', compact('teacher', 'approvedStudents', 'assignedStudents'));
    }

    public function teacherDestroy(User $teacher)
    {
        $teacher->delete();
        return redirect()->route('admin.teachers.index')->with('success', 'Panelist deleted successfully!');
    }
}
