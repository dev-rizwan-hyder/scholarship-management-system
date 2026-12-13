@extends('layouts.public')
@section('title', 'University Scholarship Portal | Scholarships, Merit & Interviews')
@section('page-title', 'Scholarship Portal')
@section('content')

{{-- HERO --}}
<header class="hero">
    <img class="hero-img" src="{{ asset('images/hero-university.jpg') }}" alt="" aria-hidden="true">
    <div class="container position-relative py-5" style="z-index:1;">
        <div class="row align-items-center g-5 py-lg-4">
            <div class="col-lg-6 reveal revealed">
                <span class="hero-badge mb-3"><span class="pulse-dot"></span> Applications Open — University Scholarship Portal</span>
                <h1 class="display-5 mb-3">Your degree deserves a <span class="text-grad">Scholarship.</span></h1>
                <p class="lead mb-4" style="color:#e0e7ff;">Apply for scholarships and check your eligibility quickly and easily. Transparent merit ranking, verified documents and panel interviews — no paperwork chaos.</p>
                <div class="d-flex gap-3 mb-5" style="flex-wrap: nowrap; overflow-x: auto;">
                    <a href="#scholarships" class="btn btn-amber btn-lg rounded-pill px-4"><i class="fa-solid fa-award me-1"></i> Browse Scholarships</a>
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-glass btn-lg rounded-pill px-4"><i class="fa-solid fa-right-to-bracket me-1"></i> Login</a>
                    @else
                        @php $u = auth()->user(); @endphp
                        <a href="{{ $u->isStudent() ? route('student.dashboard') : ($u->isTeacher() ? route('teacher.dashboard') : ($u->isAdmin() ? route('admin.dashboard') : route('university_admin.dashboard'))) }}" class="btn btn-glass btn-lg rounded-pill px-4"><i class="fa-solid fa-gauge me-1"></i> Go to Dashboard</a>
                        <a href="{{ route('profile.index') }}" class="btn btn-glass btn-lg rounded-pill px-4"><i class="fa-solid fa-circle-user me-1"></i> My Profile</a>
                    @endguest
                </div>
                <div class="row g-3">
                    <div class="col-4 hero-stat"><b>{{ $scholarships->total() }}</b><span>Open scholarships</span></div>
                    <div class="col-4 hero-stat"><b>{{ $universities->count() }}</b><span>Universities</span></div>
                    <div class="col-4 hero-stat"><b>100%</b><span>Merit transparent</span></div>
                </div>
            </div>
            <div class="col-lg-6 tilt-wrap reveal revealed reveal-delay-1">
                <div class="position-relative" data-tilt="6">
                    <div class="hero-photo-card pop-1">
                        <img src="{{ asset('images/hero-university.jpg') }}" alt="University campus">
                    </div>
                    <div class="float-card position-absolute pop-3 floaty" style="left:-14px;bottom:78px;max-width:230px;">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;"><i class="fa-solid fa-circle-check"></i></span>
                            <div><div class="fw-bold small">Merit List Published</div><div class="text-muted" style="font-size:.75rem;">60% academics · 40% interview</div></div>
                        </div>
                    </div>
                    <div class="float-card position-absolute pop-2 floaty-slow" style="right:-10px;top:34px;">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-circle bg-warning-subtle text-warning d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;"><i class="fa-solid fa-trophy"></i></span>
                            <div><div class="fw-bold small">Full &amp; Partial Awards</div><div class="text-muted" style="font-size:.75rem;">Seats allocated fairly</div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

