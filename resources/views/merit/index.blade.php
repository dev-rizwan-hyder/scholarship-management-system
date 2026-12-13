@extends('layouts.admin')
@section('title', 'Merit Lists | Scholarship System')
@section('page-title', 'Merit Lists & Selection')
@section('role-content')
<div class="mb-3">
    <h4 class="mb-1"><i class="fa-solid fa-ranking-star me-1 text-primary"></i> Merit Lists &amp; Selection</h4>
    @if($routePrefix === 'university_admin')
        <p class="text-muted small mb-0">Review your university's merit rankings (60% academic + 40% interview), record a recommendation for each candidate and submit your recommendations. The Super Admin approves the final selection and publishes results to students.</p>
    @else
        <p class="text-muted small mb-0">Generate versioned merit lists from approved applications (60% academic + 40% interview), send them for university review, approve final selections (seat-checked) and publish results. Generation never publishes automatically.</p>
    @endif
    <p class="small mb-0 mt-1 text-muted">Stages: Merit Generated → Under University Review → Recommendations Submitted → Final Decisions Approved → Published.</p>
</div>

<div class="card p-3 mb-3">
    <form method="POST" action="{{ route($routePrefix . '.merit-lists.generate') }}" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-6">
            <label class="form-label small mb-1">Scholarship</label>
            <select name="scholarship_id" class="form-select" required>
                <option value="">Select scholarship…</option>
                @foreach($scholarships as $s)<option value="{{ $s->id }}" @selected((string) old('scholarship_id') === (string) $s->id)>{{ $s->name }}@if($s->universities->count() > 1) (shared: {{ $s->universities->count() }} universities)@endif</option>@endforeach
            </select>
            @error('scholarship_id')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        @if($routePrefix === 'admin')
        <div class="col-md-3">
            <label class="form-label small mb-1">University</label>
            <select name="university_id" class="form-select">
                <option value="">Only university (single)</option>
                @foreach($universities as $u)<option value="{{ $u->id }}" @selected((string) old('university_id') === (string) $u->id)>{{ $u->name }}</option>@endforeach
            </select>
            <div class="form-text">Shared scholarships get a separate merit list per university.</div>
            @error('university_id')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        @endif
        <div class="col-md-3 d-grid"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Generate Merit List</button></div>
    </form>
</div>

<div class="card p-3 mb-3">
    <form method="GET" action="{{ route($routePrefix . '.merit-lists.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small mb-1">Scholarship</label><select name="scholarship_id" class="form-select"><option value="">All scholarships</option>@foreach($scholarships as $s)<option value="{{ $s->id }}" @selected((string) request('scholarship_id') === (string) $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label small mb-1">Status</label><select name="status" class="form-select"><option value="">All statuses</option>@foreach($statuses as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ \App\Models\ScholarshipMeritList::STAGE_LABELS[$st] ?? str_replace('_', ' ', ucfirst($st)) }}</option>@endforeach</select></div>
        @if(auth()->user()->isAdmin())
        <div class="col-md-3"><label class="form-label small mb-1">University</label><select name="university_id" class="form-select"><option value="">All universities</option>@foreach($universities as $u)<option value="{{ $u->id }}" @selected((string) request('university_id') === (string) $u->id)>{{ $u->name }}</option>@endforeach</select></div>
        @endif
        <div class="col-md-1 d-grid"><button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-filter"></i></button></div>
    </form>
</div>

<div class="card p-0 overflow-hidden"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Scholarship</th><th>University</th><th>Version</th><th>Status</th><th>Ranked / Total</th><th>Weights</th><th>Generated</th><th class="text-end">Action</th></tr></thead>
    <tbody>
    @forelse($lists as $list)
        <tr>
            <td class="fw-semibold">{{ $list->scholarship?->name ?? '—' }}</td>
            <td>{{ $list->university?->name ?? 'Unassigned' }}</td>
            <td>v{{ $list->version }}</td>
            <td><span class="badge bg-{{ $list->stageBadge() }}">{{ $list->stageLabel() }}</span></td>
            <td>{{ $list->ranked_candidates }} / {{ $list->total_candidates }}</td>
            <td>{{ $list->academic_weight }}/{{ $list->interview_weight }}</td>
            <td class="small">{{ $list->generated_at?->format('d M Y, H:i') }}<br><span class="text-muted">{{ $list->generatedBy?->name }}</span></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary rounded-pill" href="{{ route($routePrefix . '.merit-lists.show', $list) }}">View</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center text-muted py-4">No merit lists yet. Generate one for a scholarship above.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $lists->links() }}</div>
@endsection
