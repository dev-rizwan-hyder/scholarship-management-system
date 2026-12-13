@extends('layouts.admin')
@section('title', 'Merit List v' . $list->version . ' | Scholarship System')
@section('page-title', 'Merit List')
@section('role-content')
@php
    $cfg = $list->scoring_configuration_snapshot ?? [];
    $badge = fn ($s) => match($s) {
        'published' => 'success', 'approved' => 'primary', 'under_review' => 'info',
        'superseded' => 'secondary', default => 'warning',
    };
    $decisionBadge = fn ($d) => match($d) {
        'selected' => 'success', 'waiting_list' => 'warning', 'disqualified' => 'danger', default => 'secondary',
    };
@endphp
<div class="mb-3 d-flex flex-wrap justify-content-between align-items-start gap-2">
    <div>
        <h4 class="mb-1"><i class="fa-solid fa-ranking-star me-1 text-primary"></i> {{ $list->scholarship?->name ?? 'Scholarship' }} — v{{ $list->version }}</h4>
        <p class="text-muted small mb-0">
            {{ $list->university?->name ?? 'Unassigned university' }} ·
            Session: {{ $list->academicSession?->name ?? '—' }} ·
            Weights {{ $list->academic_weight }}/{{ $list->interview_weight }} ·
            Method: {{ $cfg['academic_scoring_method'] ?? '—' }} ( CGPA max {{ $cfg['cgpa_scale_max'] ?? '—' }}) ·
            Interview max/question: {{ $cfg['interview_max_per_question'] ?? '—' }}
        </p>
        <p class="text-muted small mb-0">Generated {{ $list->generated_at?->format('d M Y, H:i') }} by {{ $list->generatedBy?->name ?? '—' }}
            @if($list->approved_at) · Approved {{ $list->approved_at->format('d M Y, H:i') }} by {{ $list->approvedBy?->name }} @endif
            @if($list->published_at) · Published {{ $list->published_at->format('d M Y, H:i') }} by {{ $list->publishedBy?->name }} @endif
        </p>
    </div>
    <span class="badge bg-{{ $list->stageBadge() }} fs-6" data-testid="merit-stage">{{ $list->stageLabel() }}</span>
</div>

<div class="alert alert-light border small mb-3"><i class="fa-solid fa-circle-info me-1 text-primary"></i> <strong>What happens next:</strong> {{ $list->stageExplanation($isCentralAdmin) }}
    @if($list->recommendations_submitted_at)
        <div class="mt-1 text-muted">University recommendations submitted {{ $list->recommendations_submitted_at->format('d M Y, H:i') }} by {{ $list->recommendationsSubmittedBy?->name ?? '—' }}.</div>
    @elseif($isCentralAdmin && $list->status === 'under_review' && $list->university_id)
        <div class="mt-1 text-muted">The university has not submitted its recommendations yet. You may still approve; final authority rests with the Super Admin.</div>
    @endif
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Available Seats</div><div class="fs-4 fw-bold">{{ $summary['available_seats'] ?? 'Unlimited' }}</div></div></div>
    <div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Final Selections (seats used)</div><div class="fs-4 fw-bold text-success">{{ $summary['selected_seats'] }}</div></div></div>
    <div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Remaining Seats</div><div class="fs-4 fw-bold">{{ $summary['remaining_seats'] ?? 'Unlimited' }}</div></div></div>
    <div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Ranked / Total</div><div class="fs-4 fw-bold">{{ $list->ranked_candidates }} / {{ $list->total_candidates }}</div></div></div>
</div>

