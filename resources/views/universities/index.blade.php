@extends('layouts.admin')
@section('title', 'Universities | Scholarship System')
@section('page-title', 'Universities')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><i class="fa-solid fa-building-columns me-1 text-primary"></i> Universities</h4>
    <a href="{{ route('admin.universities.create') }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-plus me-1"></i> Add University</a>
</div>

<div class="card p-3 mb-3">
    <form method="GET" action="{{ route('admin.universities.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Name or code" value="{{ request('q') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Type</label>
            <select name="type" class="form-select">
                <option value="">All</option>
                <option value="public" {{ request('type') === 'public' ? 'selected' : '' }}>Public</option>
                <option value="private" {{ request('type') === 'private' ? 'selected' : '' }}>Private</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div class="col-md-1 d-grid"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button></div>
    </form>
</div>

<div class="card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>University</th><th>Type</th><th>Location</th><th>Structure</th><th>Scholarships</th><th>Setup</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            @forelse($universities as $u)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if($u->logo)<img src="{{ asset('storage/' . $u->logo) }}" alt="" style="width:38px;height:38px;object-fit:contain;">@endif
                            <div>
                                <a href="{{ route('admin.universities.show', $u->id) }}" class="fw-semibold text-decoration-none">{{ $u->name }}</a>
                                <div class="small text-muted">{{ $u->code }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ ucfirst($u->type ?? '') }}</td>
                    <td>{{ trim(($u->city ?? '') . ($u->province ? ', ' . $u->province : '')) ?: '&mdash;' }}</td>
                    <td class="small">
                        {{ $u->academic_sessions_count }} academic sessions &middot; {{ $u->university_admins_count }} administrators
                    </td>
                    <td>{{ $u->scholarships_count }}</td>
                    @php($setupDone = ($u->academic_sessions_count > 0) + ($u->university_admins_count > 0))
                    <td>
                        <div class="progress" style="min-width:90px;height:8px;" title="{{ $setupDone }}/2 onboarding steps complete">
                            <div class="progress-bar {{ $setupDone === 2 ? 'bg-success' : 'bg-warning' }}" style="width: {{ $setupDone * 50 }}%"></div>
                        </div>
                        <div class="small text-muted">{{ $setupDone }}/2</div>
                    </td>
                    <td><span class="badge rounded-pill {{ $u->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($u->status) }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.universities.show', $u->id) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                        <a href="{{ route('admin.universities.edit', $u->id) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fa-solid fa-pen"></i></a>
                        @if($u->status === 'active')
                            <form method="POST" action="{{ route('admin.universities.deactivate', $u->id) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" title="Deactivate"><i class="fa-solid fa-ban"></i></button></form>
                        @else
                            <form method="POST" action="{{ route('admin.universities.activate', $u->id) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-success" title="Activate"><i class="fa-solid fa-circle-check"></i></button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.universities.destroy', $u->id) }}" class="d-inline" onsubmit="return confirm('Delete this university permanently?\n\n- Its scholarships will be unassigned from it (the scholarships themselves are kept).\n- Its university admins and staff accounts will be deleted.\n- Its students keep their accounts but must select a university again.\n\nThis cannot be undone.')">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No universities found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $universities->links() }}</div>
@endsection
