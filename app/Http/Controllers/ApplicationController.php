<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\Application;
use App\Models\Scholarship;
use App\Models\Document;
use App\Models\ApprovedStudent;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\ScholarshipEligibilityService;
use App\Services\CommunicationAuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ApplicationController extends Controller
{
    use UniversityScope;

    public function __construct(
        private NotificationService $notifications,
        private CommunicationAuditService $audits,
    ) {
    }

    // API methods
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = $this->validatedPerPage($request);

        $query = Application::with(['student', 'scholarship'])
            ->when($user->isUniversityAdmin(), fn($q) => $q->forUniversity($user->university_id ? (int) $user->university_id : 0))
            ->when($user->isTeacher(), fn($q) => $q->whereIn('student_id', $this->teacherAssignedStudentIds($user->id) ?: [0]))
            ->when($user->isStudent(), fn($q) => $q->where('student_id', $user->id))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('scholarship_id'), fn($q) => $q->where('scholarship_id', (int) $request->input('scholarship_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->input('q') . '%';
                $q->whereHas('student', fn($s) => $s->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderByDesc('id');

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        if ($user->canManageScholarships()) {
            $routePrefix = $this->universityRoutePrefix();
            $applications = $query->paginate($perPage)->withQueryString();
            return view('admin.view-application', compact('applications', 'routePrefix'));
        }

        return response()->json($query->paginate($perPage));
    }

    /**
     * One-application-at-a-time restriction context for a student.
     *
     * Existing status semantics (audited): application statuses are
     * Pending / Approved / Rejected / Withdrawn (no "Under Review").
     * "Approved" is only administrative approval making the application
     * a merit candidate — NOT final acceptance. Final acceptance is a
     * current, committee-final "selected" selection decision (the same
     * definition the withdrawal guard uses).
     *
     * @return array{state: string, selectedApplication: ?Application, activeApplication: ?Application, rejectedForScholarship: bool, duplicateForScholarship: bool, rejectedScholarshipIds: array}
     */
    public function restrictionContextFor(User $user, ?Scholarship $scholarship = null): array
    {
        // A selection is only shown to the student once its merit list is
        // published (Stage 9). An unpublished final decision is internal;
        // the still-active Approved application keeps blocking new
        // applications through the 'in_progress' state below.
        $selectedApplication = Application::where('student_id', $user->id)
            ->whereHas('selectionDecisions', fn ($q) => $q->where('decision', 'selected')
                ->where('committee_approval_status', 'final')
                ->where('is_current', true)
                ->whereHas('meritEntry.meritList', fn ($l) => $l->where('status', 'published')))
            ->with('scholarship')
            ->first();

        $activeApplication = Application::where('student_id', $user->id)
            ->whereIn('status', ['Pending', 'Approved'])
            ->with('scholarship')
            ->orderBy('id')
            ->first();

        $rejectedScholarshipIds = Application::where('student_id', $user->id)
            ->where('status', 'Rejected')
            ->pluck('scholarship_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $rejectedForScholarship = false;
        $duplicateForScholarship = false;
        if ($scholarship) {
            $rejectedForScholarship = in_array((int) $scholarship->id, $rejectedScholarshipIds, true);
            $duplicateForScholarship = Application::where('student_id', $user->id)
                ->where('scholarship_id', $scholarship->id)
                ->exists();
        }

        $state = match (true) {
            $selectedApplication !== null => 'selected',
            $activeApplication !== null => 'in_progress',
            $rejectedForScholarship => 'rejected',
            $duplicateForScholarship => 'duplicate',
            default => 'available',
        };

        return [
            'state' => $state,
            'selectedApplication' => $selectedApplication,
            'activeApplication' => $activeApplication,
            'rejectedForScholarship' => $rejectedForScholarship,
            'duplicateForScholarship' => $duplicateForScholarship,
            'rejectedScholarshipIds' => $rejectedScholarshipIds,
        ];
    }

    /**
     * Enforce the one-application-at-a-time rules. Throws a validation
     * error (web: flashed errors; API: 422 JSON) when blocked.
     */
    private function assertCanApply(User $user, Scholarship $scholarship): void
    {
        $context = $this->restrictionContextFor($user, $scholarship);

        $message = match ($context['state']) {
            'selected' => 'You have already been selected for the '
                . ($context['selectedApplication']?->scholarship?->name ?? 'another')
                . ' scholarship. You cannot apply for another scholarship.',
            'in_progress' => 'You already have an application in progress for '
                . ($context['activeApplication']?->scholarship?->name ?? 'another scholarship')
                . '. Please wait for its decision before applying for another scholarship.',
            'rejected' => 'You were previously rejected for this scholarship and cannot apply for it again.',
            'duplicate' => 'You have already applied for this scholarship.',
            default => null,
        };

        if ($message !== null) {
            throw ValidationException::withMessages(['scholarship_id' => $message]);
        }
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->isStudent()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Only students can apply'], 403);
            }
            return back()->withErrors(['message' => 'Only students can apply']);
        }

        $validated = $request->validate([
            'scholarship_id' => 'required|exists:scholarships,id',
            'payslip' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'marksheet' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'document_transcript' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'document_cnic' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'document_domicile' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'document_other' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'cgpa' => 'nullable|numeric|between:0,4.00',
            'semester' => 'nullable|integer|min:1|max:20',
            'age' => 'nullable|integer|min:1|max:120',
            'income' => 'nullable|numeric|min:0',
            'university_id' => 'nullable|integer|exists:universities,id',
            'academic_session_id' => 'nullable|integer|exists:academic_sessions,id',
            'academic_year' => 'nullable|string|max:50',
        ]);

        $scholarship = Scholarship::findOrFail($validated['scholarship_id']);

        // University profile verification gate (also enforced by the
        // student.verified middleware on every apply route).
        if (!$user->hasVerifiedUniversityProfile()) {
            $message = \App\Http\Middleware\EnsureStudentVerified::messageFor($user);
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }
            return redirect()->route('student.dashboard')->with('warning', $message);
        }

        // University assignment authorization: student must belong to the
        // scholarship's assigned university. This is the most critical check
        // preventing unauthorized applications.
        // A scholarship may be assigned to several universities; the
        // student's verified university must be one of them. Unassigned
        // scholarships are not available to any student.
        $studentUniversityId = $user->studentProfile?->university_id ? (int) $user->studentProfile->university_id : null;

        if (!$scholarship->isAssignedTo($studentUniversityId)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This scholarship is not available for your university.'], 403);
            }
            return back()->withErrors(['message' => 'This scholarship is not available for your university.']);
        }

        // One-application-at-a-time restriction (shared web + API layer).
        $this->assertCanApply($user, $scholarship);

        // Persist any academic/financial details supplied with the form to the
        // student profile (never silently discarded), then evaluate eligibility
        // against the saved profile — exactly like the student-facing checks.
        $profileData = array_filter([
            'cgpa' => $validated['cgpa'] ?? null,
            'semester' => $validated['semester'] ?? null,
            'age' => $validated['age'] ?? null,
            'father_income' => isset($validated['income']) ? (int) $validated['income'] : null,
            'university_id' => $validated['university_id'] ?? null,
            'academic_session_id' => $validated['academic_session_id'] ?? null,
            'academic_year' => $validated['academic_year'] ?? null,
        ], fn($value) => $value !== null);

        // The verified university affiliation can never be changed from the
        // application form (it is locked after verification submission).
        unset($profileData['university_id']);
        if (isset($profileData['academic_session_id'])
            && (int) $profileData['academic_session_id'] !== (int) $user->studentProfile?->academic_session_id) {
            $mergedAffiliation = ['university_id' => $user->studentProfile?->university_id, 'academic_session_id' => $profileData['academic_session_id']];
            if ($error = $this->affiliationError($mergedAffiliation)) {
                throw ValidationException::withMessages(['university_id' => $error]);
            }
        }

        if ($profileData !== []) {
            app(\App\Services\StudentVerificationService::class)->saveStudentChanges($user, $profileData);
            $user->load('studentProfile');

            // Changing verified academic details sends the profile back for
            // re-verification; the application waits until it is approved.
            if (!$user->hasVerifiedUniversityProfile()) {
                $message = 'Your profile details changed, so your university must verify them again before you can apply. Your changes were saved.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 403);
                }
                return redirect()->route('student.dashboard')->with('warning', $message);
            }
        }

        $decision = app(ScholarshipEligibilityService::class)->canApply($user, $scholarship);

        if (!$decision['allowed']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'You are not eligible to apply for this scholarship.',
                    'reasons' => $decision['reasons'],
                    'eligibility' => $decision['evaluation'],
                ], 422);
            }

            return back()
                ->withInput()
                ->with('eligibility', $decision['reasons'])
                ->withErrors(['message' => 'You are not eligible to apply for this scholarship. See the eligibility notice above.']);
        }

        // Enforce scholarship-specific required document types.
        // Final audit: types beyond payslip/marksheet upload via
        // document_<type> fields and are stored as private Documents.
        $requiredDocs = (array) ($scholarship->required_documents ?? []);
        $missingDocs = [];
        foreach ($requiredDocs as $docType) {
            $field = in_array($docType, ['payslip', 'marksheet'], true) ? $docType : 'document_' . $docType;
            if (!$request->hasFile($field)) {
                $missingDocs[] = ucfirst($docType) . ' document is required for this scholarship.';
            }
        }
        if ($missingDocs !== []) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Missing required documents.', 'reasons' => $missingDocs], 422);
            }

            return back()->withInput()->with('eligibility', $missingDocs)
                ->withErrors(['message' => 'Missing required documents. See the notice above.']);
        }

        $application = DB::transaction(function () use ($request, $user, $validated, $scholarship) {
            // Serialize concurrent submissions for this student and
            // re-check the restrictions against the locked, fresh state
            // before creating the application row.
            \App\Models\User::whereKey($user->id)->lockForUpdate()->first();
            $this->assertCanApply($user, $scholarship);

            // The application belongs to the university the student applied
            // through: its admins review it and it joins that university's
            // merit list and seats.
            $application = Application::create([
                'student_id' => $user->id,
                'scholarship_id' => $validated['scholarship_id'],
                'university_id' => (int) $user->studentProfile->university_id,
                'status' => 'Pending',
            ]);

            if ($request->hasFile('payslip')) {
                $path = $request->file('payslip')->store('payslips', 'local');
                Document::create([
                    'application_id' => $application->id,
                    'doc_type' => 'payslip',
                    'file_path' => $path,
                    'status' => 'pending',
                ]);
                $application->payslip = $path;
            }

            if ($request->hasFile('marksheet')) {
                $path = $request->file('marksheet')->store('marksheets', 'local');
                Document::create([
                    'application_id' => $application->id,
                    'doc_type' => 'marksheet',
                    'file_path' => $path,
                    'status' => 'pending',
                ]);
                $application->marksheet = $path;
            }

            foreach (['transcript', 'cnic', 'domicile', 'other'] as $docType) {
                $field = 'document_' . $docType;
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store('documents', 'local');
                    Document::create([
                        'application_id' => $application->id,
                        'doc_type' => $docType,
                        'file_path' => $path,
                    'status' => 'pending',
                    ]);
                }
            }

            $application->save();

            return $application;
        });

        $universityId = $application->universityId();
        $this->notifications->notifyManagers(
            $universityId,
            'application_submitted:' . $application->id,
            'New application submitted',
            $user->name . ' applied for ' . $scholarship->name . '.',
            'application_submitted',
            null,
            ['application_id' => $application->id, 'scholarship_id' => $scholarship->id, 'scholarship_name' => $scholarship->name, 'student_name' => $user->name],
            $user
        );
        // Phase 5.2: student's own submission confirmation (portal + email).
        $this->notifications->sendOnce(
            $user,
            'application_submitted_student:' . $application->id,
            'Application submitted',
            'We have received your application for ' . $scholarship->name . '. Application reference #' . $application->id . '.',
            'application_submitted_student',
            route('student.dashboard'),
            ['application_id' => $application->id, 'scholarship_id' => $scholarship->id, 'scholarship_name' => $scholarship->name, 'student_name' => $user->name],
            $user,
            $universityId
        );
        $this->audits->log($user, 'application_submitted', null, 'application', $application->id, $universityId, [
            'scholarship_id' => $scholarship->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json($application->load('scholarship'), 201);
        }
        
        return redirect()->route('student.dashboard')->with('success', 'Application submitted successfully!');
    }

    public function show(Application $application)
    {
        $user = Auth::user();

        if ($user->isUniversityAdmin()) {
            $this->ensureUniversityAccess($application->universityId());
        } elseif ($user->isTeacher()) {
            // Phase 5 least-privilege: teachers see only assigned students' applications.
            if (!$this->canTeacherAccessStudent($user, (int) $application->student_id)) {
                if (request()->expectsJson()) {
                    return response()->json(['message' => 'Unauthorized'], 403);
                }
                abort(403);
            }
        } elseif (!$user->isAdmin() && $application->student_id !== $user->id) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if (request()->expectsJson()) {
            return response()->json($application->load(['student', 'scholarship', 'documents']));
        }

        // Admin / university-admin view
        if ($user->canManageScholarships()) {
            $routePrefix = $this->universityRoutePrefix();
            $application->load(['student', 'scholarship', 'documents', 'student.studentProfile']);
            return view('admin.application-details', compact('application', 'routePrefix'));
        }

        return response()->json($application);
    }

    public function update(Request $request, Application $application)
    {
        $user = Auth::user();

        if ($user->isUniversityAdmin()) {
            $this->ensureUniversityAccess($application->universityId());
        } elseif (!$user->isAdmin()) {
            // Final audit: approve/reject is a manager decision. Teachers
            // previously could flip any application's status via the API
            // despite having no web route for it; teachers keep their
            // interview/panel workflows and read access unchanged.
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|in:Pending,Approved,Rejected',
            'rejection_reason' => 'nullable|required_if:status,Rejected|string|max:500',
        ]);

        if ($application->status === 'Withdrawn') {
            throw ValidationException::withMessages([
                'status' => 'A withdrawn application cannot be approved or rejected.',
            ]);
        }

        // Once a final selection decision exists the application is governed
        // by the merit workflow; changing its review status would leave the
        // seat/decision records inconsistent. Corrections go through
        // disqualification or waiting-list promotion (audited).
        if ($validated['status'] !== $application->status
            && \App\Models\ScholarshipSelectionDecision::where('application_id', $application->id)
                ->where('is_current', true)
                ->where('committee_approval_status', 'final')
                ->whereIn('decision', ['selected', 'waiting_list'])
                ->exists()) {
            throw ValidationException::withMessages([
                'status' => 'This application already has a final selection decision. Use disqualification on the merit list instead of changing the application status.',
            ]);
        }

        $validated['rejection_reason'] = $validated['status'] === 'Rejected'
            ? trim((string) ($validated['rejection_reason'] ?? ''))
            : null;

        $oldStatus = $application->status;
        $universityId = $application->universityId();
        $priorChanges = \App\Models\CommunicationAudit::where('subject_type', 'application')
            ->where('subject_id', $application->id)
            ->where('action', 'application_status_changed')
            ->count();

        DB::transaction(function () use ($application, $validated) {
            $application->update($validated);

            if ($validated['status'] === 'Approved') {
                // firstOrCreate prevents duplicate ApprovedStudent rows on re-approval.
                ApprovedStudent::firstOrCreate(
                    ['application_id' => $application->id],
                    [
                        'student_id' => $application->student_id,
                        'scholarship_id' => $application->scholarship_id,
                    ]
                );
            } else {
                // Status moved away from Approved: remove the stale approved record.
                ApprovedStudent::where('application_id', $application->id)->delete();
            }
        });

        if ($oldStatus !== $validated['status']) {
            $this->audits->log($user, 'application_status_changed', $application->student, 'application', $application->id, $universityId, [
                'old_status' => $oldStatus,
                'new_status' => $validated['status'],
            ]);
            if ($application->student) {
                $this->notifications->sendOnce(
                    $application->student,
                    'application_status:' . $application->id . ':' . strtolower($validated['status']) . ':' . $priorChanges,
                    'Application ' . strtolower($validated['status']),
                    'Your application status changed from ' . $oldStatus . ' to ' . $validated['status'] . '.' . ($validated['status'] === 'Rejected' ? ' Reason: ' . $validated['rejection_reason'] : ''),
                    'application',
                    route('student.dashboard'),
                    [
                        'application_id' => $application->id,
                        'status' => $validated['status'],
                        'scholarship_name' => $application->scholarship?->name,
                        'student_name' => $application->student?->name,
                        'rejection_reason' => $validated['status'] === 'Rejected' ? $validated['rejection_reason'] : null,
                    ],
                    $user,
                    $universityId
                );
            }
        }

        if ($request->expectsJson()) {
            return response()->json($application->load('student', 'scholarship'));
        }

        return redirect()->route($this->universityRoutePrefix() . '.applications.index')->with('success', 'Application updated successfully!');
    }

    /**
     * Student-facing application detail with a required-document
     * checklist (Phase 5.1): each configured type is Uploaded (pending),
     * Verified, Rejected, or Missing. No duplicate records are created.
     */
    public function showStudent(Application $application)
    {
        $user = Auth::user();
        if ($application->student_id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $application->load(['scholarship', 'documents']);
        $checklist = $this->documentChecklist($application);
        $progress = app(\App\Services\ScholarshipWorkflowService::class)->studentProgress($user, $application);

        return view('student.application-show', compact('application', 'checklist', 'progress'));
    }

    /**
     * Student withdrawal (Phase 5.1): the row is kept with status
     * Withdrawn (history preserved, nothing deleted). Withdrawal is
     * blocked once a final "selected" decision exists.
     */
    public function withdraw(Request $request, Application $application)
    {
        $user = Auth::user();
        if ($application->student_id !== $user->id) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if (!in_array($application->status, ['Pending', 'Approved'], true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This application cannot be withdrawn in its current status.'], 422);
            }
            return back()->withErrors(['application' => 'This application cannot be withdrawn in its current status.']);
        }

        $finallySelected = \App\Models\ScholarshipSelectionDecision::where('application_id', $application->id)
            ->where('is_current', true)
            ->where('committee_approval_status', 'final')
            ->where('decision', 'selected')
            ->exists();
        if ($finallySelected) {
            // Wording does not reveal an unpublished selection decision.
            $message = 'This application has reached the final selection stage and can no longer be withdrawn. Please contact the scholarship office.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }
            return back()->withErrors(['application' => $message]);
        }

        $universityId = $application->universityId();

        DB::transaction(function () use ($application) {
            $application->update(['status' => 'Withdrawn', 'rejection_reason' => null]);
            ApprovedStudent::where('application_id', $application->id)->delete();
        });

        $this->audits->log($user, 'application_withdrawn', $application->student, 'application', $application->id, $universityId);
        $this->notifications->notifyManagers(
            $universityId,
            'application_withdrawn:' . $application->id,
            'Application withdrawn',
            $user->name . ' withdrew an application.',
            'application',
            null,
            ['application_id' => $application->id],
            $user
        );

        if ($request->expectsJson()) {
            return response()->json($application->fresh());
        }

        return redirect()->route('student.dashboard')->with('success', 'Application withdrawn.');
    }

    private function documentChecklist(Application $application): array
    {
        $required = $application->scholarship?->required_documents ?? [];
        $byType = $application->documents->groupBy('doc_type');

        $checklist = [];
        foreach ($required as $type) {
            $document = ($byType->get($type) ?? collect())->sortByDesc('id')->first();
            $checklist[] = [
                'type' => $type,
                'state' => $document ? ($document->status === 'verified' ? 'Verified' : ($document->status === 'rejected' ? 'Rejected' : 'Uploaded')) : 'Missing',
                'document' => $document,
            ];
        }

        return $checklist;
    }

    public function destroy(Application $application)
    {
        $user = Auth::user();

        if ($user->isUniversityAdmin()) {
            // Deletion stays central-admin only; university admins may review (update) their scoped applications.
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if (!$user->isAdmin() && $application->student_id !== $user->id) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        DB::transaction(function () use ($application) {
            foreach ($application->documents as $document) {
                Storage::disk('local')->delete($document->file_path);
                Storage::disk('public')->delete($document->file_path);
                $document->delete();
            }
            $application->approvedStudent?->delete();
            $application->delete();
        });
        
        if (request()->expectsJson()) {
            return response()->json(null, 204);
        }
        
        return redirect()->back()->with('success', 'Application deleted successfully!');
    }
}