@extends('layouts.auth')
@section('title', 'Login | Scholarship Portal')
@section('poster-image', asset('images/poster-login.jpg'))
@section('poster-badge', 'Welcome back, scholar')
@section('poster-title', 'Pick up right where you left off.')
@section('poster-text', 'Track applications, documents, interview marks and merit results from your personal dashboard.')
@section('content')
<div class="mb-4">
    <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2 mb-2"><i class="fa-solid fa-right-to-bracket me-1"></i> Scholarship Portal Login</span>
    <h1 class="fw-bold mb-1">Login to your account</h1>
    <p class="text-muted mb-0">Students, panelists and administrators — sign in to continue.</p>
</div>

@if (session('success'))
    <div class="alert alert-success rounded-3"><i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger rounded-3">
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ route('login.store') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label" for="email">Email address</label>
        <div class="position-relative">
            <i class="fa-solid fa-envelope input-icon"></i>
            <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com" required autofocus value="{{ old('email') }}" autocomplete="email">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="mb-2">
        <label class="form-label" for="password">Password</label>
        <div class="position-relative">
            <i class="fa-solid fa-lock input-icon"></i>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Your password" required autocomplete="current-password">
            <button type="button" class="pw-toggle" data-toggle-password="password" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="text-end mb-4">
        <a href="{{ route('password.request') }}" class="auth-link small">Forgot your password?</a>
    </div>
    <button type="submit" class="btn btn-grad w-100 rounded-pill py-3"><i class="fa-solid fa-right-to-bracket me-1"></i> Login</button>
</form>

<p class="text-center text-muted mt-4 mb-0">Don't have an account? <a class="auth-link" href="{{ route('signup') }}">Sign Up</a></p>
@endsection