{{-- SEARCH (overlaps hero) --}}
<div class="container position-relative" style="z-index:2;">
    <div class="search-panel p-4 mt-n5 reveal" style="margin-top:-44px;">
        <form method="GET" action="{{ url('/') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="q">Search</label>
                <input id="q" type="text" name="q" class="form-control form-control-lg" placeholder="Scholarship name or code" value="{{ request('q') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-select form-select-lg">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="university_id">University</label>
                <select id="university_id" name="university_id" class="form-select form-select-lg">
                    <option value="">All universities</option>
                    @foreach($universities ?? [] as $u)
                        <option value="{{ $u->id }}" {{ (string) request('university_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="funding_type">Funding</label>
                <select id="funding_type" name="funding_type" class="form-select form-select-lg">
                    <option value="">All</option>
                    <option value="full" {{ request('funding_type') === 'full' ? 'selected' : '' }}>Full</option>
                    <option value="partial" {{ request('funding_type') === 'partial' ? 'selected' : '' }}>Partial</option>
                </select>
            </div>
            <div class="col-md-10">
                <label class="form-label" for="sort">Sort by</label>
                <select id="sort" name="sort" class="form-select form-select-lg">
                    <option value="" {{ !request('sort') ? 'selected' : '' }}>Newest first</option>
                    <option value="closing" {{ request('sort') === 'closing' ? 'selected' : '' }}>Closing soonest</option>
                    <option value="amount_desc" {{ request('sort') === 'amount_desc' ? 'selected' : '' }}>Amount (high to low)</option>
                    <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>Name</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-grad btn-lg rounded-pill"><i class="fa-solid fa-magnifying-glass me-1"></i> Search</button>
            </div>
        </form>
    </div>
</div>

{{-- LISTING --}}
<main class="container py-5" id="scholarships">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4 reveal">
        <div>
            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-3 py-2 mb-2"><i class="fa-solid fa-award me-1"></i> Open now</span>
            <h2 class="fw-bold mb-1">Featured <span style="color: #f59e0b;">Scholarships</span></h2>
            <p class="text-muted mb-0">{{ $scholarships->total() }} scholarship{{ $scholarships->total() === 1 ? '' : 's' }} currently accepting applications.</p>
        </div>
        <a href="{{ route('scholarships.index') }}" class="btn btn-outline-primary rounded-pill px-4">View all scholarships <i class="fa-solid fa-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-4">
        @include('partials.scholarship-cards', ['scholarships' => $scholarships])
    </div>
    <div class="d-flex justify-content-center mt-4">{{ $scholarships->links() }}</div>
</main>

{{-- HOW IT WORKS --}}
<section class="container pb-5">
    <div class="text-center mb-4 reveal">
        <h2 class="fw-bold">How it <span class="text-grad-dark">works</span></h2>
        <p class="text-muted">Three simple steps from signup to selection.</p>
    </div>
    <div class="row g-4">
        <div class="col-md-4 reveal">
            <div class="step-card p-4 text-center">
                <span class="step-num mb-3" style="background:linear-gradient(135deg,#6366f1,#4338ca);"><i class="fa-solid fa-user-graduate"></i></span>
                <h5 class="fw-bold">1 · Build your profile</h5>
                <p class="text-muted small mb-0">Create a student account and complete your academic profile — CGPA, semester and family income — so eligibility is checked instantly.</p>
            </div>
        </div>
        <div class="col-md-4 reveal reveal-delay-1">
            <div class="step-card p-4 text-center">
                <span class="step-num mb-3" style="background:linear-gradient(135deg,#9333ea,#7c3aed);"><i class="fa-solid fa-paper-plane"></i></span>
                <h5 class="fw-bold">2 · Apply with documents</h5>
                <p class="text-muted small mb-0">Apply in minutes and upload required documents. Track verification status for every file, right from your dashboard.</p>
            </div>
        </div>
        <div class="col-md-4 reveal reveal-delay-2">
            <div class="step-card p-4 text-center">
                <span class="step-num mb-3" style="background:linear-gradient(135deg,#f59e0b,#d97706);"><i class="fa-solid fa-trophy"></i></span>
                <h5 class="fw-bold">3 · Interview &amp; merit list</h5>
                <p class="text-muted small mb-0">Meet your interview panel, then published merit lists combine academics (60%) and interview (40%) — fully auditable.</p>
            </div>
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="container pb-5">
    <div class="cta-band reveal">
        <div class="position-relative" style="z-index:1;">
            <div class="mb-5 text-center">
                <h2 class="fw-bold mb-3" style="font-size: 2.5rem; line-height: 1.2;">Ready to unlock your scholarship?</h2>
                <p class="mb-0" style="color:#e0e7ff; font-size: 1.1rem;">Join thousands of students getting merit-based awards. Merit lists are transparent, documents verified, and interviews fair.</p>
            </div>
            <div class="d-flex gap-3 justify-content-center flex-wrap">
                @guest
                    <a href="{{ route('signup') }}" class="btn btn-amber btn-lg rounded-pill px-6" style="background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #231a02;"><i class="fa-solid fa-user-plus me-2"></i> Create Free Account</a>
                    <a href="{{ route('login') }}" class="btn btn-lg rounded-pill px-6" style="background: rgba(255,255,255,.18); border: 2px solid rgba(255,255,255,.4); color: #fff;"><i class="fa-solid fa-right-to-bracket me-2"></i> Login</a>
                @else
                    <a href="{{ route('scholarships.index') }}" class="btn btn-amber btn-lg rounded-pill px-6" style="background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #231a02;"><i class="fa-solid fa-award me-2"></i> Browse Scholarships</a>
                    <a href="{{ route('student.apply.create') }}" class="btn btn-lg rounded-pill px-6" style="background: rgba(255,255,255,.18); border: 2px solid rgba(255,255,255,.4); color: #fff;"><i class="fa-solid fa-file-lines me-2"></i> Start Application</a>
                @endguest
            </div>
        </div>
    </div>
</section>
@endsection
