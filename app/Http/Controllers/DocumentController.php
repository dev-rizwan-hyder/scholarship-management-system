<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\Application;
use App\Models\Document;
use App\Models\DocumentHistory;
use App\Services\CommunicationAuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Private document storage + Phase 5 verification workflow.
 *
 * Access: owning student, central admin (all), university admin
 * (own-university scholarships only, 404 cross-university) and —
 * least-privilege — teachers only for assigned students. Verification
 * (verify/reject) is manager-only. Replacement preserves the previous
 * file and records history; the legacy update() edit deletes the old
 * file (pre-Phase-5 behaviour preserved).
 */
class DocumentController extends Controller
{
    use UniversityScope;

    public function __construct(
        private NotificationService $notifications,
        private CommunicationAuditService $audits,
    ) {
    }

    public function index(Request $request)
    {
        $perPage = $this->validatedPerPage($request);
        $user = Auth::user();

        // Panelists no longer have a Documents page; their work is on Interview Marks.
        if ($user->isTeacher() && !$request->expectsJson()) {
            return redirect()->route('teacher.marks.index');
        }

        $query = $this->scopedDocumentsQuery($user)
            ->with(['application.student', 'application.scholarship', 'reviewer'])
            ->when($request->filled('application_id'), fn ($q) => $q->where('application_id', (int) $request->input('application_id')))
            ->when($request->filled('doc_type'), fn ($q) => $q->where('doc_type', $request->input('doc_type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->input('q') . '%';
                $q->whereHas('application.student', fn ($s) => $s->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderByDesc('id');

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        $documents = $query->paginate($perPage)->withQueryString();

        return view('documents.index', [
            'documents' => $documents,
            'canVerify' => $user->canManageScholarships(),
            'isStudent' => $user->isStudent(),
            'routePrefix' => $this->universityRoutePrefix(),
            'statuses' => Document::STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'application_id' => 'required|exists:applications,id',
            'doc_type' => 'required|string|max:50',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480',
        ]);

        $application = Application::findOrFail($validated['application_id']);
        $user = Auth::user();
        $this->ensureDocumentAccess($user, $application);

        $path = $request->file('file')->store('documents', 'local');

        $document = DB::transaction(function () use ($validated, $application, $path, $user) {
            $document = Document::create([
                'application_id' => $application->id,
                'doc_type' => $validated['doc_type'],
                'file_path' => $path,
                'status' => 'pending',
                'updated_at' => now(),
            ]);
            $this->recordHistory($document, 'uploaded', $user, null, $path, null, $validated['doc_type']);
            return $document;
        });

        $this->notifyManagersAboutDocument($document, $user, 'Document uploaded', 'document_uploaded:' . $document->id);
        $this->audits->log($user, 'document_uploaded', $application->student, 'document', $document->id, $application->universityId());

        return response()->json($document, 201);
    }

    public function show(Request $request, Document $document)
    {
        $this->ensureDocumentAccess(Auth::user(), $document->application);

        if ($request->expectsJson()) {
            return response()->json($document->load(['application.student', 'reviewer', 'histories.actor']));
        }

        return redirect()->route('documents.index')->with('success', 'Document #' . $document->id . ' (' . $document->doc_type . '): ' . $document->status);
    }

    /**
     * Legacy edit (pre-Phase-5 API): changing the file deletes the old
     * file. Use replace() to preserve the previous file + history.
     */
    public function update(Request $request, Document $document)
    {
        $user = Auth::user();

        if (!$user->isAdmin() && $document->application?->student_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'doc_type' => 'sometimes|required|string|max:50',
            'file' => 'sometimes|required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480',
        ]);

        $oldPath = $document->file_path;
        $oldType = $document->doc_type;
        $newPath = null;

        if ($request->hasFile('file')) {
            $newPath = $request->file('file')->store('documents', 'local');
            Storage::disk('local')->delete($document->file_path);
            Storage::disk('public')->delete($document->file_path);
            $validated['file_path'] = $newPath;
            unset($validated['file']);
            // A changed file must be re-verified.
            $validated['status'] = 'pending';
            $validated['reviewed_by'] = null;
            $validated['reviewed_at'] = null;
            $validated['rejection_reason'] = null;
        }
        $validated['updated_at'] = now();

        $document->update($validated);
        $this->recordHistory($document, 'updated', $user, $oldPath, $newPath, $oldType, $validated['doc_type'] ?? $oldType);
        $this->audits->log($user, 'document_updated', $document->application?->student, 'document', $document->id, $document->application?->universityId());

        return response()->json($document->load('application.student'));
    }

    public function download(Document $document)
    {
        $user = Auth::user();

        $this->ensureDocumentAccess($user, $document->application);

        if (Storage::disk('local')->exists($document->file_path)) {
            return Storage::disk('local')->download($document->file_path);
        }

        if (Storage::disk('public')->exists($document->file_path)) {
            return Storage::disk('public')->download($document->file_path);
        }

        if (request()->expectsJson()) {
            return response()->json(['message' => 'File not found'], 404);
        }
        abort(404, 'File not found');
    }

    public function destroy(Request $request, Document $document)
    {
        $user = Auth::user();

        if (!$user->isAdmin() && $document->application?->student_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $student = $document->application?->student;
        $universityId = $document->application?->universityId();

        DB::transaction(function () use ($document) {
            DocumentHistory::where('document_id', $document->id)->delete();
            Storage::disk('local')->delete($document->file_path);
            Storage::disk('public')->delete($document->file_path);
            $document->delete();
        });

        $this->audits->log($user, 'document_deleted', $student, 'document', $document->id, $universityId);

        if ($request->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->back()->with('success', 'Document deleted.');
    }

    // ------------------------------------------------------------------
    // Phase 5 verification workflow
    // ------------------------------------------------------------------

    public function verify(Request $request, Document $document)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($document->application?->universityId());

        $wasVerified = $document->status === 'verified';
        $document->update([
            'status' => 'verified',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'rejection_reason' => null,
            'updated_at' => now(),
        ]);
        $history = $this->recordHistory($document, 'verified', Auth::user(), $document->file_path, $document->file_path, $document->doc_type, $document->doc_type);

        // Phase 5.2: re-verifying an unchanged document must not re-send
        // portal/email notifications (history is still recorded above).
        if (!$wasVerified) {
            $this->notifyStudentAboutDocument($document, 'Document verified', 'document_verified:' . $history->id, 'verified', Auth::user());
        }
        $this->audits->log(Auth::user(), 'document_verified', $document->application?->student, 'document', $document->id, $document->application?->universityId());

        return $this->verificationResponse($request, $document, 'Document verified.');
    }

    public function reject(Request $request, Document $document)
    {
        $this->ensureManager($request);
        $this->ensureUniversityAccess($document->application?->universityId());

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $unchangedRejection = $document->status === 'rejected' && $document->rejection_reason === $validated['reason'];
        $document->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'rejection_reason' => $validated['reason'],
            'updated_at' => now(),
        ]);
        $history = $this->recordHistory($document, 'rejected', Auth::user(), $document->file_path, $document->file_path, $document->doc_type, $document->doc_type, $validated['reason']);

        if (!$unchangedRejection) {
            $this->notifyStudentAboutDocument($document, 'Document rejected', 'document_rejected:' . $history->id, 'rejected', Auth::user());
        }
        $this->audits->log(Auth::user(), 'document_rejected', $document->application?->student, 'document', $document->id, $document->application?->universityId(), ['reason' => $validated['reason']]);

        return $this->verificationResponse($request, $document, 'Document rejected.');
    }

    /**
     * Replace the file for a document. The previous file is preserved on
     * disk and recorded in history; the document returns to 'pending'.
     * Authorised: owning student, assigned teacher, or manager (scoped).
     */
    public function replace(Request $request, Document $document)
    {
        $user = Auth::user();
        $application = $document->application;

        $isOwner = $application && (int) $application->student_id === (int) $user->id;
        $isManager = $user->isAdmin()
            || ($user->isUniversityAdmin() && $application?->universityId() !== null
                && $application->universityId() === (int) $user->university_id);
        $isAssignedTeacher = $user->isTeacher() && $application && $this->canTeacherAccessStudent($user, (int) $application->student_id);

        if (!$isOwner && !$isManager && !$isAssignedTeacher) {
            if ($user->isUniversityAdmin()) {
                abort(404);
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $validated = $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480',
            'doc_type' => 'nullable|string|max:50',
        ]);

        $oldPath = $document->file_path;
        $oldType = $document->doc_type;
        $newPath = $request->file('file')->store('documents', 'local');

        DB::transaction(function () use ($document, $validated, $newPath, $user, $oldPath, $oldType) {
            $document->update([
                'file_path' => $newPath,
                'doc_type' => $validated['doc_type'] ?? $oldType,
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejection_reason' => null,
                'updated_at' => now(),
            ]);
            $this->recordHistory($document, 'replaced', $user, $oldPath, $newPath, $oldType, $validated['doc_type'] ?? $oldType);
        });

        $history = $document->histories()->first();
        $this->notifyManagersAboutDocument($document, $user, 'Document replaced', 'document_replaced:' . $history?->id);
        if (!$isOwner && $document->application?->student) {
            $this->notifyStudentAboutDocument($document, 'Document replaced', 'document_replaced_student:' . $history?->id, 'replaced', $user);
        }
        $this->audits->log($user, 'document_replaced', $document->application?->student, 'document', $document->id, $document->application?->universityId());

        if ($request->expectsJson()) {
            return response()->json($document->refresh()->load(['application.student', 'reviewer']));
        }

        return back()->with('success', 'Document replaced and awaiting verification.');
    }

    public function history(Request $request, Document $document)
    {
        $this->ensureDocumentAccess(Auth::user(), $document->application);

        $histories = $document->histories()->with('actor')->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $histories]);
        }

