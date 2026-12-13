@extends('layouts.app')
@section('title', 'Reports | Scholarship System')
@section('page-title', 'Reports')
@section('content')
<div class="card p-4">
    <h4 class="mb-1"><i class="fa-solid fa-file-csv me-1 text-primary"></i> CSV Reports</h4>
    <p class="text-muted small">Downloadable CSV exports. University administrators only ever receive their own university's data.</p>

    <h5 class="mt-4">Applications</h5>
    <form method="GET" action="{{ route('reports.applications.export') }}" class="row g-2 align-items-end mb-2">
        <div class="col-md-4">
            <label class="form-label small mb-1">Scholarship</label>
            <select name="scholarship_id" class="form-select"><option value="">All scholarships</option>@foreach($scholarships as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select"><option value="">All statuses</option><option>Pending</option><option>Approved</option><option>Rejected</option><option>Withdrawn</option></select>
        </div>
        <div class="col-md-3 d-grid"><button class="btn btn-primary">Download applications CSV</button></div>
    </form>

    <h5 class="mt-4">Final selections</h5>
    <form method="GET" action="{{ route('reports.selections.export') }}" class="row g-2 align-items-end mb-2">
        <div class="col-md-4">
            <label class="form-label small mb-1">Scholarship</label>
            <select name="scholarship_id" class="form-select"><option value="">All scholarships</option>@foreach($scholarships as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Decision</label>
            <select name="decision" class="form-select"><option value="">All final decisions</option><option>selected</option><option>waiting_list</option><option>not_selected</option><option>disqualified</option></select>
        </div>
        <div class="col-md-3 d-grid"><button class="btn btn-primary">Download selections CSV</button></div>
    </form>

    <h5 class="mt-4">Published merit lists</h5>
    @forelse($publishedLists as $list)
        <div class="d-flex justify-content-between align-items-center border rounded-3 p-2 mb-2">
            <span>{{ $list->scholarship?->name }} &middot; Version {{ $list->version }} &middot; {{ $list->ranked_candidates }} ranked candidates</span>
            <a href="{{ route('reports.merit.export', $list) }}" class="btn btn-sm btn-outline-primary rounded-pill">Download entries CSV</a>
        </div>
    @empty
        <div class="alert alert-info mb-0">No published merit lists yet.</div>
    @endforelse
</div>
@endsection
