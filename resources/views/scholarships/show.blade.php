@extends('layouts.public')
@section('title', $scholarship->name . ' | Scholarship System')
@section('page-title', 'Scholarship Details')
@section('content')

<header class="detail-hero">
    <img class="bg" src="{{ asset('images/hero-university.jpg') }}" alt="" aria-hidden="true">
    <div class="container position-relative py-5" style="z-index:1;">
        <a href="{{ route('scholarships.index') }}" class="btn btn-glass btn-sm rounded-pill mb-3"><i class="fa-solid fa-arrow-left me-1"></i> All Scholarships</a>
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div class="tilt-wrap">
                <div data-tilt="4">
                    <h1 class="fw-bold mb-2 pop-1">{{ $scholarship->name }}</h1>
                    <div class="pop-2" style="color:#c7d2fe;">
                        @if($scholarship->scholarship_code)<span class="fw-semibold text-white">{{ $scholarship->scholarship_code }}</span> &middot; @endif
                        {{ $scholarship->category?->name ?? 'General' }}
                        @if($scholarship->funding_type) &middot; {{ ucfirst($scholarship->funding_type) }} funding @endif
                        @php
                            $viewerUniversityId = auth()->user()?->isStudent() ? (int) auth()->user()->studentProfile?->university_id : null;
                            $shownUniversities = $viewerUniversityId ? $scholarship->universities->where('id', $viewerUniversityId) : $scholarship->universities;
                            $shownSeats = $viewerUniversityId ? $scholarship->universities->firstWhere('id', $viewerUniversityId)?->pivot?->available_seats : $scholarship->available_seats;
                        @endphp
                        @if($shownUniversities->isNotEmpty()) &middot; <i class="fa-solid fa-building-columns me-1"></i>{{ $shownUniversities->pluck('name')->implode(', ') }} @endif
                    </div>
                </div>
            </div>
            @if($availability['open'])
                <span class="badge bg-success rounded-pill px-3 py-2 fs-6"><i class="fa-solid fa-circle-check me-1"></i> Applications Open</span>
            @else
                <span class="badge bg-secondary rounded-pill px-3 py-2 fs-6"><i class="fa-solid fa-lock me-1"></i> Applications Closed</span>
            @endif
        </div>
        @if($scholarship->scholarship_amount)
            <div class="mt-3"><span class="amount-chip badge bg-warning text-dark rounded-pill px-3 py-2 fs-6"><i class="fa-solid fa-money-bill-wave me-1"></i>Rs. {{ number_format((float) $scholarship->scholarship_amount) }} award</span></div>
        @endif
    </div>
</header>

