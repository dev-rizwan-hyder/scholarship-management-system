@extends('layouts.admin')
@section('title', 'Student Profile Verification | Scholarship System')
@section('page-title', 'Student Profile Verification')
@section('role-content')
<div class="mb-3">
    <h4 class="mb-1"><i class="fa-solid fa-user-check me-1 text-primary"></i> Student Profile Verification</h4>
    <p class="text-muted small mb-0">
        @if($isCentralAdmin)
            University profile verification for all students. Students can browse and apply for scholarships only after their profile is approved.
        @else
            Confirm that these students belong to your university and that their academic details are correct. Approved students can browse and apply for your university's scholarships.
        @endif
        This is separate from account activation and from scholarship application approval.
    </p>
</div>

@php
    $tabs = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];
    if ($isCentralAdmin) { $tabs['not_submitted'] = 'Not Submitted'; }
    $tabs['all'] = 'All';
@endphp
<ul class="nav nav-pills mb-3 gap-1">
    @foreach($tabs as $key => $label)
        <li class="nav-item">
            <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route($routePrefix . '.student-verifications.index', array_merge(request()->except(['status', 'page']), ['status' => $key])) }}">
                {{ $label }} @isset($counts[$key])<span class="badge {{ $status === $key ? 'bg-light text-dark' : 'bg-secondary' }} ms-1">{{ $counts[$key] }}</span>@endisset
            </a>
        </li>
    @endforeach
</ul>

<div class="card p-3 mb-3">
    <form method="GET" action="{{ route($routePrefix . '.student-verifications.index') }}" class="row g-2 align-items-end">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="col-md-5"><label class="form-label small mb-1">Search student</label><input type="text" name="q" class="form-control" placeholder="Name or email" value="{{ request('q') }}"></div>
        @if($isCentralAdmin)
            <div class="col-md-4"><label class="form-label small mb-1">University</label>
                <select name="university_id" class="form-select"><option value="">All universities</option>
                    @foreach($universities as $u)<option value="{{ $u->id }}" @selected((string) request('university_id') === (string) $u->id)>{{ $u->name }}</option>@endforeach
                </select></div>
        @endif
        <div class="col-md-3 d-flex gap-1"><button class="btn btn-primary flex-grow-1"><i class="fa-solid fa-filter me-1"></i> Filter</button><a href="{{ route($routePrefix . '.student-verifications.index', ['status' => $status]) }}" class="btn btn-outline-secondary">Clear</a></div>
    </form>
</div>

<div class="card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Student</th><th>University</th><th>CGPA</th><th>Semester</th><th>Profile</th><th>Submitted</th><th>Status</th><th class="text-end">Action</th>
            </tr></thead>
            <tbody>
            @forelse($profiles as $profile)
                @php $c = $profile->completeness(); @endphp
                <tr>
                    <td><div class="fw-semibold">{{ $profile->user?->name }}</div><div class="small text-muted">{{ $profile->user?->email }}</div></td>
                    <td>{{ $profile->university?->name ?? '—' }}</td>
                    <td>{{ $profile->cgpa ?? '—' }}</td>
                    <td>{{ $profile->semester ?? '—' }}</td>
                    <td class="small">{{ $c['filled'] }}/{{ $c['total'] }} fields</td>
                    <td class="small">{{ $profile->verification_submitted_at?->format('d M Y, H:i') ?? '—' }}</td>
                    <td><span class="badge bg-{{ $profile->verificationBadge() }}">{{ $profile->verificationLabel() }}</span></td>
                    <td class="text-end">
                        @if($profile->university_id)
                            <a href="{{ route($routePrefix . '.student-verifications.show', $profile) }}" class="btn btn-sm {{ $profile->isVerificationPending() ? 'btn-primary' : 'btn-outline-primary' }}">{{ $profile->isVerificationPending() ? 'Review' : 'View' }}</a>
                        @else
                            <span class="small text-muted">No university selected</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">
                    @if($status === 'pending') No student profiles are waiting for verification. @else No student profiles match these filters. @endif
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $profiles->links() }}</div>
@endsection
