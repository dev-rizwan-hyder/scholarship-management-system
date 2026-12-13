@extends('layouts.auth')
@section('title', 'Forgot Password | Scholarship Portal')
@section('poster-image', asset('images/poster-library.jpg'))
@section('poster-badge', 'Account recovery')
@section('poster-title', 'Locked out? We\'ll get you back in.')
@section('poster-text', 'Enter your registered email and we will send you a secure password reset link. For your safety, the link expires and can be used once.')
@section('content')
<div class="mb-4">
    <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2 mb-2"><i class="fa-solid fa-key me-1"></i> Forgot Password</span>
    <h1 class="fw-bold mb-1">Reset your password</h1>
    <p class="text-muted mb-0">Enter your registered email address and we will send you a password reset link.</p>
</div>

@if (session('success'))
    <div class="alert alert-success rounded-3"><i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger rounded-3">
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-4">
        <label class="form-label" for="email">Email address</label>
        <div class="position-relative">
            <i class="fa-solid fa-envelope input-icon"></i>
            <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="you@example.com" required autofocus autocomplete="email">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <button type="submit" class="btn btn-grad w-100 rounded-pill py-3"><i class="fa-solid fa-paper-plane me-1"></i> Send Reset Link</button>
</form>

<div class="d-flex align-items-start gap-2 bg-light border rounded-3 p-3 mt-4 small text-muted">
    <i class="fa-solid fa-shield-halved text-primary mt-1"></i>
    <span>Check your inbox (and spam folder) for the reset email. The link is single-use. If you don't have an account yet, <a class="auth-link" href="{{ route('signup') }}">sign up here</a>.</span>
</div>

<p class="text-center mt-4 mb-0"><a class="auth-link" href="{{ route('login') }}"><i class="fa-solid fa-arrow-left me-1"></i> Back to login</a></p>
@endsection