        return view('documents.history', compact('document', 'histories'));
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function scopedDocumentsQuery($user)
    {
        if ($user->isUniversityAdmin()) {
            return Document::query()->whereHas('application', fn ($q) => $q->where('university_id', (int) $user->university_id));
        }
        if ($user->isAdmin()) {
            return Document::query();
        }
        if ($user->isTeacher()) {
            $assignedIds = $this->teacherAssignedStudentIds($user->id);
            return Document::query()->whereHas('application', fn ($q) => $q->whereIn('student_id', $assignedIds ?: [0]));
        }
        return Document::query()->whereHas('application', fn ($q) => $q->where('student_id', $user->id));
    }

    /**
     * Read access for a document's application. University admins get
     * 404 cross-university (no existence leak); other unauthorised
     * users get 403 (JSON) / abort(403) (web), preserving Phase 1–3.1
     * conventions. Teachers: assigned students only.
     */
    private function ensureDocumentAccess($user, ?Application $application): void
    {
        if ($user->isUniversityAdmin()) {
            $universityId = $application?->universityId();
            if (!$universityId || (int) $universityId !== (int) $user->university_id) {
                abort(404);
            }
            return;
        }
        if ($user->isAdmin()) {
            return;
        }
        if ($application && (int) $application->student_id === (int) $user->id) {
            return;
        }
        if ($user->isTeacher() && $application && $this->canTeacherAccessStudent($user, (int) $application->student_id)) {
            return;
        }
        if (request()->expectsJson()) {
            abort(response()->json(['message' => 'Unauthorized'], 403));
        }
        abort(403);
    }

