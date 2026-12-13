@extends('layouts.admin')
@section('title', 'Academic Sessions | Scholarship System')
@section('page-title', 'Academic Sessions')
@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><i class="fa-regular fa-calendar-days me-1 text-primary"></i> Academic Sessions</h4>
    <a href="{{ route($routePrefix . '.sessions.create') }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-plus me-1"></i> Add Session</a>
</div>
<div class="card p-3 mb-3">
    <form method="GET" action="{{ route($routePrefix . '.sessions.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small mb-1">Search</label><input type="text" name="q" class="form-control" placeholder="Name or year" value="{{ request('q') }}"></div>
        @if(auth()->user()->isAdmin())
        <div class="col-md-3"><label class="form-label small mb-1">University</label><select name="university_id" class="form-select"><option value="">All universities</option>@foreach($universities as $u)<option value="{{ $u->id }}" {{ (string) request('university_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select></div>
        @endif
        <div class="col-md-2"><label class="form-label small mb-1">Session Status</label><select name="session_status" class="form-select"><option value="">All</option>@foreach(['draft','upcoming','active','completed','archived'] as $s)<option value="{{ $s }}" {{ request('session_status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small mb-1">Applications</label><select name="application_status" class="form-select"><option value="">All</option><option value="open" {{ request('application_status') === 'open' ? 'selected' : '' }}>Open</option><option value="closed" {{ request('application_status') === 'closed' ? 'selected' : '' }}>Closed</option></select></div>
        <div class="col-md-1 d-grid"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button></div>
    </form>
</div>
<div class="card p-0 overflow-hidden"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Session</th><th>University</th><th>Dates</th><th>Session Status</th><th>Applications</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse($sessions as $session)
        <tr>
            <td><div class="fw-semibold">{{ $session->name }}</div><div class="small text-muted">{{ $session->academic_year ?: '&mdash;' }}</div></td>
            <td>{{ $session->university?->name ?? '&mdash;' }}</td>
            <td class="small">{{ $session->start_date?->format('d M Y') ?: '&mdash;' }} &ndash; {{ $session->end_date?->format('d M Y') ?: '&mdash;' }}
                @if($session->application_open_date || $session->application_close_date)
                    <div class="text-muted">Applications: {{ $session->application_open_date?->format('d M Y') ?: '&hellip;' }} &ndash; {{ $session->application_close_date?->format('d M Y') ?: '&hellip;' }}</div>
                @endif
            </td>
            <td><span class="badge rounded-pill {{ $session->session_status === 'active' ? 'bg-success' : ($session->session_status === 'completed' ? 'bg-secondary' : ($session->session_status === 'archived' ? 'bg-dark' : ($session->session_status === 'draft' ? 'bg-warning text-dark' : 'bg-primary'))) }}">{{ ucfirst($session->session_status) }}</span></td>
            <td><span class="badge rounded-pill {{ $session->application_status === 'open' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($session->application_status) }}</span></td>
            <td class="text-end text-nowrap">
                <a href="{{ route($routePrefix . '.sessions.edit', $session->id) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fa-solid fa-pen"></i></a>
                <form method="POST" action="{{ route($routePrefix . '.sessions.destroy', $session->id) }}" class="d-inline" onsubmit="return confirm('Delete this session permanently?')">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted py-4">No academic sessions found.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $sessions->links() }}</div>
@endsection
