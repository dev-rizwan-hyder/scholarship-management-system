<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Scholarship Portal')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/public.css') }}?v={{ filemtime(public_path('css/public.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<div class="auth-shell">
    {{-- LEFT 50%: poster panel --}}
    <section class="auth-poster">
        <img class="poster-bg" src="@yield('poster-image', asset('images/poster-login.jpg'))" alt="" aria-hidden="true">
        <div class="poster-shade"></div>
        <div class="orb" style="width:340px;height:340px;right:-110px;top:-120px;background:radial-gradient(circle,rgba(245,158,11,.5),transparent 65%);"></div>
        <div class="orb" style="width:280px;height:280px;left:-100px;bottom:18%;background:radial-gradient(circle,rgba(45,212,191,.4),transparent 65%);"></div>

        <div class="content-z p-4 p-lg-5 pb-3 d-flex justify-content-between align-items-start">
            <a href="{{ url('/') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold fs-5">
                <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span> Scholarship Portal
            </a>
            <a href="{{ url('/') }}" class="btn btn-glass rounded-pill px-3 btn-sm d-none d-sm-inline-flex align-items-center gap-1"><i class="fa-solid fa-house"></i> Home</a>
        </div>

        <div class="content-z px-4 px-lg-5 tilt-wrap d-none d-lg-block" style="perspective:1200px;">
            <div data-tilt="7" class="glass-card p-4 col-xl-9">
                <span class="hero-badge mb-3 pop-1"><span class="pulse-dot"></span> @yield('poster-badge', 'Applications now open')</span>
                <h2 class="fw-bold mb-2 pop-2">@yield('poster-title', 'Your degree deserves a scholarship.')</h2>
                <p class="mb-0 pop-3" style="color:#e0e7ff;">@yield('poster-text', 'Merit-based awards, verified documents and published merit lists — all in one secure portal.')</p>
            </div>
            <div class="d-flex gap-3 mt-4">
                <div class="glass-card px-4 py-3 floaty">
                    <div class="fw-bold fs-5"><i class="fa-solid fa-trophy text-warning me-1"></i><span data-count="120">0</span>+</div>
                    <div class="small" style="color:#c7d2fe;">Scholarships listed</div>
                </div>
                <div class="glass-card px-4 py-3 floaty-slow">
                    <div class="fw-bold fs-5"><i class="fa-solid fa-building-columns text-warning me-1"></i><span data-count="25">0</span>+</div>
                    <div class="small" style="color:#c7d2fe;">Partner universities</div>
                </div>
            </div>
        </div>

        <div class="content-z p-4 p-lg-5 pt-3">
            <div class="d-none d-lg-flex gap-4 small" style="color:#c7d2fe;">
                <span><i class="fa-solid fa-shield-halved me-1"></i> Secure accounts</span>
                <span><i class="fa-solid fa-file-circle-check me-1"></i> Verified documents</span>
                <span><i class="fa-regular fa-calendar-check me-1"></i> Panel interviews</span>
            </div>
            <p class="small mb-0 mt-2" style="color:#a5b4fc;">&copy; {{ date('Y') }} Scholarship Portal</p>
        </div>
    </section>

    {{-- RIGHT 50%: form panel --}}
    <section class="auth-form-pane">
        <div class="d-flex justify-content-end p-3">
            <a href="{{ url('/') }}" class="btn btn-outline-secondary rounded-pill btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Back to Home</a>
        </div>
        <div class="auth-form-inner">
            <div class="auth-form-box">
                @yield('content')
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/public.js') }}?v={{ filemtime(public_path('js/public.js')) }}"></script>
@stack('scripts')
@yield('scripts')
</body>
</html>
