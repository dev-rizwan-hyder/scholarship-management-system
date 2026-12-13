@extends('layouts.app')
@section('title', 'My Profile | Scholarship System')
@section('page-title', 'My Profile')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card p-4 mb-4">
            <div class="d-flex align-items-center gap-3">
                <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width:56px;height:56px;font-size:1.4rem;font-weight:700;">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                <div>
                    <h4 class="mb-0">{{ $user->name }}</h4>
                    <div class="text-muted small">{{ $user->email }} &middot; {{ $user->isUniversityAdmin() ? 'University Administrator' : ucfirst(str_replace('_', ' ', $user->role)) }} account</div>
                </div>
                <span class="badge {{ $user->isActive() ? 'bg-success' : 'bg-danger' }} ms-auto">{{ $user->isActive() ? 'Active' : 'Inactive' }}</span>
            </div>
            <p class="text-muted small mt-3 mb-0">Update your display name, email address, or password. Leave the password fields blank to keep your current password.</p>
        </div>

        @include('profile._account-card')
    </div>
</div>
@endsection