@if($list->status !== 'superseded')
<div class="card p-3 mb-3"><div class="d-flex flex-wrap gap-2 align-items-center">
    <span class="fw-semibold me-2">Workflow actions:</span>
    @if($list->status === 'generated')
        <form method="POST" action="{{ route($routePrefix . '.merit-lists.submit-review', $list) }}">@csrf<button class="btn btn-sm btn-info rounded-pill">Submit for Review</button></form>
    @endif
    @if($list->status === 'under_review' && !$isCentralAdmin && !$list->recommendations_submitted_at)
        <form method="POST" action="{{ route($routePrefix . '.merit-lists.submit-recommendations', $list) }}" onsubmit="return confirm('Submit your recommendations to the Super Admin? You will not be able to change them afterwards.')">@csrf<button class="btn btn-sm btn-primary rounded-pill"><i class="fa-solid fa-paper-plane me-1"></i> Submit Recommendations</button></form>
    @endif
    @if($list->status === 'under_review' && $isCentralAdmin)
        <form method="POST" action="{{ route($routePrefix . '.merit-lists.approve', $list) }}" onsubmit="return confirm('Approve this selection? Pending recommendations become final and seats are allocated.')">@csrf<button class="btn btn-sm btn-primary rounded-pill">Approve Selection</button></form>
    @endif
    @if($list->status === 'approved' && $isCentralAdmin)
        <form method="POST" action="{{ route($routePrefix . '.merit-lists.publish', $list) }}" onsubmit="return confirm('Publish these results to students? Published snapshots cannot be edited.')">@csrf<button class="btn btn-sm btn-success rounded-pill">Publish Results</button></form>
    @endif
    @if($list->status === 'published')
        <span class="text-muted small">Published results are immutable. Corrections use disqualification / waiting-list promotion (audited).</span>
    @endif
</div></div>
@endif

