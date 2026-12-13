@extends('layouts.admin')
@section('title', 'Student Applications | Scholarship System')
@section('page-title', 'Student Applications')

@push('styles')
<style>
    .filter-card { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 20px; }
    .filter-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; align-items: flex-end; }
    .search-btn { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; border: none; }
    .status-approved { background: #dcfce7; color: #166534; }
    .status-rejected { background: #fee2e2; color: #991b1b; }
    .status-withdrawn { background: #e2e8f0; color: #475569; }
    .status-pending { background: #fef3c7; color: #92400e; }
</style>
@endpush

@section('role-content')

<div class="page-header">
    <div>
        <h1>Student Applications</h1>
        <p style="color: #64748b; margin: 0;">Review and manage all scholarship applications</p>
    </div>
</div>

<div class="filter-card">
    <form method="GET" action="{{ route(($routePrefix ?? 'admin') . '.applications.index') }}" class="filter-row">
        <div class="form-group mb-0">
            <label class="form-label">Application Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                <option value="Pending" {{ request('status') == 'Pending' ? 'selected' : '' }}>Pending</option>
                <option value="Approved" {{ request('status') == 'Approved' ? 'selected' : '' }}>Approved</option>
                <option value="Rejected" {{ request('status') == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                <option value="Withdrawn" {{ request('status') == 'Withdrawn' ? 'selected' : '' }}>Withdrawn</option>
            </select>
        </div>
        <button type="submit" class="btn search-btn" style="margin-top: 20px;"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
        @if(request('status'))
            <a href="{{ route(($routePrefix ?? 'admin') . '.applications.index') }}" class="btn btn-outline-secondary" style="margin-top: 20px;">Clear Filters</a>
        @endif
    </form>
</div>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Scholarship</th>
                    <th>Applied Date</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($applications as $row)
                    <tr>
                        <td>
                            <div class="fw-semibold" style="color: #1e293b;">
                                <i class="fa-solid fa-user-graduate me-2" style="color: #60a5fa;"></i>{{ $row->student->name }}
                            </div>
                            <small class="text-muted">{{ $row->student->email }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold" style="color: #1e293b;">{{ $row->scholarship->name }}</div>
                            <small class="text-muted">{{ $row->scholarship->scholarship_code ?? '—' }}</small>
                        </td>
                        <td><small class="text-muted">{{ $row->created_at ? $row->created_at->format('d M Y') : '—' }}</small></td>
                        <td>
                            @if($row->status == "Approved")
                                <span class="badge status-approved">Approved</span>
                            @elseif($row->status == "Rejected")
                                <span class="badge status-rejected">Rejected</span>
                            @elseif($row->status == "Withdrawn")
                                <span class="badge status-withdrawn">Withdrawn</span>
                            @else
                                <span class="badge status-pending">Pending</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route(($routePrefix ?? 'admin') . '.applications.show', $row->id) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="fa-solid fa-file-lines"></i>
                                <h5>No applications found</h5>
                                <p>Applications will appear here as students submit them</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    @if(method_exists($applications, 'links'))
        {{ $applications->links() }}
    @endif
</div>

@endsection
