@extends('layouts.admin')
@section('title', 'Reset Password | Scholarship System')
@section('page-title', 'Reset Administrator Password')
@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Reset Password</h4>
    <a href="{{ route('admin.university-admins.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to University Admins</a>
</div>

<div class="card p-4 mb-4" style="max-width:640px;">
    <p class="text-muted">
        Set a new password for <strong>{{ $universityAdmin->name }}</strong>
        ({{ $universityAdmin->email }}) assigned to
        <strong>{{ $universityAdmin->university?->name ?? 'no university' }}</strong>.
        Share the new password with the administrator through a secure channel; existing API tokens are not affected.
    </p>
    <form method="POST" action="{{ route('admin.university-admins.reset-password', $universityAdmin->id) }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">New Password <span class="text-danger">*</span></label>
            <input type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password">
            <div class="form-text">Minimum 8 characters.</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
            <input type="password" name="password_confirmation" class="form-control" minlength="8" required autocomplete="new-password">
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-key me-1"></i> Reset Password</button>
            <a href="{{ route('admin.university-admins.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
        </div>
    </form>
</div>
@endsection
