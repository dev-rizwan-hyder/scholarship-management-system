<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\Application;
use App\Models\Scholarship;
use App\Models\ScholarshipMeritList;
use App\Models\ScholarshipSelectionDecision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Manager-only CSV reports (Phase 5.1). Central admins export globally;
 * university admins are hard-scoped to their own university. Teachers
 * and students receive 403. Every cell passes through a spreadsheet
 * formula-injection guard before writing.
 */
class ReportController extends Controller
{
    use UniversityScope;

    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user->canManageScholarships()) {
            abort(403, 'Unauthorized');
        }

        $scholarships = Scholarship::query()
            ->when($user->isUniversityAdmin(), fn ($q) => $q->assignedTo((int) $user->university_id))
            ->orderBy('name')->get(['id', 'name']);

        $publishedLists = ScholarshipMeritList::query()
            ->with('scholarship')
            ->where('status', 'published')
            ->when($user->isUniversityAdmin(), fn ($q) => $q->where('university_id', $user->university_id))
            ->orderByDesc('id')->limit(50)->get();

        return view('reports.index', [
            'scholarships' => $scholarships,
            'publishedLists' => $publishedLists,
            'routePrefix' => $this->universityRoutePrefix(),
        ]);
    }

    public function applicationsCsv(Request $request): StreamedResponse
    {
        $user = $this->ensureReportManager();

        $query = Application::with(['student', 'scholarship.university', 'university'])
            ->when($user->isUniversityAdmin(), fn ($q) => $q->where('applications.university_id', (int) $user->university_id))
            ->when($request->filled('scholarship_id'), function ($q) use ($request, $user) {
                $q->where('scholarship_id', (int) $request->input('scholarship_id'));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderBy('id');

        return $this->download(
            'applications-export.csv',
            ['Application ID', 'Student Name', 'Student Email', 'Scholarship', 'University', 'Status', 'Rejection Reason'],
            $query->cursor()->map(fn (Application $a) => [
                $a->id,
                $a->student?->name,
                $a->student?->email,
                $a->scholarship?->name,
                $a->university?->name ?? $a->scholarship?->university?->name,
                $a->status,
                $a->rejection_reason,
            ])
        );
    }

    public function meritEntriesCsv(Request $request, ScholarshipMeritList $meritList): StreamedResponse
    {
        $user = $this->ensureReportManager();
        $this->ensureUniversityAccess($meritList->university_id ? (int) $meritList->university_id : null);

        if ($meritList->status !== 'published') {
            abort(404, 'Only published merit lists can be exported.');
        }

        $entries = $meritList->entries()
            ->with(['student', 'currentDecision'])
            ->orderBy('merit_rank')
            ->orderBy('id')
            ->cursor();

        return $this->download(
            'merit-list-' . $meritList->id . '-entries.csv',
            ['Merit List ID', 'Version', 'Scholarship', 'Student Name', 'Student Email', 'Academic %', 'Interview %', 'Final Score', 'Rank', 'Assessment Status', 'Decision', 'Decision Status'],
            $entries->map(fn ($e) => [
                $meritList->id,
                $meritList->version,
                $meritList->scholarship?->name,
                $e->student?->name,
                $e->student?->email,
                $e->academic_percentage,
                $e->interview_percentage,
                $e->final_merit_score,
                $e->merit_rank,
                $e->assessment_status,
                $e->currentDecision?->decision,
                $e->currentDecision ? ($e->currentDecision->committee_approval_status === 'final' ? 'final' : 'pending') : null,
            ])
        );
    }

    public function selectionsCsv(Request $request): StreamedResponse
    {
        $user = $this->ensureReportManager();

        $query = ScholarshipSelectionDecision::with(['application.student', 'scholarship.university', 'university', 'decidedBy', 'meritEntry'])
            ->where('is_current', true)
            ->where('committee_approval_status', 'final')
            ->when($user->isUniversityAdmin(), fn ($q) => $q->where('university_id', $user->university_id))
            ->when($request->filled('scholarship_id'), fn ($q) => $q->where('scholarship_id', (int) $request->input('scholarship_id')))
            ->when($request->filled('decision'), fn ($q) => $q->where('decision', $request->input('decision')))
            ->orderBy('scholarship_id')->orderBy('merit_entry_id');

        return $this->download(
            'final-selections-export.csv',
            ['Student Name', 'Student Email', 'Scholarship', 'University', 'Merit Rank', 'Decision', 'Decision Reason', 'Decided By', 'Decided At'],
            $query->cursor()->map(fn (ScholarshipSelectionDecision $d) => [
                $d->application?->student?->name,
                $d->application?->student?->email,
                $d->scholarship?->name,
                $d->university?->name ?? $d->scholarship?->university?->name,
                $d->meritEntry?->merit_rank,
                $d->decision,
                $d->decision_reason,
                $d->decidedBy?->name,
                $d->decided_at?->format('Y-m-d H:i'),
            ])
        );
    }

    private function ensureReportManager()
    {
        $user = Auth::user();
        if (!$user || !$user->canManageScholarships()) {
            abort(403, 'Unauthorized');
        }
        if ($user->isUniversityAdmin() && !$user->university_id) {
            abort(403, 'Unauthorized');
        }
        return $user;
    }

    private function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, array_map(fn ($h) => $this->safeCell($h), $headers));
            foreach ($rows as $row) {
                fputcsv($handle, array_map(fn ($c) => $this->safeCell($c), $row));
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Neutralise spreadsheet formula injection: cells starting with
     * =, +, -, @, tab or carriage return are prefixed with a single
     * quote so spreadsheet applications treat them as plain text.
     */
    private function safeCell($value): string
    {
        $text = $value === null ? '' : (string) $value;
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $text;
        }
        return $text;
    }
}
