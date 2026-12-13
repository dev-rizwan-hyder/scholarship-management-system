<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\AcademicSession;
use App\Models\Scholarship;
use App\Models\ScholarshipCategory;
use App\Models\University;
use App\Services\ScholarshipEligibilityService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScholarshipController extends Controller
{
    use UniversityScope;
    /** Document types that may be required by a scholarship. */
    public const DOCUMENT_TYPES = ['payslip', 'marksheet', 'transcript', 'cnic', 'domicile', 'other'];

    public function index()
    {
        $user = auth()->user();
        $isManager = $user?->canManageScholarships() ?? false;
        $routePrefix = $this->universityRoutePrefix();

        $query = Scholarship::query()->with(['category', 'university', 'universities', 'academicSession']);

        if ($user?->isUniversityAdmin()) {
            // Hard isolation: a university admin only sees scholarships
            // assigned to their university (alone or shared with others).
            $query->assignedTo($user->university_id ? (int) $user->university_id : 0);
        } elseif ($user?->isStudent()) {
            // University assignment authorization: students see only scholarships
            // assigned to their university. Unassigned scholarships are hidden.
            // Published/open visibility still applies on top of that rule.
            $query->forStudent($user)->currentlyOpen();
        } elseif (!$isManager) {
            // Visibility: everyone else (web guests, API token holders without student role)
            // only sees published, in-window items from active universities.
            $query->currentlyOpen();
        }

        $query->when(request('university_id'), function ($q, $id) {
                if ($id === 'unassigned') {
                    $q->unassigned();
                } else {
                    $q->assignedTo((int) $id);
                }
            })
            ->when(request('q'), fn($q, $term) => $q->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")
                    ->orWhere('scholarship_code', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            }))
            ->when(request('category_id'), fn($q, $id) => $q->where('category_id', $id))
            ->when(request('status'), fn($q, $s) => $q->where('status', $s))
            ->when(request('funding_type'), fn($q, $f) => $q->where('funding_type', $f));

        match (request('sort')) {
            'closing' => $query->orderByRaw('application_closing_date IS NULL')->orderBy('application_closing_date'),
            'amount_desc' => $query->orderByDesc('scholarship_amount'),
            'amount_asc' => $query->orderBy('scholarship_amount'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('id'),
        };

        $perPage = request()->isMethod('get') ? $this->validatedPerPage(request()) : 15;

        if (request()->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        if ($isManager) {
            $scholarships = $query->paginate(15)->withQueryString();
            $categories = ScholarshipCategory::orderBy('name')->get();
            $universities = $user->isUniversityAdmin()
                ? University::where('id', $user->university_id)->get()
                : University::orderBy('name')->get();
            return view('admin.scholarships', compact('scholarships', 'categories', 'universities', 'routePrefix'));
        }

        // Public / student discovery listing.
        $scholarships = $query->paginate(9)->withQueryString();
        $categories = ScholarshipCategory::orderBy('name')->get();
        $universities = University::where('status', 'active')->orderBy('name')->get();

        $eligibility = [];
        if ($user?->isStudent()) {
            $service = app(ScholarshipEligibilityService::class);
            foreach ($scholarships as $s) {
                $result = $service->evaluate($user, $s);
                $eligibility[$s->id] = [
                    'eligible' => $result['eligible'],
                    'missing_profile' => $result['missing_profile'],
                    'reasons' => $result['reasons'],
                ];
            }
        }

        // Students browsing from inside the app get the same listing in
        // the sidebar layout; guests keep the public page.
        if (request()->routeIs('student.scholarships.index')) {
            return view('student.scholarships', compact('scholarships', 'categories', 'universities', 'eligibility'));
        }

        return view('scholarships.index', compact('scholarships', 'categories', 'universities', 'eligibility'));
    }

    public function store(Request $request)
    {
        $this->ensureManager($request);

        [$validated, $assignment] = $this->validateScholarship($request, isUpdate: false);
        $scholarship = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $assignment) {
            $scholarship = Scholarship::create($validated);
            $scholarship->syncUniversities($assignment ?? []);

            return $scholarship;
        });

        if ($request->expectsJson()) {
            return response()->json($scholarship->fresh()->load(['category', 'university', 'universities']), 201);
        }

        return redirect()->route($this->universityRoutePrefix() . '.scholarships.index')->with('success', 'Scholarship created successfully!');
    }

    public function show(Scholarship $scholarship)
    {
        $user = auth()->user();
        $isManager = $user?->canManageScholarships() ?? false;

        if ($user?->isUniversityAdmin()) {
            $this->ensureScholarshipVisible($scholarship);
        }

        if (request()->expectsJson()) {
            if (!$isManager && !$scholarship->isPublished()) {
                return response()->json(['message' => 'Not found'], 404);
            }
            if (!$isManager && !$this->hasActiveUniversity($scholarship)) {
                return response()->json(['message' => 'Not found'], 404);
            }

            // Student university assignment authorization: the student's
            // university must be one of the scholarship's universities.
            if ($user?->isStudent() && !$scholarship->isAssignedTo($this->studentUniversityId($user))) {
                return response()->json(['message' => 'Not found'], 404);
            }

            $relations = ['category', 'university', 'universities', 'academicSession'];
            if ($isManager) {
                $relations[] = 'applications.student';
                return response()->json($scholarship->load($relations));
            }
            if ($user?->isTeacher()) {
                // Phase 5 least-privilege: teachers see only assigned
                // students' applications on a scholarship.
                $assignedIds = $this->teacherAssignedStudentIds($user->id);
                return response()->json($scholarship->load([
                    ...$relations,
                    'applications' => fn ($q) => $q->whereIn('student_id', $assignedIds ?: [0])->with('student'),
                ]));
            }

            return response()->json($scholarship->load($relations));
        }

        if ($isManager) {
            $routePrefix = $this->universityRoutePrefix();
            $scholarship->load([
                'category', 'university', 'universities', 'academicSession',
                // A university admin sees only applications made through their university.
                'applications' => fn ($q) => $q->when($this->scopedUniversityId(), fn ($w) => $w->where('university_id', $this->scopedUniversityId()))->with('student', 'university'),
            ]);
            return view('admin.scholarship-show', compact('scholarship', 'routePrefix'));
        }

        if (!$scholarship->isPublished() || !$this->hasActiveUniversity($scholarship)) {
            abort(404);
        }

        // Student university assignment authorization: block unauthorized access to scholarship detail page
        if ($user?->isStudent() && !$scholarship->isAssignedTo($this->studentUniversityId($user))) {
            abort(404);
        }

        $scholarship->load(['category', 'university', 'universities', 'academicSession']);
        $evaluation = null;
        $restriction = null;
        $availability = app(ScholarshipEligibilityService::class)->availability($scholarship);

        if ($user?->isStudent()) {
            $alreadyApplied = $user->applications()->where('scholarship_id', $scholarship->id)->exists();
            $evaluation = app(ScholarshipEligibilityService::class)->evaluate($user, $scholarship);
            $restriction = app(ApplicationController::class)->restrictionContextFor($user, $scholarship);
        } else {
            $alreadyApplied = false;
        }

        return view('scholarships.show', compact('scholarship', 'evaluation', 'availability', 'alreadyApplied', 'restriction'));
    }

    public function update(Request $request, Scholarship $scholarship)
    {
        $this->ensureManager($request);
        $this->ensureScholarshipAccess($scholarship);

        [$validated, $assignment] = $this->validateScholarship($request, true, $scholarship);
        \Illuminate\Support\Facades\DB::transaction(function () use ($scholarship, $validated, $assignment) {
            $scholarship->update($validated);
            if ($assignment !== null) {
                $scholarship->syncUniversities($assignment);
            }
        });

        if ($request->expectsJson()) {
            return response()->json($scholarship->fresh()->load(['category', 'university', 'universities']));
        }

        return redirect()->route($this->universityRoutePrefix() . '.scholarships.index')->with('success', 'Scholarship updated successfully!');
    }

    public function destroy(Scholarship $scholarship)
    {
        $this->ensureManager(request());
        $this->ensureScholarshipAccess($scholarship);

        $scholarship->delete();

        if (request()->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route($this->universityRoutePrefix() . '.scholarships.index')->with('success', 'Scholarship deleted successfully!');
    }

    public function publish(Scholarship $scholarship)
    {
        return $this->transitionStatus($scholarship, 'published', 'Scholarship published successfully!');
    }

    public function unpublish(Scholarship $scholarship)
    {
        return $this->transitionStatus($scholarship, 'unpublished', 'Scholarship unpublished successfully!');
    }

    public function archive(Scholarship $scholarship)
    {
        return $this->transitionStatus($scholarship, 'archived', 'Scholarship archived successfully!');
    }

    // Web view methods
    public function create()
    {
        $this->ensureManager(request());

        $categories = ScholarshipCategory::orderBy('name')->get();
        $documentTypes = self::DOCUMENT_TYPES;
        $routePrefix = $this->universityRoutePrefix();
        [$universities, $academicSessions] = $this->affiliationOptions();
        return view('admin.create-scholarships', compact('categories', 'documentTypes', 'routePrefix', 'universities', 'academicSessions'));
    }

    public function edit(Scholarship $scholarship)
    {
        $this->ensureManager(request());
        $this->ensureScholarshipAccess($scholarship);

        $categories = ScholarshipCategory::orderBy('name')->get();
        $documentTypes = self::DOCUMENT_TYPES;
        $routePrefix = $this->universityRoutePrefix();
        [$universities, $academicSessions] = $this->affiliationOptions();
        return view('admin.edit-scholarships', compact('scholarship', 'categories', 'documentTypes', 'routePrefix', 'universities', 'academicSessions'));
    }

    /** Edit/delete/status changes: shared scholarships are Super Admin only. */
    private function ensureScholarshipAccess(Scholarship $scholarship): void
    {
        $this->ensureScholarshipEditable($scholarship);
    }

    private function studentUniversityId($user): ?int
    {
        return $user->studentProfile?->university_id ? (int) $user->studentProfile->university_id : null;
    }

    /** Unassigned scholarships, or at least one assigned university active. */
    private function hasActiveUniversity(Scholarship $scholarship): bool
    {
        $universities = $scholarship->universities;

        return $universities->isEmpty() || $universities->contains(fn ($u) => $u->isActive());
    }

    /**
     * University assignment requested by the form/API, as
     * [university id => seats|null], or null when unchanged.
     *
     * - Super Admin web form: universities[<id>][assigned|seats].
     * - API / legacy: university_id (+ available_seats) = one university.
     * - University admin: always their own university only.
     */
    private function requestedAssignment(Request $request, array $validated, ?Scholarship $scholarship): ?array
    {
        $seatsInput = array_key_exists('available_seats', $validated) ? $validated['available_seats'] : null;

        if (auth()->user()?->isUniversityAdmin()) {
            $own = (int) auth()->user()->university_id;
            if ($scholarship === null) {
                return [$own => $seatsInput];
            }
            if (!array_key_exists('available_seats', $validated)) {
                return null;
            }

            return [$own => $seatsInput];
        }

        if ($request->has('universities') || $request->boolean('universities_submitted')) {
            $assignment = [];
            foreach ((array) $request->input('universities', []) as $universityId => $row) {
                if (!empty($row['assigned'])) {
                    $seats = $row['seats'] ?? null;
                    $assignment[(int) $universityId] = ($seats === null || $seats === '') ? null : (int) $seats;
                }
            }

            return $assignment;
        }

        if (array_key_exists('university_id', $validated)) {
            if (empty($validated['university_id'])) {
                return [];
            }
            $universityId = (int) $validated['university_id'];
            $seats = array_key_exists('available_seats', $validated)
                ? $seatsInput
                : ($scholarship?->isAssignedTo($universityId) ? $scholarship->seatsFor($universityId) : $scholarship?->available_seats);

            return [$universityId => $seats];
        }

        // Seats alone on a single-university scholarship update its seats.
        if ($scholarship && array_key_exists('available_seats', $validated)) {
            $ids = $scholarship->assignedUniversityIds();
            if (count($ids) === 1) {
                return [$ids[0] => $seatsInput];
            }
            if (count($ids) > 1) {
                throw ValidationException::withMessages([
                    'available_seats' => 'This scholarship is shared by several universities. Set seats for each university instead.',
                ]);
            }
        }

        return null;
    }

    private function affiliationOptions(): array
    {
        $scoped = $this->scopedUniversityId();

        $universities = University::query()
            ->when($scoped !== null, fn($q) => $q->where('id', $scoped))
            ->orderBy('name')->get();
        $academicSessions = AcademicSession::query()->with('university')
            ->when($scoped !== null, fn($q) => $q->where('university_id', $scoped))
            ->orderByDesc('id')->get();

        return [$universities, $academicSessions];
    }

    private function transitionStatus(Scholarship $scholarship, string $status, string $message)
    {
        $this->ensureManager(request());
        $this->ensureScholarshipAccess($scholarship);

        $scholarship->update(['status' => $status]);

        if (request()->expectsJson()) {
            return response()->json($scholarship);
        }

        return redirect()->back()->with('success', $message);
    }

    private function validateScholarship(Request $request, bool $isUpdate, ?Scholarship $scholarship = null): array
    {
        $nameRule = $isUpdate ? 'sometimes|required|string|max:100' : 'required|string|max:100';
        $codeUnique = 'unique:scholarships,scholarship_code' . ($scholarship ? ',' . $scholarship->id : '');

        $validated = $request->validate([
            'name' => $nameRule,
            'scholarship_code' => 'nullable|string|max:50|' . $codeUnique,
            'description' => 'nullable|string',
            'category_id' => 'nullable|integer|exists:scholarship_categories,id',
            'university_id' => 'nullable|integer|exists:universities,id',
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'scholarship_type' => 'nullable|string|max:100',
            'scholarship_amount' => 'nullable|numeric|min:0',
            'funding_type' => 'nullable|in:full,partial',
            'tuition_coverage' => 'nullable|numeric|between:0,100',
            'monthly_stipend' => 'nullable|numeric|min:0',
            'duration' => 'nullable|integer|min:1',
            'available_seats' => 'nullable|integer|min:0',
            'academic_weight' => 'nullable|integer|between:0,100',
            'interview_weight' => 'nullable|integer|between:0,100',
            'academic_scoring_method' => 'nullable|in:' . implode(',', Scholarship::ACADEMIC_SCORING_METHODS),
            'cgpa_scale_max' => 'nullable|numeric|min:0.01|max:99.99',
            'interview_max_per_question' => 'nullable|integer|between:1,100',
            'tie_breaking_method' => 'nullable|in:' . implode(',', Scholarship::TIE_BREAKING_METHODS),
            'min_cgpa' => 'nullable|numeric|between:0,4.00',
            'max_income' => 'nullable|integer|min:0',
            'min_semester' => 'nullable|integer|min:1',
            'max_age' => 'nullable|integer|min:1',
            'application_opening_date' => 'nullable|date',
            'application_closing_date' => 'nullable|date|after_or_equal:application_opening_date',
            'status' => 'nullable|in:' . implode(',', Scholarship::STATUSES),
            'required_documents' => 'nullable|array',
            'required_documents.*' => 'string|in:' . implode(',', self::DOCUMENT_TYPES),
            'confirm_move' => 'nullable|boolean',
            'universities' => 'nullable|array',
            'universities.*.assigned' => 'nullable|boolean',
            'universities.*.seats' => 'nullable|integer|min:0',
            'eligibility_strict' => 'nullable|boolean',
        ]);

        if (array_key_exists('eligibility_strict', $validated)) {
            $validated['eligibility_strict'] = $request->boolean('eligibility_strict');
        } elseif (!$request->expectsJson()) {
            // Web form: unchecked checkbox (with hidden 0 fallback) means false.
            $validated['eligibility_strict'] = $request->boolean('eligibility_strict');
        }

        if (!$request->expectsJson() && !$request->has('required_documents')) {
            // Every checkbox unchecked on the web form clears the requirement list.
            $validated['required_documents'] = [];
        }

        // Universities & seats. A university admin is always limited to
        // their own university; a Super Admin may assign several.
        $assignment = $this->requestedAssignment($request, $validated, $scholarship);
        if ($assignment !== null && $assignment !== []) {
            $known = University::whereIn('id', array_keys($assignment))->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (count($known) !== count($assignment)) {
                throw ValidationException::withMessages(['universities' => 'One of the selected universities does not exist.']);
            }
        }
        $effectiveIds = $assignment !== null ? array_keys($assignment) : ($scholarship?->assignedUniversityIds() ?? []);

        // Academic sessions belong to one university: a session can only be
        // set when the scholarship has exactly one university, and it must be
        // that university's session (never a cross-university mix).
        $sessionId = array_key_exists('academic_session_id', $validated)
            ? $validated['academic_session_id']
            : $scholarship?->academic_session_id;
        if (!empty($sessionId)) {
            if (count($effectiveIds) === 0) {
                throw ValidationException::withMessages([
                    'university_id' => 'Please select a university before assigning an academic session.',
                ]);
            }
            if (count($effectiveIds) > 1) {
                throw ValidationException::withMessages([
                    'academic_session_id' => 'An academic session belongs to one university. Clear the session for a scholarship shared by several universities.',
                ]);
            }
            if ($error = $this->affiliationError(['university_id' => $effectiveIds[0], 'academic_session_id' => $sessionId])) {
                throw ValidationException::withMessages(['academic_session_id' => $error]);
            }
        }

        if ($isUpdate && $scholarship && $assignment !== null) {
            // Removing a university that already has applications requires
            // explicit confirmation. Applications are never moved silently:
            // they stay with the university the student applied through.
            $removed = array_diff($scholarship->assignedUniversityIds(), array_keys($assignment));
            $affected = $removed === [] ? 0 : $scholarship->applications()->whereIn('university_id', $removed)->count();
            if ($scholarship->isUnassigned() && $assignment !== []) {
                // Legacy applications on an unassigned scholarship.
                $affected += $scholarship->applications()->whereNull('university_id')->count();
            }
            if ($affected > 0 && empty($validated['confirm_move'])) {
                throw ValidationException::withMessages([
                    'confirm_move' => 'This change affects ' . $affected . ' existing application(s). Confirm the university change to proceed — applications are not moved; they stay with the university the student applied through.',
                ]);
            }

            // Seats can never drop below a university's final selections.
            foreach ($assignment as $universityId => $seats) {
                $selected = $scholarship->selectedSeatsCount($universityId);
                if ($seats !== null && $seats < $selected) {
                    $name = University::find($universityId)?->name ?? 'this university';
                    throw ValidationException::withMessages([
                        'universities.' . $universityId . '.seats' => "Cannot set seats for {$name} below the {$selected} student(s) already finally selected.",
                        'available_seats' => "Cannot set available seats below the {$selected} student(s) already finally selected. Disqualify a selection first.",
                    ]);
                }
            }
        }

        unset($validated['universities'], $validated['university_id']);

        // Phase 4 merit settings: weights must be configured together and
        // total exactly 100 (merged with existing values on update).
        $academicWeight = $validated['academic_weight'] ?? $scholarship?->academic_weight;
        $interviewWeight = $validated['interview_weight'] ?? $scholarship?->interview_weight;
        if ($academicWeight !== null || $interviewWeight !== null) {
            if ($academicWeight === null || $interviewWeight === null || (int) $academicWeight + (int) $interviewWeight !== 100) {
                throw ValidationException::withMessages([
                    'academic_weight' => 'Academic and interview weights must both be set and total exactly 100.',
                ]);
            }
        }

        return [$validated, $assignment];
    }

    private function unauthorized(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        abort(403);
    }
}