<main class="container py-5">
    <div class="row g-4">
        <div class="col-lg-8">
            @if($scholarship->description)
                <section class="card border-0 shadow-sm rounded-4 p-4 mb-4 reveal">
                    <h5 class="fw-bold mb-2"><i class="fa-solid fa-circle-info text-primary me-1"></i> About this Scholarship</h5>
                    <p class="mb-0 text-muted">{{ $scholarship->description }}</p>
                </section>
            @endif

            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4 reveal">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-gift text-warning me-1"></i> Benefits</h5>
                <div class="row g-3">
                    <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">Amount</div><div class="val">{{ $scholarship->scholarship_amount ? 'Rs. ' . number_format((float) $scholarship->scholarship_amount) : '&mdash;' }}</div></div></div>
                    <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">Tuition Coverage</div><div class="val">{{ $scholarship->tuition_coverage !== null ? $scholarship->tuition_coverage . '%' : '&mdash;' }}</div></div></div>
                    <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">Monthly Stipend</div><div class="val">{{ $scholarship->monthly_stipend ? 'Rs. ' . number_format((float) $scholarship->monthly_stipend) : '&mdash;' }}</div></div></div>
                    <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">Duration</div><div class="val">{{ $scholarship->duration ? $scholarship->duration . ' months' : '&mdash;' }}</div></div></div>
                </div>
            </section>

            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4 reveal">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-list-check text-primary me-1"></i> Eligibility Requirements</h5>
                <div class="row g-3">
                    <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">Minimum CGPA</div><div class="val">{{ $scholarship->min_cgpa ?? 'No requirement' }}</div></div></div>
                    <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">Maximum Family Income</div><div class="val">{{ $scholarship->max_income ? 'Rs. ' . number_format($scholarship->max_income) . '/year' : 'No requirement' }}</div></div></div>
                    <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">Minimum Semester</div><div class="val">{{ $scholarship->min_semester ?? 'No requirement' }}</div></div></div>
                    <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">Maximum Age</div><div class="val">{{ $scholarship->max_age ? $scholarship->max_age . ' years' : 'No requirement' }}</div></div></div>
                    @if($shownUniversities->isNotEmpty())
                        <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">{{ $shownUniversities->count() > 1 ? 'Universities' : 'University' }}</div><div class="val">{{ $shownUniversities->pluck('name')->implode(', ') }}</div></div></div>
                    @endif
                    @if($scholarship->academicSession)
                        <div class="col-md-3 col-6"><div class="info-tile"><div class="lbl">Academic Session</div><div class="val">{{ $scholarship->academicSession->name }}</div></div></div>
                    @endif
                </div>
                @if(!empty($scholarship->required_documents))
                    <hr>
                    <div class="text-muted small mb-2"><i class="fa-solid fa-folder-open me-1"></i> Document types required with your application</div>
                    @foreach($scholarship->required_documents as $doc)
                        <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill me-1 mb-1 px-3 py-2">{{ ucfirst($doc) }}</span>
                    @endforeach
                @endif
            </section>

            @if($evaluation)
                <section class="card border-0 shadow-sm rounded-4 p-4 mb-4 reveal">
                    <h5 class="fw-bold mb-3">Your Eligibility
                        @if($evaluation['eligible'])
                            <span class="badge bg-success rounded-pill ms-1">Eligible</span>
                        @elseif($evaluation['missing_profile'])
                            <span class="badge bg-warning rounded-pill ms-1">Profile Incomplete</span>
                        @else
                            <span class="badge bg-danger rounded-pill ms-1">Not Eligible</span>
                        @endif
                    </h5>
                    @if($evaluation['checks'])
                        <ul class="list-group list-group-flush">
                            @foreach($evaluation['checks'] as $check)
                                <li class="list-group-item d-flex justify-content-between gap-3 px-0">
                                    <span>{{ $check['label'] }}<span class="d-block small text-muted">{{ $check['message'] }}</span></span>
                                    @if($check['passed'] === true)<i class="fa-solid fa-circle-check text-success mt-1"></i>
                                    @elseif($check['passed'] === false)<i class="fa-solid fa-circle-xmark text-danger mt-1"></i>
                                    @else<i class="fa-solid fa-minus text-muted mt-1"></i>@endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-muted mb-0">{{ $evaluation['reasons'][0] ?? '' }}</p>
                    @endif
                </section>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="position-sticky" style="top:96px;">
                <section class="card border-0 shadow-sm rounded-4 p-4 mb-4 reveal">
                    <h5 class="fw-bold mb-3"><i class="fa-regular fa-calendar-days text-primary me-1"></i> Application Dates</h5>
                    <div class="info-tile mb-3"><div class="lbl">Opening Date</div><div class="val">{{ $scholarship->application_opening_date ? $scholarship->application_opening_date->format('d M Y') : 'Already open' }}</div></div>
                    <div class="info-tile mb-3"><div class="lbl">Closing Date</div><div class="val {{ $scholarship->application_closing_date && $scholarship->application_closing_date->diffInDays(now()) <= 7 ? 'text-danger' : '' }}">{{ $scholarship->application_closing_date ? $scholarship->application_closing_date->format('d M Y') : 'No deadline set' }}</div></div>
                    <div class="info-tile"><div class="lbl">Available Seats</div><div class="val"><i class="fa-solid fa-users text-secondary me-1"></i>{{ $shownSeats ?? 'Unlimited' }}</div></div>
                </section>

                <section class="card border-0 shadow rounded-4 p-4 reveal reveal-delay-1">
                    @auth
                        @if(auth()->user()->isStudent())
                            @if(!empty($restriction) && ($restriction['state'] ?? '') === 'selected')
                                <div class="alert alert-success mb-0 text-center"><i class="fa-solid fa-circle-check me-1"></i> You have already been selected for the <strong>{{ $restriction['selectedApplication']?->scholarship?->name ?? 'another' }} scholarship</strong>. <a href="{{ route('student.applications.show', $restriction['selectedApplication']) }}">View your selected application</a></div>
                            @elseif(!empty($restriction) && ($restriction['state'] ?? '') === 'rejected')
                                <div class="alert alert-danger mb-0 text-center"><i class="fa-solid fa-circle-xmark me-1"></i> You were previously rejected for this scholarship and cannot apply for it again.</div>
                            @elseif($alreadyApplied ?? false)
                                <div class="alert alert-info mb-0 text-center"><i class="fa-solid fa-circle-check me-1"></i> You have already applied for this scholarship.</div>
                            @elseif(!empty($restriction) && ($restriction['state'] ?? '') === 'in_progress')
                                <div class="alert alert-warning mb-2 text-center"><i class="fa-solid fa-hourglass-half me-1"></i> You already have an application in progress for <strong>{{ $restriction['activeApplication']?->scholarship?->name ?? 'another scholarship' }}</strong>. Please wait for its decision. <a href="{{ route('student.applications.show', $restriction['activeApplication']) }}">View your application</a></div>
                                <button class="btn btn-secondary w-100 rounded-pill" disabled>Application in Progress</button>
                            @elseif(!$availability['open'])
                                <div class="alert alert-warning mb-2">
                                    @foreach($availability['reasons'] as $reason)<div>{{ $reason }}</div>@endforeach
                                </div>
                                <button class="btn btn-secondary w-100 rounded-pill" disabled>Applications Closed</button>
                            @else
                                <a href="{{ route('student.apply.create') }}" class="btn btn-grad w-100 rounded-pill py-3 fs-6"><i class="fa-solid fa-paper-plane me-1"></i> Apply Now</a>
                                @if($evaluation && !$evaluation['eligible'] && $scholarship->eligibility_strict)
                                    <div class="form-text mt-2">Your profile does not currently meet this scholarship's strict eligibility criteria. You can update your details on the application form; eligibility is re-checked on submission.</div>
                                @endif
                            @endif
                        @elseif(auth()->user()->isAdmin())
                            <a href="{{ route('admin.scholarships.show', $scholarship->id) }}" class="btn btn-outline-primary w-100 rounded-pill py-2">Manage in Admin Panel</a>
                        @elseif(auth()->user()->isUniversityAdmin() && $scholarship->isAssignedTo((int) auth()->user()->university_id))
                            <a href="{{ route('university_admin.scholarships.show', $scholarship->id) }}" class="btn btn-outline-primary w-100 rounded-pill py-2">Manage in University Panel</a>
                        @else
                            <button class="btn btn-secondary w-100 rounded-pill" disabled>Only Students Can Apply</button>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-grad w-100 rounded-pill py-3 fs-6"><i class="fa-solid fa-right-to-bracket me-1"></i> Login to Apply</a>
                        <div class="form-text text-center mt-2">New student? <a href="{{ route('signup') }}">Create an account</a></div>
                    @endauth
                </section>
            </div>
        </div>
    </div>
</main>
@endsection
