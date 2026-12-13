@extends('layouts.admin')
@section('title', 'Students | Scholarship System')
@section('page-title', 'Student Affiliations')
@section('role-content')
<div class="mb-3">
    <h4 class="mb-1"><i class="fa-solid fa-user-graduate me-1 text-primary"></i> Student Affiliations</h4>
    <p class="text-muted small mb-0">University and academic-session affiliation for students with a saved profile. Profiles are created at registration. Changing a student's university resets their verification to Pending for the new university.</p>
</div>

<div class="card p-3 mb-3">
    <form method="GET" action="{{ route($routePrefix . '.students.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small mb-1">Search student</label><input type="text" name="q" class="form-control" placeholder="Name or email" value="{{ request('q') }}"></div>
        @if(auth()->user()->isAdmin())
        <div class="col-md-3"><label class="form-label small mb-1">University</label><select name="university_id" class="form-select"><option value="">All universities</option><option value="unassigned" {{ request('university_id') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>@foreach($universities as $u)<option value="{{ $u->id }}" {{ (string) request('university_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select></div>
        @endif
        <div class="col-md-1 d-grid"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button></div>
    </form>
</div>

<div class="card p-0 overflow-hidden"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Student</th><th>University</th><th>Academic Session</th><th>Semester</th><th>CGPA</th><th>Verification</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse($profiles as $profile)
        <tr>
            <td><div class="fw-semibold">{{ $profile->user?->name ?? 'Student #' . $profile->user_id }}</div><div class="small text-muted">{{ $profile->user?->email }}</div></td>
            <td>@if($profile->university){{ $profile->university->name }}@else<span class="text-warning fw-semibold">Unassigned</span>@endif</td>
            <td>{{ $profile->academicSession?->name ?? '&mdash;' }}</td>
            <td>{{ $profile->semester ?? '&mdash;' }}</td>
            <td>{{ $profile->cgpa ?? '&mdash;' }}</td>
            <td><span class="badge bg-{{ $profile->verificationBadge() }}">{{ $profile->verificationLabel() }}</span></td>
            <td class="text-end">
                <a href="{{ route($routePrefix . '.students.affiliation.edit', $profile->id) }}" class="btn btn-sm btn-outline-warning rounded-pill px-3"><i class="fa-solid fa-pen me-1"></i> Affiliation</a>
                @if($profile->user)
                    @if($profile->user->is_active ?? true)
                        <form method="POST" action="{{ route($routePrefix . '.users.deactivate', $profile->user->id) }}" class="d-inline" onsubmit="return confirm('Deactivate this student account? They will no longer be able to log in. Their records are preserved.')">
                            @csrf<button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="fa-solid fa-ban me-1"></i>Deactivate</button>
                        </form>
                    @else
                        <span class="badge bg-danger">Inactive</span>
                        <form method="POST" action="{{ route($routePrefix . '.users.activate', $profile->user->id) }}" class="d-inline">
                            @csrf<button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="fa-solid fa-circle-check me-1"></i>Activate</button>
                        </form>
                    @endif
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center text-muted py-4">No student profiles found. Students get a profile when they first apply for a scholarship.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $profiles->links() }}</div>
@endsection
