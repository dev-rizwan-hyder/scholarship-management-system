@extends('layouts.student')
@section('title', 'My Queries | Scholarship System')
@section('page-title', 'My Queries')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><i class="fa-solid fa-circle-question me-1"></i> My Queries</h4>
    <a href="{{ route('student.queries.create') }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-plus me-1"></i> Submit a Query</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Subject</th><th>Status</th><th>Last Activity</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                @forelse($queries as $query)
                    <tr>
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
                            <a href="{{ route('student.queries.show', $query) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-eye me-1"></i> View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            <i class="fa-solid fa-circle-question fa-2x mb-2 d-block" style="color:#cbd5e1;"></i>
                            You have not submitted any queries yet.<br>
                            <a href="{{ route('student.queries.create') }}" class="btn btn-sm btn-primary rounded-pill mt-2">Submit a Query</a>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