<div class="card p-3 mb-3">
    <form method="GET" action="{{ route($routePrefix . '.merit-lists.show', $list) }}" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small mb-1">Search student</label><input type="text" name="q" class="form-control" placeholder="Name or email" value="{{ request('q') }}"></div>
        <div class="col-md-3"><label class="form-label small mb-1">Assessment</label><select name="assessment_status" class="form-select"><option value="">All</option>@foreach(['complete','incomplete','invalid'] as $st)<option value="{{ $st }}" @selected(request('assessment_status') === $st)>{{ ucfirst($st) }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label small mb-1">Decision</label><select name="decision" class="form-select"><option value="">All</option>@foreach($decisions as $d)<option value="{{ $d }}" @selected(request('decision') === $d)>{{ str_replace('_', ' ', ucfirst($d)) }}</option>@endforeach</select></div>
        <div class="col-md-1 d-grid"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button></div>
    </form>
</div>

<div class="card p-0 overflow-hidden mb-3"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr>
        <th>Rank</th><th>Student</th><th>Application</th><th>Academic %</th><th>Interview %</th><th>Acad. Contrib.</th><th>Int. Contrib.</th><th>Final Score</th><th>Assessment</th><th>Decision</th><th style="min-width:280px">Record / Manage</th>
    </tr></thead>
    <tbody>
    @forelse($entries as $entry)
        @php $dec = $entry->currentDecision; @endphp
        <tr>
            <td>@if($entry->merit_rank) <span class="badge bg-dark">{{ $entry->merit_rank }}</span>@if($entry->tie_group) <span class="badge bg-light text-dark border" title="Tied rank">tie</span>@endif @else <span class="text-muted">—</span> @endif</td>
            <td><div class="fw-semibold">{{ $entry->student?->name }}</div><div class="small text-muted">{{ $entry->student?->email }}</div></td>
            <td>#{{ $entry->application_id }}</td>
            <td>{{ $entry->academic_percentage ?? '—' }}</td>
            <td>{{ $entry->interview_percentage ?? '—' }}</td>
            <td>{{ $entry->academic_contribution ?? '—' }}</td>
            <td>{{ $entry->interview_contribution ?? '—' }}</td>
            <td class="fw-bold">{{ $entry->final_merit_score ?? '—' }}</td>
            <td><span class="badge bg-{{ $entry->assessment_status === 'complete' ? 'success' : ($entry->assessment_status === 'invalid' ? 'danger' : 'warning') }}">{{ ucfirst($entry->assessment_status) }}</span>
                @if($entry->assessment_details)
                    <div class="small text-muted mt-1">
                        Academic: {{ ucfirst($entry->assessment_details['academic_status'] ?? '—') }} ·
                        Interview: {{ ucfirst($entry->assessment_details['interview_status'] ?? '—') }}
                        @if(!empty($entry->assessment_details['pending_questions']))
                            · pending Q{{ implode(', Q', $entry->assessment_details['pending_questions']) }}
                        @endif
                        @if(($entry->assessment_details['expected_assessors'] ?? 0) > 0)
                            · assessors {{ $entry->assessment_details['complete_assessors'] ?? 0 }}/{{ $entry->assessment_details['expected_assessors'] }} complete
                        @endif
                        @switch($entry->assessment_details['interview_reason'] ?? null)
                            @case('no_assessment')<div>No interview assessment recorded.</div>@break
                            @case('awaiting_assessor')<div>Waiting for assigned assessor(s) to complete marks.</div>@break
                        @endswitch
                    </div>
                @endif
            </td>
            <td>
                @if($dec)
                    <span class="badge bg-{{ $decisionBadge($dec->decision) }}">{{ str_replace('_', ' ', ucfirst($dec->decision)) }}</span>
                    <div class="small text-muted">{{ $dec->committee_approval_status === 'final' ? 'Final decision' : 'Recommended (pending approval)' }} · {{ $dec->decidedBy?->name }}</div>
                    @if($dec->decision_reason)<div class="small text-muted fst-italic">“{{ $dec->decision_reason }}”</div>@endif
                @else <span class="text-muted small">No decision</span> @endif
            </td>
            <td>
            @if($list->status !== 'superseded')
                <div class="d-flex flex-column gap-2">
                    @php
                        $canRecord = $isCentralAdmin
                            ? $list->status !== 'published'
                            : (in_array($list->status, ['generated', 'under_review'], true) && !$list->recommendations_submitted_at);
                    @endphp
                    @if($canRecord)
                    <form method="POST" action="{{ route($routePrefix . '.merit-entries.decision', $entry) }}" class="d-flex gap-1">
                        @csrf
                        <select name="decision" class="form-select form-select-sm" required>
                            <option value="">{{ $isCentralAdmin ? 'Final decision…' : 'Recommend…' }}</option>
                            @foreach($decisions as $d)<option value="{{ $d }}" @selected($dec?->decision === $d)>{{ str_replace('_', ' ', ucfirst($d)) }}</option>@endforeach
                        </select>
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason (optional)">
                        <button class="btn btn-sm btn-outline-primary" title="{{ $isCentralAdmin ? 'Record final decision' : 'Record recommendation' }}"><i class="fa-solid fa-check"></i></button>
                    </form>
                    @endif
                    @if($isCentralAdmin && $dec?->decision === 'waiting_list' && in_array($list->status, ['approved', 'published']))
                    <form method="POST" action="{{ route($routePrefix . '.merit-entries.promote', $entry) }}" class="d-flex gap-1" onsubmit="return confirm('Promote this waiting-list candidate? A seat will be allocated if available.')">
                        @csrf
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Promotion reason (required)" required>
                        <button class="btn btn-sm btn-success">Promote</button>
                    </form>
                    @endif
                    @if($isCentralAdmin && in_array($list->status, ['under_review', 'approved', 'published']))
                    <form method="POST" action="{{ route($routePrefix . '.merit-entries.disqualify', $entry) }}" class="d-flex gap-1" onsubmit="return confirm('Disqualify this candidate? This frees any allocated seat and is audited.')">
                        @csrf
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Disqualification reason (required)" required>
                        <button class="btn btn-sm btn-outline-danger">Disqualify</button>
                    </form>
                    @endif
                </div>
            @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="11" class="text-center text-muted py-4">No candidates match these filters.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mb-3">{{ $entries->links() }}</div>

<div class="card p-3">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-list-check me-1 text-primary"></i> Selection Audit History</h6>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Application</th><th>Details</th></tr></thead>
        <tbody>
        @forelse($audits as $audit)
            <tr>
                <td class="small">{{ $audit->created_at?->format('d M Y, H:i') }}</td>
                <td>{{ $audit->actor?->name ?? '—' }}</td>
                <td><span class="badge bg-secondary">{{ str_replace('_', ' ', $audit->action) }}</span></td>
                <td>{{ $audit->application_id ? '#' . $audit->application_id : '—' }}</td>
                <td class="small text-muted">
                    @if($audit->old_values || $audit->new_values) {{ collect($audit->old_values ?? [])->map(fn($v,$k) => "$k: $v")->implode(' → ') }} @if($audit->new_values) {{ collect($audit->new_values)->except(['scoring_configuration'])->map(fn($v,$k) => is_scalar($v) ? "$k: $v" : '')->implode(', ') }} @endif @endif
                    @if($audit->reason)<span class="fst-italic">“{{ $audit->reason }}”</span>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-muted text-center py-3">No audit events yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
