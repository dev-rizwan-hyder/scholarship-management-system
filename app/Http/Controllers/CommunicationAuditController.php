<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UniversityScope;
use App\Models\CommunicationAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Central-admin listing of Phase 5 communication audits.
 */
class CommunicationAuditController extends Controller
{
    use UniversityScope;

    public function index(Request $request)
    {
        $this->ensureCentralAdmin($request);
        $perPage = $this->validatedPerPage($request);

        $query = CommunicationAudit::with(['actor', 'recipient', 'university'])
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->input('action')))
            ->when($request->filled('actor_id'), fn ($q) => $q->where('actor_id', (int) $request->input('actor_id')))
            ->when($request->filled('recipient_id'), fn ($q) => $q->where('recipient_id', (int) $request->input('recipient_id')))
            ->when($request->filled('university_id'), fn ($q) => $q->where('university_id', (int) $request->input('university_id')))
            ->when($request->filled('subject_type'), fn ($q) => $q->where('subject_type', $request->input('subject_type')))
            ->orderByDesc('id');

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        return view('admin.communication-audits', [
            'audits' => $query->paginate($perPage)->withQueryString(),
            'actions' => CommunicationAudit::pluck('action')->unique()->sort()->values(),
        ]);
    }
}
