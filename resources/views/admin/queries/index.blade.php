@extends('layouts.admin')
@section('title', 'Student Queries | Scholarship System')
@section('page-title', 'Student Queries')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><i class="fa-solid fa-circle-question me-1"></i> Student Queries</h4>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card p-3 mb-3">
    <form method="GET" action="{{ route('admin.queries.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                <option value="replied" {{ request('status') === 'replied' ? 'selected' : '' }}>Replied</option>
                <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
            </select>
        </div>
        <div class="col-md-auto">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <a href="{{ route('admin.queries.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Student</th><th>Subject</th><th>Status</th><th>Last Activity</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                @forelse($queries as $query)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $query->student?->name ?? '—' }}</div>
                            <div class="small text-muted">{{ $query->student?->email ?? '' }}</div>
                        </td>
                        <td class="fw-semibold">{{ $query->subject }}</td>
                        <td>
                            @if($query->status === 'resolved')
                                <span class="badge bg-success">Resolved</span>
                            @elseif($query->status === 'replied')
                                <span class="badge bg-info text-dark">Replied</span>
                            @else
                                <span class="badge bg-warning text-dark">Open</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $query->updated_at?->format('d M Y, H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.queries.show', $query) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-eye me-1"></i> View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <i class="fa-solid fa-circle-question fa-2x mb-2 d-block" style="color:#cbd5e1;"></i>
                            No student queries found.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
