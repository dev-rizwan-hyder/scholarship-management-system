@extends('layouts.app')
@section('title', 'My Profile | Scholarship System')
@section('page-title', 'My Profile')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card p-4 mb-4">
            <div class="d-flex align-items-center gap-3 mb-1">
                <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width:56px;height:56px;font-size:1.4rem;font-weight:700;">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                <div>
                    <h4 class="mb-0">{{ $user->name }}</h4>
                    <div class="text-muted small">{{ $user->email }} &middot; Student account</div>
                </div>
                @if(!$profile)
                    <span class="badge bg-warning text-dark ms-auto">Profile incomplete</span>
                @else
                    <span class="badge bg-{{ $profile->verificationBadge() }} ms-auto">University verification: {{ $profile->verificationLabel() }}</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Keep your academic profile up to date — scholarships use these details to check your eligibility. All fields marked optional can be left unchanged.</p>
        </div>

        @if($profile && $profile->isVerificationRejected())
            <div class="alert alert-danger">
                <strong><i class="fa-solid fa-circle-xmark me-1"></i> Your university could not verify your profile.</strong>
                @if($profile->verification_rejection_reason)<div class="mt-1">Reason: {{ $profile->verification_rejection_reason }}</div>@endif
                <div class="mt-2 small">Correct your details below and save, then resubmit. If your university itself is wrong, send a <a href="{{ route('student.queries.create') }}">Student Query</a> to the scholarship office.</div>
                <form method="POST" action="{{ route('student.profile.resubmit') }}" class="mt-2">@csrf<button class="btn btn-sm btn-danger"><i class="fa-solid fa-paper-plane me-1"></i> Resubmit for Verification</button></form>
            </div>
        @elseif($profile && $profile->isVerificationPending())
            <div class="alert alert-warning small mb-4"><i class="fa-solid fa-hourglass-half me-1"></i> Your profile is awaiting verification by {{ $profile->university?->name ?? 'your university' }}. You can still correct your details; your university sees the latest version.</div>
        @elseif($profile && $profile->isVerificationApproved())
            <div class="alert alert-success small mb-4"><i class="fa-solid fa-circle-check me-1"></i> Verified by {{ $profile->university?->name }}. Changing your academic details will send your profile back to your university for re-verification.</div>
        @endif

        <div class="card p-4">
            <h5 class="mb-3"><i class="fa-solid fa-user-graduate me-2 text-primary"></i>Academic Profile</h5>
            <form method="POST" action="{{ route('student.profile.upsert') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">CGPA <span class="text-muted fw-normal">(out of 4.00)</span></label>
                        <input type="number" step="0.01" min="0" max="4" name="cgpa" class="form-control" placeholder="e.g. 3.25" value="{{ old('cgpa', $profile->cgpa ?? '') }}">
                        @error('cgpa')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Academic Percentage <span class="text-muted fw-normal">(optional, %)</span></label>
                        <input type="number" step="0.01" min="0" max="100" name="academic_percentage" class="form-control" placeholder="e.g. 82.5" value="{{ old('academic_percentage', $profile->academic_percentage ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Semester</label>
                        <input type="number" min="1" max="20" name="semester" class="form-control" placeholder="Current semester" value="{{ old('semester', $profile->semester ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Age</label>
                        <input type="number" min="1" max="120" name="age" class="form-control" placeholder="Your age" value="{{ old('age', $profile->age ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Father Yearly Income (Rs.)</label>
                        <input type="number" min="0" name="father_income" class="form-control" placeholder="Annual family income" value="{{ old('father_income', $profile->father_income ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Academic Year</label>
                        <input type="text" name="academic_year" maxlength="50" class="form-control" placeholder="e.g. 2026-27" value="{{ old('academic_year', $profile->academic_year ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">University</label>
                        @php $universityLocked = $profile && $profile->verificationSubmitted(); @endphp
                        @if($universityLocked)<input type="hidden" name="university_id" value="{{ $profile->university_id }}">@endif
                        <select name="university_id" class="form-select" @disabled($universityLocked)>
                            <option value="">Select university…</option>
                            @foreach($universities as $u)<option value="{{ $u->id }}" @selected((string) old('university_id', $profile->university_id ?? '') === (string) $u->id)>{{ $u->name }}</option>@endforeach
                        </select>
                        @error('university_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        @if($universityLocked ?? false)<div class="form-text">Locked after submission for verification. To change it, send a Student Query to the scholarship office.</div>@else<div class="form-text">Saving with a university sends your profile to that university for verification.</div>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Academic Session</label>
                        <select name="academic_session_id" class="form-select">
                            <option value="">Select academic session…</option>
                            @foreach($academicSessions as $s)<option value="{{ $s->id }}" @selected((string) old('academic_session_id', $profile->academic_session_id ?? '') === (string) $s->id)>{{ $s->name }} ({{ $s->academic_year }})</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Save Profile</button>
                    <a href="{{ route('student.dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4">Back to Dashboard</a>
                </div>
            </form>
        </div>

        @include('profile._account-card')
    </div>
</div>
@endsection
