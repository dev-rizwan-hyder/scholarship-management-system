@extends('layouts.admin')
@section('title', $university->name . ' | Scholarship System')
@section('page-title', 'University Details')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div class="d-flex align-items-center gap-3">
        @if($university->logo)<img src="{{ asset('storage/' . $university->logo) }}" alt="" style="width:64px;height:64px;object-fit:contain;">@endif
        <div>
            <h4 class="fw-bold mb-1">{{ $university->name }}</h4>
            <div class="text-muted small">
                <span class="fw-semibold">{{ $university->code }}</span> &middot; {{ ucfirst($university->type ?? '') }}
                @if($university->city) &middot; {{ $university->city }} @endif
                @if($university->established_year) &middot; Est. {{ $university->established_year }} @endif
            </div>
        </div>
    </div>
    <div class="d-flex gap-2">
        @if($university->status === 'active')
            <form method="POST" action="{{ route('admin.universities.deactivate', $university->id) }}">@csrf<button type="submit" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-ban me-1"></i> Deactivate</button></form>
        @else
            <form method="POST" action="{{ route('admin.universities.activate', $university->id) }}">@csrf<button type="submit" class="btn btn-outline-success rounded-pill"><i class="fa-solid fa-circle-check me-1"></i> Activate</button></form>
        @endif
        <a href="{{ route('admin.universities.edit', $university->id) }}" class="btn btn-outline-warning rounded-pill"><i class="fa-solid fa-pen me-1"></i> Edit</a>
        <a href="{{ route('admin.universities.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach([['Sessions', $university->academic_sessions_count, 'fa-calendar-days', '#f59e0b'], ['Scholarships', $university->scholarships_count, 'fa-award', '#dc2626'], ['University Admins', $university->university_admins_count, 'fa-user-shield', '#7c3aed'], ['Student Profiles', $university->student_profiles_count, 'fa-user-graduate', '#db2777']] as [$label, $value, $icon, $color])
        <div class="col-6 col-lg-3">
            <div class="card p-3 d-flex flex-row align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:{{ $color }};color:#fff;"><i class="fa-solid {{ $icon }}"></i></div>
                <div><div class="fs-4 fw-bold lh-1">{{ $value }}</div><div class="text-muted small">{{ $label }}</div></div>
            </div>
        </div>
    @endforeach
</div>

<div class="card p-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h6 class="fw-bold mb-0"><i class="fa-solid fa-list-check me-1 text-primary"></i> Onboarding Progress</h6>
        <span class="badge rounded-pill {{ $onboarding['completed'] === $onboarding['total'] ? 'bg-success' : 'bg-warning text-dark' }}">
            {{ $onboarding['completed'] }}/{{ $onboarding['total'] }} complete
        </span>
    </div>
    <div class="progress mb-3" role="progressbar" aria-valuenow="{{ $onboarding['completed'] }}" aria-valuemin="0" aria-valuemax="{{ $onboarding['total'] }}">
        <div class="progress-bar bg-success" style="width: {{ $onboarding['total'] ? round($onboarding['completed'] / $onboarding['total'] * 100) : 0 }}%"></div>
    </div>
    <div class="row g-2">
        @foreach($onboarding['steps'] as $step)
            <div class="col-md-4">
                <div class="d-flex align-items-center gap-2 border rounded-3 p-2 h-100">
                    @if($step['done'])
                        <i class="fa-solid fa-circle-check text-success"></i><span>{{ $step['label'] }}</span>
                    @else
                        <i class="fa-solid fa-circle-exclamation text-warning"></i>
                        <span>{{ $step['label'] }}</span>
                        <a href="{{ $step['route'] }}" class="btn btn-sm btn-outline-primary ms-auto rounded-pill">Add</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    @if($onboarding['missing'])
        <p class="small text-muted mb-0 mt-2">Missing configuration: {{ implode(', ', $onboarding['missing']) }}. The university can be activated, but students and administrators will have an incomplete setup until these are added. Existing CRUD pages remain available at any time.</p>
    @else
        <p class="small text-muted mb-0 mt-2">Onboarding complete — this university has an academic session and an assigned administrator. Students belong directly to the university.</p>
    @endif
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h6 class="fw-bold mb-3">About</h6>
            @if($university->description)<p>{{ $university->description }}</p>@endif
            <div class="row g-2 small">
                <div class="col-sm-6"><div class="text-muted">Status</div><div class="fw-semibold">{{ ucfirst($university->status) }}</div></div>
                <div class="col-sm-6"><div class="text-muted">Accreditation</div><div class="fw-semibold">{{ $university->accreditation ?: '&mdash;' }}</div></div>
                <div class="col-sm-6"><div class="text-muted">Website</div><div class="fw-semibold">@if($university->website)<a href="{{ $university->website }}" target="_blank" rel="noopener">{{ $university->website }}</a>@else &mdash; @endif</div></div>
                <div class="col-sm-6"><div class="text-muted">Email / Phone</div><div class="fw-semibold">{{ $university->email ?: '&mdash;' }}<br>{{ $university->phone ?: '' }}</div></div>
                <div class="col-12"><div class="text-muted">Address</div><div class="fw-semibold">{{ trim(($university->address ?? '') . ' ' . ($university->city ?? '') . ' ' . ($university->province ?? '') . ' ' . ($university->country ?? '')) ?: '&mdash;' }}</div></div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h6 class="fw-bold mb-3">University Administrators</h6>
            @forelse($university->universityAdmins as $ua)
                <div class="d-flex justify-content-between border-bottom py-2">
                    <div><div class="fw-semibold">{{ $ua->name }}</div><div class="small text-muted">{{ $ua->email }}</div></div>
                    <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill align-self-center">University Admin</span>
                </div>
            @empty
                <p class="text-muted mb-0">No university administrator assigned yet. <a href="{{ route('admin.university-admins.create') }}">Create one</a>.</p>
            @endforelse
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4">
            <h6 class="fw-bold mb-3">Academic Sessions</h6>
            <div class="small">
                <div class="fw-semibold mt-2">Sessions</div>
                @forelse($university->academicSessions as $s)<div>{{ $s->name }} <span class="text-muted">({{ $s->academic_year }}) — {{ ucfirst($s->session_status) }}</span></div>@empty<div class="text-muted">None</div>@endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4">
            <h6 class="fw-bold mb-3">Scholarships</h6>
            @forelse($scholarships as $s)
                <div class="d-flex justify-content-between border-bottom py-2">
                    <a href="{{ route('admin.scholarships.show', $s->id) }}" class="text-decoration-none fw-semibold">{{ $s->name }}</a>
                    <span class="badge rounded-pill badge-status-{{ $s->status }}">{{ ucfirst($s->status) }}</span>
                </div>
            @empty
                <p class="text-muted mb-0">No scholarships assigned to this university yet.</p>
            @endforelse
            <div class="mt-2">{{ $scholarships->links() }}</div>
        </div>
    </div>
</div>
@endsection
