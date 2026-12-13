@extends('layouts.auth')
@section('title', 'Student Signup | Scholarship Portal')
@section('poster-image', asset('images/poster-signup.jpg'))
@section('poster-badge', 'Join thousands of scholars')
@section('poster-title', 'Your scholarship journey starts here.')
@section('poster-text', 'Create a free student account, complete your profile once, then apply to every scholarship you qualify for.')
@section('content')
<div class="mb-4">
    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-2 mb-2"><i class="fa-solid fa-user-plus me-1"></i> Student Signup</span>
    <h1 class="fw-bold mb-1">Create your account</h1>
    <p class="text-muted mb-0">Free forever. Takes less than a minute — then complete your profile to check eligibility.</p>
</div>

@if ($errors->any())
    <div class="alert alert-danger rounded-3">
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ route('signup.store') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label" for="name">Full name</label>
        <div class="position-relative">
            <i class="fa-solid fa-user input-icon"></i>
            <input id="name" class="form-control @error('name') is-invalid @enderror" name="name" placeholder="e.g. Ayesha Khan" required value="{{ old('name') }}" autocomplete="name">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="email">Email address</label>
        <div class="position-relative">
            <i class="fa-solid fa-envelope input-icon"></i>
            <input id="email" class="form-control @error('email') is-invalid @enderror" name="email" type="email" placeholder="you@example.com" required value="{{ old('email') }}" autocomplete="email">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <div class="position-relative">
            <i class="fa-solid fa-lock input-icon"></i>
            <input id="password" class="form-control @error('password') is-invalid @enderror" name="password" type="password" placeholder="Minimum 8 characters" required autocomplete="new-password">
            <button type="button" class="pw-toggle" data-toggle-password="password" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="mb-4">
        <label class="form-label" for="password_confirmation">Confirm password</label>
        <div class="position-relative">
            <i class="fa-solid fa-lock input-icon"></i>
            <input id="password_confirmation" class="form-control" name="password_confirmation" type="password" placeholder="Repeat your password" required autocomplete="new-password">
        </div>
    </div>
    <hr class="my-4">
    <h6 class="fw-bold mb-1">University &amp; academic profile</h6>
    <p class="text-muted small mb-3">Your university verifies these details before you can browse and apply for scholarships.</p>
    <div class="mb-3">
        <label class="form-label" for="university_id">University</label>
        <select id="university_id" name="university_id" class="form-select @error('university_id') is-invalid @enderror" required>
            <option value="">Select your university…</option>
            @foreach(($universities ?? []) as $u)
                <option value="{{ $u->id }}" @selected((string) old('university_id') === (string) $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
        @error('university_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="row g-3 mb-3">
        <div class="col-6">
            <label class="form-label" for="cgpa">CGPA <span class="text-muted small">(out of 4.00)</span></label>
            <input id="cgpa" type="number" step="0.01" min="0" max="4" name="cgpa" class="form-control @error('cgpa') is-invalid @enderror" required value="{{ old('cgpa') }}" placeholder="e.g. 3.25">
            @error('cgpa')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-6">
            <label class="form-label" for="semester">Current semester</label>
            <input id="semester" type="number" min="1" max="20" name="semester" class="form-control @error('semester') is-invalid @enderror" required value="{{ old('semester') }}" placeholder="e.g. 3">
            @error('semester')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-4">
            <label class="form-label" for="age">Age <span class="text-muted small">(optional)</span></label>
            <input id="age" type="number" min="1" max="120" name="age" class="form-control @error('age') is-invalid @enderror" value="{{ old('age') }}">
        </div>
        <div class="col-8">
            <label class="form-label" for="father_income">Father yearly income (Rs.) <span class="text-muted small">(optional)</span></label>
            <input id="father_income" type="number" min="0" name="father_income" class="form-control @error('father_income') is-invalid @enderror" value="{{ old('father_income') }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="academic_year">Academic year <span class="text-muted small">(optional)</span></label>
            <input id="academic_year" name="academic_year" maxlength="50" class="form-control" value="{{ old('academic_year') }}" placeholder="e.g. 2026-27">
        </div>
    </div>
    <button type="submit" class="btn btn-grad w-100 rounded-pill py-3"><i class="fa-solid fa-user-plus me-1"></i> Create Account</button>
</form>

<div class="d-flex justify-content-center gap-4 small text-muted mt-4">
    <span><i class="fa-solid fa-circle-check text-success me-1"></i>No fees</span>
    <span><i class="fa-solid fa-circle-check text-success me-1"></i>University-verified profile</span>
    <span><i class="fa-solid fa-circle-check text-success me-1"></i>Secure login</span>
</div>
<p class="text-center text-muted mt-3 mb-0">Already have an account? <a class="auth-link" href="{{ route('login') }}">Login</a></p>
@endsection
