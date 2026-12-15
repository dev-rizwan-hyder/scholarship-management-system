<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Scholarship Portal | University Scholarship Portal')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/public.css') }}?v={{ filemtime(public_path('css/public.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<nav class="navbar navbar-expand-lg public-nav">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 text-white fw-bold" href="{{ url('/') }}">
            <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span>
            <span>Scholarship<span class="text-grad">Portal</span></span>
        </a>
        <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="fa-solid fa-bars-staggered"></i>
        </button>
        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link {{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}"><i class="fa-solid fa-house me-1"></i>Home</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('scholarships.*') ? 'active' : '' }}" href="{{ route('scholarships.index') }}"><i class="fa-solid fa-award me-1"></i>Scholarships</a></li>
                @auth
                    @php $user = auth()->user(); @endphp
                    @if($user->isAdmin())
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-gauge me-1"></i>Dashboard</a></li>
                    @elseif($user->isUniversityAdmin())
                        <li class="nav-item"><a class="nav-link" href="{{ route('university_admin.dashboard') }}"><i class="fa-solid fa-gauge me-1"></i>Dashboard</a></li>
                    @elseif($user->isTeacher())
                        <li class="nav-item"><a class="nav-link" href="{{ route('teacher.dashboard') }}"><i class="fa-solid fa-gauge me-1"></i>Dashboard</a></li>
                    @elseif($user->isStudent())
                        <li class="nav-item"><a class="nav-link" href="{{ route('student.dashboard') }}"><i class="fa-solid fa-gauge me-1"></i>Dashboard</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link" href="{{ route('profile.index') }}"><i class="fa-solid fa-circle-user me-1"></i>My Profile</a></li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <form method="POST" action="{{ route('logout') }}" class="d-inline">@csrf
                            <button class="btn btn-amber rounded-pill px-4"><i class="fa-solid fa-right-from-bracket me-1"></i>Logout</button>
                        </form>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}"><i class="fa-solid fa-right-to-bracket me-1"></i>Login</a></li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0"><a class="btn btn-amber rounded-pill px-4" href="{{ route('signup') }}"><i class="fa-solid fa-user-plus me-1"></i>Sign Up Free</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

@yield('content')

<footer class="public-footer mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="d-flex align-items-center gap-2 text-white fw-bold mb-2">
                    <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span> Scholarship Portal
                </div>
                <p class="small mb-0">Merit-based scholarships across universities — transparent eligibility, verified documents, panel interviews and published merit lists.</p>
            </div>
            <div class="col-6 col-md-3">
                <h6 class="text-white fw-semibold">Explore</h6>
                <ul class="list-unstyled small d-grid gap-1">
                    <li><a href="{{ url('/') }}">Home</a></li>
                    <li><a href="{{ route('scholarships.index') }}">All Scholarships</a></li>
                    <li><a href="{{ route('signup') }}">Student Sign Up</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <h6 class="text-white fw-semibold">Account</h6>
                <ul class="list-unstyled small d-grid gap-1">
                    <li><a href="{{ route('login') }}">Login</a></li>
                    <li><a href="{{ route('password.request') }}">Forgot Password</a></li>
                    <li><a href="{{ route('profile.index') }}">My Profile</a></li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary opacity-25">
        <p class="text-center small mb-0">&copy; {{ date('Y') }} Scholarship Portal. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/public.js') }}?v={{ filemtime(public_path('js/public.js')) }}"></script>
@stack('scripts')
@yield('scripts')
</body>
</html>
