@extends('layouts.admin')
@section('title', 'Communication Audits | Scholarship System')
@section('page-title', 'Communication Audits')

@push('styles')
<style>
    .filter-card { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 20px; }
    .filter-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; align-items: flex-end; }
    .search-btn { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; border: none; }
    .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
    .table-actions { display: flex; gap: 4px; justify-content: flex-end; }
</style>
@endpush

@section('role-content')

<div class="page-header">
    <div>
        <h1>Communication Audits</h1>
        <p style="color: #64748b; margin: 0;">Track all messages, notifications, and document activities. Content is never stored here.</p>
    </div>
</div>

<div class="filter-card">
    <form method="GET" action="{{ route('admin.communication-audits.index') }}" class="filter-row">
        <div class="form-group mb-0">
            <label class="form-label">Action Type</label>
            <select name="action" class="form-select">
                <option value="">All actions</option>
                @foreach($actions as $action)
                    <option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn search-btn" style="margin-top: 20px;"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
    </form>
</div>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Action</th>
                    <th>Actor</th>
                    <th>Recipient</th>
                    <th>Subject</th>
                    <th>University</th>
                    <th class="text-end">Details</th>
                </tr>
            </thead>
            <tbody>
                @forelse($audits as $audit)
                    <tr>
                        <td>
                            <small class="text-muted">
                                {{ $audit->created_at ? $audit->created_at->format('d M Y, H:i') : '—' }}
                            </small>
                        </td>
                        <td>
                            <span class="badge bg-secondary">{{ $audit->action }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold" style="color: #1e293b;">{{ $audit->actor?->name ?? 'System' }}</div>
                            <small class="text-muted">{{ $audit->actor?->email ?? '—' }}</small>
                        </td>
                        <td>
                            @if($audit->recipient)
                                <div class="fw-semibold" style="color: #1e293b;">{{ $audit->recipient?->name ?? '—' }}</div>
                                <small class="text-muted">{{ $audit->recipient?->email ?? '—' }}</small>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <small class="text-muted">
                                {{ $audit->subject_type }} <span class="badge bg-info">#{{ $audit->subject_id }}</span>
                            </small>
                        </td>
                        <td>
                            {{ $audit->university?->name ?? '—' }}
                        </td>
                        <td class="text-end">
                            @if($audit->metadata)
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#details-{{ $loop->index }}" aria-expanded="false">
                                    <i class="fa-solid fa-code"></i>
                                </button>
                                <div class="collapse mt-2" id="details-{{ $loop->index }}">
                                    <code class="d-block p-2" style="background: #f1f5f9; border-radius: 4px; font-size: 0.75rem; overflow-x: auto;">{{ json_encode($audit->metadata, JSON_PRETTY_PRINT) }}</code>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="fa-solid fa-shield-halved"></i>
                                <h5>No audit records found</h5>
                                <p>Communication events will appear here as they occur</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $audits->links() }}
</div>

@endsection
