<?php

namespace App\Http\Controllers;

use App\Models\Panel;
use App\Models\TeacherStudent;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PanelController extends Controller
{
    // API methods
    public function index(Request $request)
    {
        $perPage = $this->validatedPerPage($request);
        $query = Panel::with(['teacherPanels.teacher', 'university'])
            ->when($request->filled('q'), fn ($q) => $q->where('panel_name', 'like', '%' . $request->input('q') . '%'))
            ->orderByDesc('id');

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        // Admin view
        if (auth()->user()?->isAdmin()) {
            $panels = $query->paginate($perPage)->withQueryString();
            $allPanels = Panel::orderBy('panel_name')->get(['id', 'panel_name']);
            $teachers = User::where('role', 'teacher')->orderBy('name')->get(['id', 'name', 'email']);
            return view('admin.panels', compact('panels', 'allPanels', 'teachers'));
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        if (!auth()->user()?->isAdmin()) {
            return $this->unauthorized($request);
        }

        $this->normalizeTimeInputs($request);

        $validated = $request->validate([
            'panel_name' => 'required|string|max:50',
            'university_id' => 'nullable|integer|exists:universities,id',
            'interview_location' => 'nullable|string|max:255',
            'panel_date' => 'nullable|date',
            'panel_start' => 'required|date_format:H:i',
            'panel_end' => 'required|date_format:H:i',
        ]);

        // Additional validation: panel_end must be after panel_start
        $startTime = \DateTime::createFromFormat('H:i', $validated['panel_start']);
        $endTime = \DateTime::createFromFormat('H:i', $validated['panel_end']);

        if ($endTime <= $startTime) {
            return back()
                ->withInput()
                ->withErrors(['panel_end' => 'End time must be after start time.']);
        }

        // Convert times to H:i:s format for database storage
        $validated['panel_start'] = $validated['panel_start'] . ':00';
        $validated['panel_end'] = $validated['panel_end'] . ':00';

        $panel = Panel::create($validated);

        if ($request->expectsJson()) {
            return response()->json($panel, 201);
        }

        return redirect()->route('admin.panels.index')->with('success', 'Panel created successfully!');
    }

    public function show(Panel $panel)
    {
        return response()->json($panel->load(['teacherPanels.teacher', 'interviewMarks.student']));
    }

    public function update(Request $request, Panel $panel)
    {
        if (!auth()->user()?->isAdmin()) {
            return $this->unauthorized($request);
        }

        $this->normalizeTimeInputs($request);

        $validated = $request->validate([
            'panel_name' => 'sometimes|string|max:50',
            'university_id' => 'nullable|integer|exists:universities,id',
            'interview_location' => 'nullable|string|max:255',
            'panel_date' => 'nullable|date',
            'panel_start' => 'sometimes|date_format:H:i',
            'panel_end' => 'sometimes|date_format:H:i',
        ]);

        // Additional validation: if both times provided, panel_end must be after panel_start
        if (isset($validated['panel_start']) && isset($validated['panel_end'])) {
            $startTime = \DateTime::createFromFormat('H:i', $validated['panel_start']);
            $endTime = \DateTime::createFromFormat('H:i', $validated['panel_end']);

            if ($endTime <= $startTime) {
                return back()
                    ->withInput()
                    ->withErrors(['panel_end' => 'End time must be after start time.']);
            }

            // Convert times to H:i:s format for database storage
            $validated['panel_start'] = $validated['panel_start'] . ':00';
            $validated['panel_end'] = $validated['panel_end'] . ':00';
        } elseif (isset($validated['panel_start']) || isset($validated['panel_end'])) {
            // If only one time is being updated, convert it and keep the other as-is
            if (isset($validated['panel_start'])) {
                $validated['panel_start'] = $validated['panel_start'] . ':00';
            }
            if (isset($validated['panel_end'])) {
                $validated['panel_end'] = $validated['panel_end'] . ':00';
            }
        }

        $oldSchedule = $this->scheduleLabel($panel);
        $oldValues = [
            'panel_date' => $panel->panel_date ? \Carbon\Carbon::parse($panel->panel_date)->format('Y-m-d') : null,
            'panel_start' => $panel->panel_start ? \Carbon\Carbon::parse($panel->panel_start)->format('H:i:s') : null,
            'panel_end' => $panel->panel_end ? \Carbon\Carbon::parse($panel->panel_end)->format('H:i:s') : null,
            'interview_location' => $panel->interview_location,
        ];

        $panel->update($validated);

        // Phase 5.2: interview schedule changes notify the panel's
        // teachers and their assigned students (portal + email). The
        // dedupe key hashes the new schedule, so unchanged saves send
        // nothing and each distinct schedule is sent exactly once.
        $newValues = [
            'panel_date' => $panel->panel_date ? \Carbon\Carbon::parse($panel->panel_date)->format('Y-m-d') : null,
            'panel_start' => $panel->panel_start ? \Carbon\Carbon::parse($panel->panel_start)->format('H:i:s') : null,
            'panel_end' => $panel->panel_end ? \Carbon\Carbon::parse($panel->panel_end)->format('H:i:s') : null,
            'interview_location' => $panel->interview_location,
        ];
        if ($newValues !== $oldValues) {
            app(\App\Services\NotificationService::class)->notifyInterviewScheduleChanged($panel, $oldSchedule, Auth::user());
        }

        if ($request->expectsJson()) {
            return response()->json($panel);
        }

        return redirect()->route('admin.panels.index')->with('success', 'Panel updated successfully!');
    }

    private function scheduleLabel(Panel $panel): string
    {
        return \App\Services\NotificationService::scheduleLabel($panel);
    }

    public function destroy(Panel $panel)
    {
        if (!auth()->user()?->isAdmin()) {
            return $this->unauthorized(request());
        }

        $panelName = $panel->panel_name;
        $panelId = $panel->id;
        $teachers = User::whereIn('id', $panel->teacherPanels()->pluck('teacher_id'))->where('role', 'teacher')->get();

        $panel->delete();

        // Phase 5.2: cancelling a panel cancels its teachers' assignments.
        foreach ($teachers as $teacher) {
            app(NotificationService::class)->sendOnce(
                $teacher,
                'panel_deleted_teacher:' . $panelId . ':' . $teacher->id,
                'Interview panel cancelled',
                "The interview panel {$panelName} has been cancelled, and your assignment to it has been removed.",
                'panel_deleted_teacher',
                null,
                [
                    'panel_name' => $panelName,
                    'teacher_name' => $teacher->name,
                    'email_template' => 'emails.interview-assignment',
                ],
                Auth::user()
            );
        }

        if (request()->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('admin.panels.index')->with('success', 'Panel deleted successfully!');
    }

    // Web view methods
    public function create()
    {
        $universities = \App\Models\University::orderBy('name')->get(['id', 'name', 'status']);

        return view('admin.assign-panels', compact('universities'));
    }

    public function edit(Panel $panel)
    {
        $universities = \App\Models\University::orderBy('name')->get(['id', 'name', 'status']);

        return view('admin.assign-panels', compact('panel', 'universities'));
    }

    /**
     * Browsers may submit <input type="time"> as H:i:s; trim to H:i.
     */
    private function normalizeTimeInputs(Request $request): void
    {
        foreach (['panel_start', 'panel_end'] as $field) {
            $value = $request->input($field);
            if (is_string($value) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $value)) {
                $request->merge([$field => substr($value, 0, 5)]);
            }
        }
    }

    private function unauthorized(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        abort(403);
    }
}