    private function recordHistory(Document $document, string $action, $actor, ?string $oldPath, ?string $newPath, ?string $oldType, ?string $newType, ?string $reason = null): DocumentHistory
    {
        return DocumentHistory::create([
            'document_id' => $document->id,
            'action' => $action,
            'actor_id' => is_object($actor) ? $actor->id : $actor,
            'old_file_path' => $oldPath,
            'new_file_path' => $newPath,
            'old_doc_type' => $oldType,
            'new_doc_type' => $newType,
            'reason' => $reason,
        ]);
    }

    private function notifyManagersAboutDocument(Document $document, $actor, string $title, string $dedupeKey): void
    {
        $universityId = $document->application?->universityId();
        $student = $document->application?->student;
        $this->notifications->notifyManagers(
            $universityId,
            $dedupeKey,
            $title,
            ($student?->name ?? 'A student') . ' — ' . ucfirst((string) $document->doc_type) . ' document.',
            'document',
            route('documents.index'),
            ['document_id' => $document->id, 'application_id' => $document->application_id],
            is_object($actor) ? $actor : null
        );
    }

    private function notifyStudentAboutDocument(Document $document, string $title, string $dedupeKey, string $outcome, $actor): void
    {
        $student = $document->application?->student;
        if (!$student) {
            return;
        }
        $body = $outcome === 'rejected'
            ? 'Your ' . ucfirst((string) $document->doc_type) . ' document was rejected: ' . $document->rejection_reason
            : 'Your ' . ucfirst((string) $document->doc_type) . ' document was ' . $outcome . '.';
        $emailTemplate = match ($outcome) {
            'verified' => 'emails.document-verified',
            'rejected' => 'emails.document-rejected',
            default => null,
        };
        $this->notifications->sendOnce(
            $student,
            $dedupeKey,
            $title,
            $body,
            'document',
            route('documents.index'),
            [
                'document_id' => $document->id,
                'application_id' => $document->application_id,
                'doc_type' => $document->doc_type,
                'outcome' => $outcome,
                'student_name' => $student->name,
                'scholarship_name' => $document->application?->scholarship?->name,
                'rejection_reason' => $outcome === 'rejected' ? $document->rejection_reason : null,
                'email_template' => $emailTemplate,
            ],
            is_object($actor) ? $actor : null,
            $document->application?->universityId()
        );
    }

    private function verificationResponse(Request $request, Document $document, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json($document->refresh()->load(['application.student', 'reviewer']));
        }
        return back()->with('success', $message);
    }
}
