<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Scholarship Management System')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; color: #1e293b; line-height: 1.6; }
        
        /* Sidebar Styling */
        .sidebar { height: 100dvh; width: 260px; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #e2e8f0; position: fixed; top: 0; left: 0; bottom: 0; z-index: 1030; transition: margin-left .3s cubic-bezier(0.4, 0, 0.2, 1); display: flex; flex-direction: column; overflow: hidden; box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1); }
        .sidebar .brand { padding: 24px 20px; font-weight: 700; font-size: 1.1rem; color: #fff; border-bottom: 1px solid rgba(255,255,255,.08); flex-shrink: 0; display: flex; align-items: center; gap: 12px; }
        .sidebar .brand i { font-size: 1.4rem; color: #60a5fa; }
        .sidebar .brand small { display: block; font-weight: 400; font-size: .75rem; opacity: .7; margin-top: 6px; letter-spacing: 0.5px; }
        .sidebar nav { flex: 1; overflow-y: auto !important; overflow-x: hidden; -webkit-overflow-scrolling: touch; padding: 12px 0 16px; scrollbar-width: thin; scrollbar-color: rgba(100, 165, 250, 0.4) transparent; }
        .sidebar nav::-webkit-scrollbar { width: 6px; }
        .sidebar nav::-webkit-scrollbar-thumb { background: rgba(100, 165, 250, 0.4); border-radius: 3px; }
        .sidebar nav::-webkit-scrollbar-thumb:hover { background: rgba(100, 165, 250, 0.6); }
        .sidebar nav::-webkit-scrollbar-track { background: transparent; }
        .sidebar.has-more-below nav { box-shadow: inset 0 -20px 15px -15px rgba(0, 0, 0, 0.3); }
        .sidebar.has-more-above nav { box-shadow: inset 0 20px 15px -15px rgba(0, 0, 0, 0.3); }
        .sidebar.has-more-above.has-more-below nav { box-shadow: inset 0 20px 15px -15px rgba(0, 0, 0, 0.3), inset 0 -20px 15px -15px rgba(0, 0, 0, 0.3); }
        .sidebar .nav-link { color: #cbd5e1; border-radius: 8px; margin: 2px 12px; padding: 10px 14px; font-weight: 500; font-size: .9rem; display: block; width: calc(100% - 24px); transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); border-left: 3px solid transparent; }
        .sidebar .nav-link:hover { background: rgba(96, 165, 250, 0.15); color: #60a5fa; border-left-color: #60a5fa; }
        .sidebar .nav-link.active { background: rgba(96, 165, 250, 0.2); color: #60a5fa; border-left-color: #60a5fa; font-weight: 600; }
        .sidebar .nav-link i { width: 18px; text-align: center; margin-right: 10px; opacity: 0.8; }
        .sidebar .nav-link:hover i { opacity: 1; }
        .sidebar .logout-btn { margin: 8px 12px 0; padding: 12px; border-top: 1px solid rgba(255,255,255,.08); flex-shrink: 0; background: rgba(15,23,42,.4); }
        .sidebar .logout-btn button { background: rgba(96, 165, 250, 0.1) !important; color: #60a5fa !important; border-color: #60a5fa !important; transition: all 0.2s; }
        .sidebar .logout-btn button:hover { background: #60a5fa !important; color: #fff !important; }
        
        /* Main Wrapper */
        .main-wrap { margin-left: 260px; transition: margin-left .3s cubic-bezier(0.4, 0, 0.2, 1); display: flex; flex-direction: column; min-height: 100vh; }
        
        /* Top Bar */
        .topbar { background: #fff; border-bottom: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); padding: 16px 28px; position: sticky; top: 0; z-index: 1020; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .topbar strong { font-size: 1.1rem; color: #1e293b; font-weight: 600; }
        
        /* Content Area */
        .content { flex: 1; padding: 32px 28px; max-width: 1600px; width: 100%; margin: 0 auto; }
        
        /* Professional Components */
        .card { border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); background: #fff; transition: all 0.3s ease; }
        .card:hover { box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); }
        .card-header { background: #f8fafc; padding: 16px 20px; border-bottom: 1px solid #e2e8f0; border-radius: 10px 10px 0 0; }
        .card-header h5 { font-weight: 600; color: #1e293b; margin: 0; }
        .card-body { padding: 20px; }
        
        /* Forms */
        .form-label { font-weight: 600; color: #475569; font-size: .9rem; margin-bottom: 6px; display: block; }
        .form-control, .form-select { border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; font-size: .9rem; transition: all 0.2s; background: #fff; }
        .form-control:focus, .form-select:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.1); outline: none; }
        .form-control::placeholder { color: #94a3b8; }
        .form-group { margin-bottom: 16px; }
        
        /* Buttons */
        .btn { font-weight: 500; transition: all 0.2s; border-radius: 8px; }
        .btn-primary { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border: none; color: white; box-shadow: 0 2px 8px rgba(37, 99, 235, 0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37, 99, 235, 0.4); background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); }
        .btn-outline-primary { border: 2px solid #60a5fa; color: #60a5fa; background: transparent; }
        .btn-outline-primary:hover { background: rgba(96, 165, 250, 0.1); }
        .btn-outline-secondary { border: 1px solid #cbd5e1; color: #64748b; transition: all 0.2s; }
        .btn-outline-secondary:hover { background: #f1f5f9; border-color: #94a3b8; }
        .btn-sm { padding: 6px 12px; font-size: .85rem; }
        .btn-lg { padding: 12px 24px; font-size: 1rem; }
        
        /* Tables */
        .table { font-size: .9rem; }
        .table thead th { background: #f8fafc; color: #475569; font-weight: 600; border-bottom: 2px solid #e2e8f0; padding: 12px; }
        .table tbody td { padding: 12px; border-bottom: 1px solid #f1f5f9; }
        .table tbody tr:hover { background: #f8fafc; }
        .table-responsive { overflow-x: auto; border-radius: 10px; }
        
        /* Badges & Status */
        .badge { padding: 4px 10px; border-radius: 6px; font-size: .8rem; font-weight: 500; }
        .bg-primary { background: #3b82f6; color: white; }
        .bg-success { background: #10b981; color: white; }
        .bg-warning { background: #f59e0b; color: white; }
        .bg-danger { background: #ef4444; color: white; }
        .bg-secondary { background: #64748b; color: white; }
        .bg-info { background: #0891b2; color: white; }
        
        /* Alerts */
        .alert { padding: 14px 16px; border-radius: 10px; border-left: 4px solid; margin-bottom: 16px; }
        .alert-success { background: #dcfce7; border-color: #16a34a; color: #166534; }
        .alert-danger { background: #fee2e2; border-color: #dc2626; color: #991b1b; }
        .alert-warning { background: #fef3c7; border-color: #f59e0b; color: #92400e; }
        .alert-info { background: #cffafe; border-color: #0891b2; color: #0c4a6e; }
        
        /* Typography */
        h1, h2, h3, h4, h5, h6 { font-weight: 700; color: #1e293b; }
        h1 { font-size: 2rem; }
        h2 { font-size: 1.5rem; }
        h3 { font-size: 1.25rem; }
        h4 { font-size: 1.1rem; }
        h5 { font-size: 1rem; }
        h6 { font-size: .9rem; }
        
        .text-muted { color: #64748b; }
        .text-danger { color: #dc2626; }
        .text-success { color: #16a34a; }
        .text-warning { color: #ea580c; }
        .text-info { color: #0891b2; }
        
        /* Section Headers with accent line */
        .section-header { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; margin-top: 32px; }
        .section-header h5 { font-size: 1.1rem; font-weight: 700; color: #1e293b; margin: 0; }
        .section-header::before { content: ''; width: 4px; height: 20px; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border-radius: 2px; }
        
        /* Grid & Flexbox Utilities */
        .grid { display: grid; gap: 16px; }
        .grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .grid-auto { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
        
        /* Page Header */
        .page-header { margin-bottom: 28px; }
        .page-header h1 { font-size: 1.8rem; margin-bottom: 6px; }
        .page-header p { color: #64748b; }
        
        /* Empty State */
        .empty-state { text-align: center; padding: 48px 20px; }
        .empty-state i { font-size: 3rem; color: #cbd5e1; margin-bottom: 16px; display: block; }
        .empty-state h5 { margin-bottom: 8px; }
        .empty-state p { color: #64748b; margin-bottom: 16px; }
        
        /* Loading & Spinners */
        .spinner { display: inline-block; width: 20px; height: 20px; border: 3px solid #e2e8f0; border-top-color: #3b82f6; border-radius: 50%; animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        
        /* Responsive */
        @media (max-width: 991.98px) {
            .sidebar { margin-left: -260px; }
            .sidebar.open { margin-left: 0; box-shadow: 2px 0 20px rgba(0,0,0,.2); }
            .main-wrap { margin-left: 0; }
            .content { padding: 20px 16px; }
            .grid-cols-2, .grid-cols-3, .grid-cols-4 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        }
        
        /* Print Styles */
        @media print {
            .sidebar, .topbar, .btn, .alert { display: none; }
            .main-wrap { margin-left: 0; }
            .content { padding: 0; }
        }
        
        @stack('styles')
    </style>
</head>
<body>
@auth
<aside class="sidebar" id="appSidebar">
    <div class="brand"><i class="fa-solid fa-graduation-cap me-1"></i> Scholarship Portal
        <small>{{ auth()->user()->isUniversityAdmin() ? 'University Admin Panel' : ucfirst(str_replace('_', ' ', auth()->user()->role)) . ' Panel' }}</small>
        @if(auth()->user()->isUniversityAdmin() && auth()->user()->university)
            <small class="mt-1"><i class="fa-solid fa-building-columns me-1"></i>{{ auth()->user()->university->name }}</small>
        @endif
    </div>
    <nav class="nav mt-2">
        @if(auth()->user()->isAdmin())
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}"><i class="fa-solid fa-circle-user"></i> My Profile</a>
            <a class="nav-link {{ request()->routeIs('admin.scholarships.*') ? 'active' : '' }}" href="{{ route('admin.scholarships.index') }}"><i class="fa-solid fa-award"></i> Scholarships</a>
            <a class="nav-link {{ request()->routeIs('admin.merit-lists.*') || request()->routeIs('admin.merit-entries.*') ? 'active' : '' }}" href="{{ route('admin.merit-lists.index') }}"><i class="fa-solid fa-ranking-star"></i> Merit Lists &amp; Selection</a>
            <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}"><i class="fa-solid fa-tags"></i> Categories</a>
            <a class="nav-link {{ request()->routeIs('admin.applications.*') ? 'active' : '' }}" href="{{ route('admin.applications.index') }}"><i class="fa-solid fa-file-lines"></i> Applications</a>
            <a class="nav-link {{ request()->routeIs('admin.queries.*') ? 'active' : '' }}" href="{{ route('admin.queries.index') }}"><i class="fa-solid fa-circle-question"></i> Student Queries @if(($unreadQueryCount ?? 0) > 0)<span class="badge bg-danger rounded-pill">{{ $unreadQueryCount }}</span>@endif</a>
            <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}"><i class="fa-solid fa-file-csv"></i> Reports</a>
            <a class="nav-link {{ request()->routeIs('admin.budgets.*') ? 'active' : '' }}" href="{{ route('admin.budgets.index') }}"><i class="fa-solid fa-wallet"></i> Budget Management</a>
            <a class="nav-link {{ request()->routeIs('admin.teachers.*') ? 'active' : '' }}" href="{{ route('admin.teachers.index') }}"><i class="fa-solid fa-chalkboard-teacher"></i> Panelists</a>
            <a class="nav-link {{ request()->routeIs('admin.panels.*') ? 'active' : '' }}" href="{{ route('admin.panels.index') }}"><i class="fa-solid fa-users-line"></i> Interview Panels</a>
            <a class="nav-link {{ request()->routeIs('admin.teacher-panels.*') ? 'active' : '' }}" href="{{ route('admin.teacher-panels.create') }}"><i class="fa-solid fa-user-plus"></i> Interview Assignments</a>
            <div class="text-uppercase small px-3 mt-3 mb-1" style="color:#818cf8; letter-spacing:.08em;">Universities</div>
            <a class="nav-link {{ request()->routeIs('admin.universities.*') ? 'active' : '' }}" href="{{ route('admin.universities.index') }}"><i class="fa-solid fa-building-columns"></i> Universities</a>
            <a class="nav-link {{ request()->routeIs('admin.university-admins.*') ? 'active' : '' }}" href="{{ route('admin.university-admins.index') }}"><i class="fa-solid fa-user-shield"></i> University Admins</a>
            <a class="nav-link {{ request()->routeIs('admin.students.*') ? 'active' : '' }}" href="{{ route('admin.students.index') }}"><i class="fa-solid fa-user-graduate"></i> Student Affiliations</a>
            <a class="nav-link {{ request()->routeIs('admin.sessions.*') ? 'active' : '' }}" href="{{ route('admin.sessions.index') }}"><i class="fa-regular fa-calendar-days"></i> Academic Sessions</a>
            <a class="nav-link {{ request()->routeIs('admin.unassigned-scholarships.*') ? 'active' : '' }}" href="{{ route('admin.unassigned-scholarships.index') }}"><i class="fa-solid fa-award"></i> Unassigned Scholarships</a>
        @elseif(auth()->user()->isUniversityAdmin())
            <a class="nav-link {{ request()->routeIs('university_admin.dashboard') ? 'active' : '' }}" href="{{ route('university_admin.dashboard') }}"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}"><i class="fa-solid fa-circle-user"></i> My Profile</a>
            <a class="nav-link {{ request()->routeIs('university_admin.student-verifications.*') ? 'active' : '' }}" href="{{ route('university_admin.student-verifications.index') }}"><i class="fa-solid fa-user-check"></i> Student Verification</a>
            <a class="nav-link {{ request()->routeIs('university_admin.scholarships.*') ? 'active' : '' }}" href="{{ route('university_admin.scholarships.index') }}"><i class="fa-solid fa-award"></i> Scholarships</a>
            <a class="nav-link {{ request()->routeIs('university_admin.applications.*') ? 'active' : '' }}" href="{{ route('university_admin.applications.index') }}"><i class="fa-solid fa-file-lines"></i> Applications</a>
            <a class="nav-link {{ request()->routeIs('documents.*') ? 'active' : '' }}" href="{{ route('documents.index') }}"><i class="fa-solid fa-folder-open"></i> Documents</a>
            <a class="nav-link {{ request()->routeIs('university_admin.interviews.*') ? 'active' : '' }}" href="{{ route('university_admin.interviews.index') }}"><i class="fa-solid fa-calendar-check"></i> Interview Monitoring</a>
            <a class="nav-link {{ request()->routeIs('university_admin.merit-lists.*') || request()->routeIs('university_admin.merit-entries.*') ? 'active' : '' }}" href="{{ route('university_admin.merit-lists.index') }}"><i class="fa-solid fa-ranking-star"></i> Merit Review &amp; Results</a>
            <a class="nav-link {{ request()->routeIs('university_admin.reports.*') ? 'active' : '' }}" href="{{ route('university_admin.reports.index') }}"><i class="fa-solid fa-file-csv"></i> Reports</a>
            <div class="text-uppercase small px-3 mt-3 mb-1" style="color:#818cf8; letter-spacing:.08em;">My University</div>
            <a class="nav-link {{ request()->routeIs('university_admin.sessions.*') ? 'active' : '' }}" href="{{ route('university_admin.sessions.index') }}"><i class="fa-regular fa-calendar-days"></i> Academic Sessions</a>
            <a class="nav-link {{ request()->routeIs('university_admin.budget.allocation') ? 'active' : '' }}" href="{{ route('university_admin.budget.allocation') }}"><i class="fa-solid fa-wallet"></i> Budget Allocation</a>
            <a class="nav-link {{ request()->routeIs('university_admin.students.*') ? 'active' : '' }}" href="{{ route('university_admin.students.index') }}"><i class="fa-solid fa-user-graduate"></i> Students</a>
        @elseif(auth()->user()->isTeacher())
            <a class="nav-link {{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}" href="{{ route('teacher.dashboard') }}"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}"><i class="fa-solid fa-circle-user"></i> My Profile</a>
            <a class="nav-link {{ request()->routeIs('teacher.panels.*') ? 'active' : '' }}" href="{{ route('teacher.panels.index') }}"><i class="fa-solid fa-users"></i> My Panels</a>
            <a class="nav-link {{ request()->routeIs('teacher.marks.*') ? 'active' : '' }}" href="{{ route('teacher.marks.index') }}"><i class="fa-solid fa-pen-to-square"></i> Enter Marks</a>
            <a class="nav-link {{ request()->routeIs('teacher.total-marks') ? 'active' : '' }}" href="{{ route('teacher.total-marks') }}"><i class="fa-solid fa-chart-simple"></i> Total Marks</a>
            <a class="nav-link {{ request()->routeIs('teacher.upcoming-interviews') ? 'active' : '' }}" href="{{ route('teacher.upcoming-interviews') }}"><i class="fa-regular fa-calendar-check"></i> Upcoming Interviews</a>
            <a class="nav-link {{ request()->routeIs('documents.*') ? 'active' : '' }}" href="{{ route('documents.index') }}"><i class="fa-solid fa-folder-open"></i> Documents</a>
        @elseif(auth()->user()->isStudent())
            <a class="nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}" href="{{ route('student.dashboard') }}"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}"><i class="fa-solid fa-circle-user"></i> My Profile</a>
            @php $studentVerified = auth()->user()->hasVerifiedUniversityProfile(); @endphp
            <a class="nav-link {{ request()->routeIs('student.scholarships.*') ? 'active' : '' }}" href="{{ route('student.scholarships.index') }}" @unless($studentVerified) title="Available after your university verifies your profile" @endunless><i class="fa-solid fa-award"></i> Browse Scholarships @unless($studentVerified)<i class="fa-solid fa-lock ms-1 small"></i>@endunless</a>
            <a class="nav-link {{ request()->routeIs('student.apply.*') ? 'active' : '' }}" href="{{ route('student.apply.create') }}" @unless($studentVerified) title="Available after your university verifies your profile" @endunless><i class="fa-solid fa-file-lines"></i> Apply @unless($studentVerified)<i class="fa-solid fa-lock ms-1 small"></i>@endunless</a>
            <a class="nav-link {{ request()->routeIs('student.merit.*') ? 'active' : '' }}" href="{{ route('student.merit.index') }}"><i class="fa-solid fa-ranking-star"></i> Merit List</a>
            <a class="nav-link {{ request()->routeIs('student.queries.*') ? 'active' : '' }}" href="{{ route('student.queries.index') }}"><i class="fa-solid fa-circle-question"></i> My Queries @if(($unreadQueryCount ?? 0) > 0)<span class="badge bg-danger rounded-pill">{{ $unreadQueryCount }}</span>@endif</a>
        @endif
    </nav>
    <form method="POST" action="{{ route('logout') }}" class="logout-btn">
        @csrf
        <button type="submit" class="btn btn-outline-light w-100 rounded-pill"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</button>
    </form>
</aside>
@endauth

<div class="{{ auth()->check() ? 'main-wrap' : '' }}">
    <header class="topbar">
        <div class="d-flex align-items-center gap-2">
            @auth<button class="btn btn-outline-secondary d-lg-none" type="button" onclick="document.getElementById('appSidebar').classList.toggle('open')"><i class="fa-solid fa-bars"></i></button>@endauth
            <strong>@yield('page-title', 'Scholarship Management System')</strong>
        </div>
        @auth
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary position-relative rounded-pill" title="Notifications">
                    <i class="fa-solid fa-bell"></i>
                    @if(($unreadNotificationCount ?? 0) > 0)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadNotificationCount }}</span>@endif
                </a>
                <a href="{{ route('profile.index') }}" class="text-decoration-none d-flex align-items-center gap-2" title="My Profile">
                    <span class="d-none d-sm-inline"><span class="fw-semibold text-dark">{{ auth()->user()->name }}</span></span>
                    <span class="badge bg-primary rounded-pill">{{ auth()->user()->isUniversityAdmin() ? 'University Admin' : ucfirst(str_replace('_', ' ', auth()->user()->role)) }}</span>
                </a>
            </div>
        @else
            <nav class="d-flex gap-2">
                <a href="{{ url('/') }}" class="btn btn-sm btn-outline-primary rounded-pill">Home</a>
                <a href="{{ route('scholarships.index') }}" class="btn btn-sm btn-outline-primary rounded-pill">Scholarships</a>
                <a href="{{ route('login') }}" class="btn btn-sm btn-primary rounded-pill">Login</a>
                <a href="{{ route('signup') }}" class="btn btn-sm btn-success rounded-pill">Sign Up</a>
            </nav>
        @endauth
    </header>

    <main class="content">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        @endif
        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-exclamation me-1"></i>{{ session('warning') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        @endif
        @if (session('eligibility'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <strong>Eligibility notice:</strong>
                <ul class="mb-0 mt-1">
                    @foreach((array) session('eligibility') as $reason)<li>{{ $reason }}</li>@endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')

        <p class="text-center text-muted small mt-5 mb-0">&copy; {{ date('Y') }} Scholarship Management System. All rights reserved.</p>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var sidebar = document.getElementById('appSidebar');
    if (!sidebar) return;
    var nav = sidebar.querySelector('nav');
    if (!nav) return;
    function updateScrollHints() {
        var max = nav.scrollHeight - nav.clientHeight;
        sidebar.classList.toggle('has-more-above', nav.scrollTop > 4);
        sidebar.classList.toggle('has-more-below', max > 4 && nav.scrollTop < max - 4);
    }
    nav.addEventListener('scroll', updateScrollHints, { passive: true });
    window.addEventListener('resize', updateScrollHints);
    window.addEventListener('load', updateScrollHints);
    updateScrollHints();
    requestAnimationFrame(updateScrollHints);
    // Bring the active tab into view when the menu overflows (small screens).
    var active = nav.querySelector('.nav-link.active');
    if (active && nav.scrollHeight > nav.clientHeight) {
        active.scrollIntoView({ block: 'nearest' });
        requestAnimationFrame(updateScrollHints);
    }
})();
</script>
@stack('scripts')
@yield('scripts')
</body>
</html>
