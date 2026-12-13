<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\AcademicSession;
use App\Models\University;
use Illuminate\Http\Request;

class AcademicSessionController extends Controller
{
    use UniversityScope;

    public function index(Request $request)
    {
        $this->ensureManager($request);

        $query = AcademicSession::query()->with('university')
            ->when($this->scopedUniversityId() !== null, fn($q) => $q->where('university_id', $this->scopedUniversityId()))
            ->when($request->input('university_id'), fn($q, $id) => $q->where('university_id', $id))
            ->when($request->input('session_status'), fn($q, $s) => $q->where('session_status', $s))
            ->when($request->input('application_status'), fn($q, $s) => $q->where('application_status', $s))
            ->when($request->input('q'), fn($q, $term) => $q->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")->orWhere('academic_year', 'like', "%{$term}%");
            }))
            ->orderByDesc('id');

        $perPage = $this->validatedPerPage($request);

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        $sessions = $query->paginate(15)->withQueryString();
        $universities = $this->universityOptions();
        $routePrefix = $this->universityRoutePrefix();

        return view('sessions.index', compact('sessions', 'universities', 'routePrefix'));
    }

    public function create(Request $request)
    {
        $this->ensureManager($request);

        $universities = $this->universityOptions();
        $routePrefix = $this->universityRoutePrefix();
        $presetUniversityId = $request->query('university_id') ? (int) $request->query('university_id') : null;

        return view('sessions.create', compact('universities', 'routePrefix', 'presetUniversityId'));
    }

    public function store(Request $request)
    {
        $this->ensureManager($request);

        $validated = $this->validateSession($request);
        $session = AcademicSession::create($validated);

        if ($request->expectsJson()) {
            return response()->json($session->load('university'), 201);
        }

        return redirect()->route($this->universityRoutePrefix() . '.sessions.index')->with('success', 'Academic session created successfully!');
    }

    public function show(Request $request, AcademicSession $session)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess((int) $session->university_id);

        return response()->json($session->load('university'));
    }

    public function edit(Request $request, AcademicSession $session)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess((int) $session->university_id);

        $universities = $this->universityOptions();
        $routePrefix = $this->universityRoutePrefix();

        return view('sessions.edit', compact('session', 'universities', 'routePrefix'));
    }

    public function update(Request $request, AcademicSession $session)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess((int) $session->university_id);

        $validated = $this->validateSession($request, $session);
        $session->update($validated);

        if ($request->expectsJson()) {
            return response()->json($session->load('university'));
        }

        return redirect()->route($this->universityRoutePrefix() . '.sessions.index')->with('success', 'Academic session updated successfully!');
    }

    public function destroy(Request $request, AcademicSession $session)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess((int) $session->university_id);

        if ($session->scholarships()->exists()) {
            $message = 'This academic session cannot be deleted because scholarships still reference it.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['session' => $message]);
        }

        $session->delete();

        if ($request->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route($this->universityRoutePrefix() . '.sessions.index')->with('success', 'Academic session deleted successfully!');
    }

    private function universityOptions()
    {
        if ($this->scopedUniversityId() !== null) {
            return University::where('id', $this->scopedUniversityId())->get();
        }

        return University::orderBy('name')->get();
    }

    private function validateSession(Request $request, ?AcademicSession $session = null): array
    {
        $universityId = $this->resolveUniversityId($request, $session?->university_id ? (int) $session->university_id : null);
        $isUpdate = $session !== null;
        $required = auth()->user()?->isUniversityAdmin() ? 'sometimes' : 'required';

        $validated = $request->validate([
            'university_id' => $required . '|integer|exists:universities,id',
            'name' => ($isUpdate ? 'sometimes|' : '') . 'required|string|max:150',
            'academic_year' => 'nullable|string|max:50',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'application_open_date' => 'nullable|date',
            'application_close_date' => 'nullable|date|after_or_equal:application_open_date',
            'application_status' => 'nullable|in:' . implode(',', AcademicSession::APPLICATION_STATUSES),
            'session_status' => 'nullable|in:' . implode(',', AcademicSession::SESSION_STATUSES),
        ]);

        $validated['university_id'] = $universityId;

        return $validated;
    }
}
