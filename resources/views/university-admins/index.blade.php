@extends('layouts.admin')
@section('title', 'University Admins | Scholarship System')
@section('page-title', 'University Admins')
@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><i class="fa-solid fa-user-shield me-1 text-primary"></i> University Administrators</h4>
    <a href="{{ route('admin.university-admins.create') }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-plus me-1"></i> Add University Admin</a>
</div>
<div class="card p-3 mb-3">
    <form method="GET" action="{{ route('admin.university-admins.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small mb-1">Search</label><input type="text" name="q" class="form-control" placeholder="Name or email" value="{{ request('q') }}"></div>
        <div class="col-md-3"><label class="form-label small mb-1">University</label><select name="university_id" class="form-select"><option value="">All universities</option>@foreach($universities as $u)<option value="{{ $u->id }}" {{ (string) request('university_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select></div>
        <div class="col-md-1 d-grid"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button></div>
    </form>
</div>
<div class="card p-0 overflow-hidden"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Administrator</th><th>University</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse($administrators as $adminUser)
        <tr>
            <td><div class="fw-semibold">{{ $adminUser->name }}</div><div class="small text-muted">{{ $adminUser->email }}</div></td>
            <td>{{ $adminUser->university?->name ?? '&mdash;' }}</td>
            <td><span class="badge rounded-pill {{ $adminUser->isActive() ? 'bg-success' : 'bg-secondary' }}">{{ $adminUser->isActive() ? 'Active' : 'Inactive' }}</span></td>
            <td class="text-end text-nowrap">
                <a href="{{ route('admin.university-admins.edit', $adminUser->id) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fa-solid fa-pen"></i></a>
                <a href="{{ route('admin.university-admins.reset-password-form', $adminUser->id) }}" class="btn btn-sm btn-outline-primary" title="Reset password"><i class="fa-solid fa-key"></i></a>
                @if($adminUser->isActive())
                    <form method="POST" action="{{ route('admin.university-admins.deactivate', $adminUser->id) }}" class="d-inline" onsubmit="return confirm('Deactivate this administrator? They will no longer be able to log in or use the API.')">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" title="Deactivate"><i class="fa-solid fa-ban"></i></button></form>
                @else
                    <form method="POST" action="{{ route('admin.university-admins.activate', $adminUser->id) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-success" title="Activate"><i class="fa-solid fa-circle-check"></i></button></form>
                @endif
                <form method="POST" action="{{ route('admin.university-admins.destroy', $adminUser->id) }}" class="d-inline" onsubmit="return confirm('Delete this university administrator permanently?')">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="4" class="text-center text-muted py-4">No university administrators found.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $administrators->links() }}</div>
@endsection
