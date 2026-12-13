@extends('layouts.auth')
@section('title', 'Reset Password | Scholarship Portal')
@section('poster-image', asset('images/poster-library.jpg'))
@section('poster-badge', 'Almost there')
@section('poster-title', 'Set a strong new password.')
@section('poster-text', 'Use at least 8 characters. After resetting, sign in with your new password — all old sessions are revoked for your security.')
@section('content')
<div class="mb-4">
    <span class="badge bg-success-subtle text-success-emphasis rounded-pill px-3 py-2 mb-2"><i class="fa-solid fa-lock me-1"></i> Reset Password</span>
    <h1 class="fw-bold mb-1">Choose a new password</h1>
    <p class="text-muted mb-0">Confirm your email and pick a new password to regain access.</p>
</div>

@if (session('success'))
    <div class="alert alert-success rounded-3"><i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger rounded-3">
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3">
        <label class="form-label" for="email">Email address</label>
        <div class="position-relative">
            <i class="fa-solid fa-envelope input-icon"></i>
            <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $email) }}" placeholder="you@example.com" required autofocus autocomplete="email">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">New password</label>
        <div class="position-relative">
            <i class="fa-solid fa-lock input-icon"></i>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="New password (min. 8 characters)" required autocomplete="new-password">
            <button type="button" class="pw-toggle" data-toggle-password="password" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="mb-4">
        <label class="form-label" for="password_confirmation">Confirm new password</label>
        <div class="position-relative">
            <i class="fa-solid fa-lock input-icon"></i>
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" placeholder="Repeat your new password" required autocomplete="new-password">
        </div>
    </div>
    <button type="submit" class="btn btn-grad w-100 rounded-pill py-3"><i class="fa-solid fa-key me-1"></i> Reset Password</button>
</form>

<p class="text-center mt-4 mb-0">
    <a class="auth-link" href="{{ route('login') }}"><i class="fa-solid fa-arrow-left me-1"></i> Back to login</a> &middot;
    <a class="auth-link" href="{{ route('password.request') }}">Request a new link</a>
</p>
@endsection
