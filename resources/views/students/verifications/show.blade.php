@extends('layouts.admin')
@section('title', 'Verify ' . ($profile->user?->name ?? 'Student') . ' | Scholarship System')
@section('page-title', 'Student Profile Verification')
@section('role-content')
@php
    $c = $profile->completeness();
    $actionLabels = [
        'student_profile_submitted' => 'Submitted for verification',
        'student_profile_resubmitted' => 'Resubmitted for verification',
        'student_profile_approved' => 'Approved',
        'student_profile_rejected' => 'Rejected',
        'student_profile_university_changed' => 'University changed (verification reset)',
    ];
@endphp
<div class="mb-3 d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h4 class="mb-1">{{ $profile->user?->name }}</h4>
        <div class="text-muted small">{{ $profile->user?->email }} · Account {{ $profile->user?->isActive() ? 'active' : 'deactivated' }}</div>
    </div>
    <span class="badge bg-{{ $profile->verificationBadge() }} fs-6">{{ $profile->verificationLabel() }}</span>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card p-4 mb-3">
            <h5 class="mb-3">Submitted profile</h5>
            <dl class="row mb-0">
                <dt class="col-sm-5">University</dt><dd class="col-sm-7">{{ $profile->university?->name ?? '—' }}</dd>
                <dt class="col-sm-5">Academic session</dt><dd class="col-sm-7">{{ $profile->academicSession?->name ?? '—' }}</dd>
                <dt class="col-sm-5">University ID</dt><dd class="col-sm-7">{{ $profile->university_student_id ?? '—' }}</dd>
                <dt class="col-sm-5">Academic year</dt><dd class="col-sm-7">{{ $profile->academic_year ?? '—' }}</dd>
                <dt class="col-sm-5">CGPA</dt><dd class="col-sm-7">{{ $profile->cgpa ?? '—' }}</dd>
                <dt class="col-sm-5">Academic percentage</dt><dd class="col-sm-7">{{ $profile->academic_percentage !== null ? $profile->academic_percentage . '%' : '—' }}</dd>
                <dt class="col-sm-5">Semester</dt><dd class="col-sm-7">{{ $profile->semester ?? '—' }}</dd>
                <dt class="col-sm-5">Age</dt><dd class="col-sm-7">{{ $profile->age ?? '—' }}</dd>
                <dt class="col-sm-5">Father yearly income</dt><dd class="col-sm-7">{{ $profile->father_income !== null ? 'Rs. ' . number_format($profile->father_income) : '—' }}</dd>
                <dt class="col-sm-5">Email (contact)</dt><dd class="col-sm-7">{{ $profile->user?->email }}</dd>
                <dt class="col-sm-5">Submitted for verification</dt><dd class="col-sm-7">{{ $profile->verification_submitted_at?->format('d M Y, H:i') ?? '—' }}</dd>
                <dt class="col-sm-5">Profile completeness</dt><dd class="col-sm-7">{{ $c['filled'] }}/{{ $c['total'] }} @if($c['missing'])<span class="text-muted small">(missing: {{ implode(', ', $c['missing']) }})</span>@endif</dd>
            </dl>
            <p class="small text-muted mt-3 mb-0">No student ID, phone number or verification documents are collected at registration. Scholarship documents are uploaded later with each application.</p>
        </div>

        @if($applications->isNotEmpty())
            <div class="card p-4 mb-3">
                <h6 class="mb-2">Scholarship applications</h6>
                <ul class="mb-0 small">
                    @foreach($applications as $app)<li>{{ $app->scholarship?->name }} — {{ $app->status }}</li>@endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="card p-4 mb-3">
            <h5 class="mb-3">Decision</h5>
            @if($profile->isVerificationPending())
                <form method="POST" action="{{ route($routePrefix . '.student-verifications.approve', $profile) }}" class="mb-3" onsubmit="return confirm('Approve this profile? The student will be able to browse and apply for scholarships.')">
                    @csrf
                    <button class="btn btn-success w-100"><i class="fa-solid fa-circle-check me-1"></i> Approve Profile</button>
                </form>
                <form method="POST" action="{{ route($routePrefix . '.student-verifications.reject', $profile) }}">
                    @csrf
                    <label class="form-label small" for="reason">Rejection reason (shown to the student)</label>
                    <textarea id="reason" name="reason" rows="3" class="form-control mb-2 @error('reason') is-invalid @enderror" required minlength="3" maxlength="500" placeholder="e.g. No student with this name is enrolled; CGPA does not match our records.">{{ old('reason') }}</textarea>
                    @error('reason')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                    <button class="btn btn-outline-danger w-100"><i class="fa-solid fa-circle-xmark me-1"></i> Reject Profile</button>
                </form>
            @else
                <p class="mb-1">Status: <strong>{{ $profile->verificationLabel() }}</strong>@if($profile->verified_at) on {{ $profile->verified_at->format('d M Y, H:i') }} by {{ $profile->verifiedBy?->name ?? '—' }}@endif</p>
                @if($profile->verification_rejection_reason)<p class="text-danger small mb-1">Reason: {{ $profile->verification_rejection_reason }}</p>@endif
                <p class="text-muted small mb-0">Decisions can only be made while a profile is pending. A rejected student can correct and resubmit their profile.</p>
            @endif
            @if($isCentralAdmin)
                <hr>
                <p class="small text-muted mb-1">To correct this student's university, use <a href="{{ route('admin.students.affiliation.edit', $profile) }}">Edit affiliation</a>. Changing the university resets verification to Pending for the new university.</p>
            @endif
        </div>

        <div class="card p-4">
            <h6 class="mb-2">Verification history</h6>
            @forelse($history as $event)
                <div class="small border-bottom py-2">
                    <div class="fw-semibold">{{ $actionLabels[$event->action] ?? str_replace('_', ' ', $event->action) }}</div>
                    <div class="text-muted">{{ $event->created_at ? \Carbon\Carbon::parse($event->created_at)->format('d M Y, H:i') : '' }} · {{ $event->actor?->name ?? 'System' }}</div>
                    @if(!empty($event->metadata['reason']))<div>Reason: {{ $event->metadata['reason'] }}</div>@endif
                    @if(!empty($event->metadata['note']))<div>{{ $event->metadata['note'] }}</div>@endif
                </div>
            @empty
                <p class="text-muted small mb-0">No verification events recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>

<a href="{{ route($routePrefix . '.student-verifications.index') }}" class="btn btn-outline-secondary mt-3"><i class="fa-solid fa-arrow-left me-1"></i> Back to list</a>
@endsection
