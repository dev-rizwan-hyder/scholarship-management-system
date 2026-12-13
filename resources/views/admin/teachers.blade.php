@extends('layouts.admin')
@section('title', 'Panelists | Scholarship System')
@section('page-title', 'Panelists')

@push('styles')
<style>
    .filter-card { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 20px; }
    .filter-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; align-items: flex-end; }
    .search-btn { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; border: none; }
    .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
    .table-actions { display: flex; gap: 4px; justify-content: flex-end; }
    .status-active { background: #dcfce7; color: #166534; }
    .status-inactive { background: #fee2e2; color: #991b1b; }
</style>
@endpush

@section('role-content')

<div class="page-header">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1>Panelists</h1>
            <p style="color: #64748b; margin: 0;">Manage all registered interview panelists</p>
        </div>
        <div class="action-buttons">
            <a href="{{ route('admin.teachers.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Add Panelist</a>
        </div>
    </div>
</div>

<div class="filter-card">
    <form method="GET" action="{{ route('admin.teachers.index') }}" class="filter-row">
        <div class="form-group mb-0">
            <label class="form-label">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Name or email" value="{{ request('q') }}">
        </div>
        <div class="form-group mb-0">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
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
                    <th>Name</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($teachers as $row)
                    <tr>
                        <td>
                            <div class="fw-semibold" style="color: #1e293b;">
                                <i class="fa-solid fa-user me-2" style="color: #60a5fa;"></i>{{ $row->name }}
                            </div>
                        </td>
                        <td><code style="font-size: 0.85rem; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">{{ $row->email }}</code></td>
                        <td><small class="text-muted">{{ $row->phone ?? '—' }}</small></td>
                        <td><span class="badge status-{{ $row->is_active ?? true ? 'active' : 'inactive' }}">{{ $row->is_active ?? true ? 'Active' : 'Inactive' }}</span></td>
                        <td class="text-end">
                            <div class="table-actions">
                                <a href="{{ route('admin.teachers.show', $row->id) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                @if($row->is_active ?? true)
                                    <form method="POST" action="{{ route('admin.users.deactivate', $row->id) }}" class="d-inline" onsubmit="return confirm('Deactivate this panelist? They will no longer be able to log in.')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Deactivate"><i class="fa-solid fa-ban"></i></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.users.activate', $row->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Activate"><i class="fa-solid fa-circle-check"></i></button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.teachers.destroy', $row->id) }}" class="d-inline" onsubmit="return confirm('Delete this panelist permanently?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="fa-solid fa-users"></i>
                                <h5>No panelists found</h5>
                                <p>Get started by adding your first panelist</p>
                                <a href="{{ route('admin.teachers.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Add Panelist</a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    @if(method_exists($teachers, 'links'))
        {{ $teachers->links() }}
    @endif
</div>

@endsection
