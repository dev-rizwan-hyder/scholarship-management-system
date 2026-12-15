@extends('layouts.student')
@section('title', 'Student Dashboard | Scholarship System')
@section('page-title', 'Student Dashboard')

@push('styles')
<style>
    .dashboard-header { margin-bottom: 28px; display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; flex-wrap: wrap; }
    .dashboard-header-content h1 { font-size: 1.8rem; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
    .dashboard-header-content p { color: #64748b; font-size: .95rem; }
    
    .quick-action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 28px; }
    .quick-action-btn { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px 12px; text-decoration: none !important; color: #1e293b; transition: all 0.3s ease; display: flex; flex-direction: column; align-items: center; text-align: center; }
    .quick-action-btn:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08); border-color: #cbd5e1; }
    .quick-action-btn i { font-size: 1.5rem; margin-bottom: 8px; color: #3b82f6; }
    .quick-action-btn span { font-weight: 600; font-size: .9rem; }
    
    .alert-upgrade { background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 1px solid #fcd34d; border-radius: 10px; padding: 16px; display: flex; gap: 12px; align-items: flex-start; margin-bottom: 28px; }
    .alert-upgrade-icon { color: #92400e; font-size: 1.2rem; flex-shrink: 0; }
    .alert-upgrade-content { flex: 1; }
    .alert-upgrade-content strong { color: #92400e; }
    .alert-upgrade-content p { margin: 0; color: #78350f; font-size: .9rem; }
    
    .student-hero { background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 60%, #0ea5e9 100%); color: #fff; border-radius: 16px; padding: 28px 30px; margin-bottom: 24px; box-shadow: 0 12px 28px rgba(37, 99, 235, .25); position: relative; overflow: hidden; }
    .student-hero::after { content: ''; position: absolute; width: 260px; height: 260px; right: -80px; top: -120px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,.18), transparent 65%); pointer-events: none; }
    .student-hero h1 { font-size: 1.75rem; font-weight: 700; margin: 0 0 6px; color: #fff; }
    .student-hero p.lead-text { color: #dbeafe; margin: 0; font-size: .95rem; }
    .student-hero .verified-pill { background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: 999px; padding: 6px 14px; font-size: .85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
    .student-hero .hero-status { background: rgba(255,255,255,.95); color: #1e293b; border-radius: 12px; padding: 12px 16px; margin-top: 18px; font-size: .92rem; display: flex; gap: 10px; align-items: flex-start; position: relative; z-index: 1; }
    .student-hero .hero-status a { font-weight: 600; }

    .quick-action-grid { grid-template-columns: repeat(4, 1fr) !important; }
    .quick-action-btn { flex-direction: row !important; text-align: left !important; gap: 12px; padding: 16px !important; align-items: center !important; }
    .quick-action-btn i { margin: 0 !important; width: 42px; height: 42px; border-radius: 10px; display: flex !important; align-items: center; justify-content: center; font-size: 1.15rem !important; flex-shrink: 0; }
    .quick-action-btn small { display: block; color: #64748b; font-weight: 400; font-size: .78rem; margin-top: 2px; }
    .qa-blue i { background: #eff6ff; color: #2563eb !important; }
    .qa-amber i { background: #fffbeb; color: #d97706 !important; }
    .qa-green i { background: #f0fdf4; color: #16a34a !important; }
    .qa-purple i { background: #f5f3ff; color: #7c3aed !important; }
    @media (max-width: 992px) { .quick-action-grid { grid-template-columns: repeat(2, 1fr) !important; } }
    @media (max-width: 480px) { .quick-action-grid { grid-template-columns: 1fr !important; } .student-hero { padding: 22px 20px; } }

    .section-header { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; margin-top: 32px; }
    .section-header h5 { font-size: 1.1rem; font-weight: 700; color: #1e293b; margin: 0; }
    .section-header::before { content: ''; width: 4px; height: 20px; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border-radius: 2px; }
    
    .app-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 12px; transition: all 0.3s ease; }
    .app-card:hover { box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); }
    .app-header { display: flex; justify-content: space-between; align-items: start; gap: 12px; margin-bottom: 10px; }
    .app-title { font-weight: 600; color: #1e293b; }
    .app-status { font-size: .8rem; padding: 4px 10px; border-radius: 6px; font-weight: 500; }
    .app-actions { margin-top: 12px; display: flex; gap: 8px; }
    .app-actions .btn-sm { font-size: .8rem; padding: 4px 10px; }
</style>
@endpush

@section('role-content')
@php
    $profile = auth()->user()->studentProfile()->first();
    $verified = (bool) $profile?->isVerificationApproved();
    $hasApplications = $applications->isNotEmpty();
@endphp

@php
    $headline = $progress['headline'];
    $interview = $progress['interview'];
    $result = $progress['result'];
    $currentApp = $progress['application'];
@endphp

{{-- 1. Welcome, verification and current status --}}
<div class="student-hero">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3" style="position: relative; z-index: 1;">
        <div>
            <h1>Welcome, {{ auth()->user()->name }}</h1>
            <p class="lead-text">{{ $verified ? 'Browse scholarships for your university, apply, and track your progress.' : 'Complete your onboarding so your university can verify your profile.' }}</p>
        </div>
        @if($verified)
            <span class="verified-pill" data-testid="profile-verified"><i class="fa-solid fa-circle-check"></i> Profile verified · {{ $profile->university?->name }}</span>
        @endif
    </div>
    @if($verified || $hasApplications)
        {{-- Only a PUBLISHED final selection produces the "selected" message. --}}
        @if(!empty($restriction['selectedApplication']))
            <div class="hero-status"><i class="fa-solid fa-circle-check text-success mt-1"></i><div>You have already been selected for the <strong>{{ $restriction['selectedApplication']->scholarship?->name ?? 'another' }} scholarship</strong>. <a href="{{ route('student.applications.show', $restriction['selectedApplication']) }}">View your selected application</a></div></div>
        @else
            <div class="hero-status" data-testid="progress-headline"><i class="fa-solid {{ $headline['icon'] }} text-{{ $headline['tone'] === 'info' ? 'primary' : $headline['tone'] }} mt-1"></i><div>{{ $headline['text'] }}
                @if($currentApp) <a href="{{ route('student.applications.show', $currentApp) }}">View application</a>@endif</div></div>
        @endif
    @endif
</div>

{{-- 2. Quick actions --}}
<div class="quick-action-grid">
    @if($verified)
    <a href="{{ route('student.apply.create') }}" class="quick-action-btn qa-blue">
        <i class="fa-solid fa-file-circle-plus"></i>
        <span>Apply Now<small>Start a new application</small></span>
    </a>
    <a href="{{ route('student.scholarships.index') }}" class="quick-action-btn qa-green">
        <i class="fa-solid fa-award"></i>
        <span>Browse Scholarships<small>Open for your university</small></span>
    </a>
    @else
    <a href="{{ route('profile.index') }}" class="quick-action-btn qa-blue">
        <i class="fa-solid fa-id-card"></i>
        <span>My Profile<small>Complete your details</small></span>
    </a>
    @endif
    <a href="{{ route('student.merit.index') }}" class="quick-action-btn qa-amber">
        <i class="fa-solid fa-trophy"></i>
        <span>Merit List<small>Published results</small></span>
    </a>
    <a href="{{ route('student.queries.index') }}" class="quick-action-btn qa-purple">
        <i class="fa-solid fa-circle-question"></i>
        <span>Queries @if(($unreadCount ?? 0) > 0)<span class="badge bg-danger" style="font-size: .65rem; padding: 2px 4px;">{{ $unreadCount }}</span>@endif<small>Ask the scholarship office</small></span>
    </a>
</div>

@unless($verified)
    {{-- Onboarding: university profile verification (separate from account activation and from applications). --}}
    @php
        $c = $profile ? $profile->completeness() : ['filled' => 0, 'total' => count(\App\Models\StudentProfile::COMPLETENESS_FIELDS), 'missing' => array_values(\App\Models\StudentProfile::COMPLETENESS_FIELDS)];
        $vStatus = $profile?->verification_status;
    @endphp
    <div class="card p-4 mb-4" data-testid="onboarding-card">
        <h5 class="mb-3"><i class="fa-solid fa-id-card me-2 text-primary"></i>University Profile Verification</h5>
        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="text-muted small">Selected university</div><div class="fw-semibold">{{ $profile?->university?->name ?? 'Not selected' }}</div></div>
            <div class="col-md-4"><div class="text-muted small">Verification status</div>
                <span class="badge bg-{{ $profile ? $profile->verificationBadge() : 'secondary' }}">{{ $profile ? $profile->verificationLabel() : 'Not Submitted' }}</span></div>
            <div class="col-md-4"><div class="text-muted small">Profile completion</div>
                <div class="progress mt-1" style="height:8px"><div class="progress-bar" style="width: {{ round($c['filled'] / max(1, $c['total']) * 100) }}%"></div></div>
                <div class="small text-muted">{{ $c['filled'] }} of {{ $c['total'] }} details @if($c['missing'])(missing: {{ implode(', ', $c['missing']) }})@endif</div></div>
        </div>
        @switch($vStatus)
            @case('pending')
                <div class="alert alert-warning mb-0"><i class="fa-solid fa-hourglass-half me-1"></i> <strong>Your university profile is awaiting verification.</strong> {{ $profile->university?->name }} is reviewing your details. Scholarship browsing and applications open as soon as it is approved — you will be notified by email and in the portal.</div>
                @break
            @case('rejected')
                <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-xmark me-1"></i> <strong>Your profile was not verified.</strong>
                    @if($profile->verification_rejection_reason)<div class="mt-1">Reason: {{ $profile->verification_rejection_reason }}</div>@endif
                    <div class="mt-2"><strong>Next step:</strong> correct your profile, then resubmit it for verification.</div>
                    <div class="d-flex gap-2 mt-2">
                        <a href="{{ route('profile.index') }}" class="btn btn-sm btn-outline-dark">Edit Profile</a>
                        <form method="POST" action="{{ route('student.profile.resubmit') }}">@csrf<button class="btn btn-sm btn-danger"><i class="fa-solid fa-paper-plane me-1"></i> Resubmit for Verification</button></form>
                    </div>
                </div>
                @break
            @default
                <div class="alert alert-info mb-0"><i class="fa-solid fa-circle-info me-1"></i> <strong>Next step:</strong> select your university and complete your academic details. Saving sends your profile to your university for verification. <a href="{{ route('profile.index') }}" class="alert-link">Complete Profile</a></div>
        @endswitch
    </div>
@endunless

{{-- Verified students missing academic details (unverified ones already see the verification card above). --}}
@if($verified && !$profile->cgpa)
    <div class="alert-upgrade">
        <div class="alert-upgrade-icon"><i class="fa-solid fa-circle-exclamation"></i></div>
        <div class="alert-upgrade-content">
            <p><strong>Complete your profile</strong></p>
            <p>Add your CGPA and academic details to unlock scholarship opportunities and check your eligibility.</p>
            <a href="{{ route('profile.index') }}" class="btn btn-sm btn-warning mt-2"><i class="fa-solid fa-arrow-right me-1"></i> Complete Profile</a>
        </div>
    </div>
@endif

@if($verified || $hasApplications)
<div class="section-header">
    <h5>My Applications</h5>
</div>

@forelse($applications as $row)
    <div class="app-card">
        <div class="app-header">
            <div>
                <div class="app-title">{{ $row->scholarship->name }}</div>
                <div class="text-muted small">{{ $row->university?->name ?? $row->scholarship->university?->name ?? 'Scholarship' }} • Applied {{ $row->created_at?->format('d M Y') ?? '—' }}</div>
            </div>
            <span class="app-status bg-{{ $row->status == 'Pending' ? 'warning text-dark' : ($row->status == 'Approved' ? 'success' : ($row->status == 'Rejected' ? 'danger' : 'secondary')) }}">{{ $row->status }}</span>
        </div>
        @if($row->status == 'Rejected' && $row->rejection_reason)
            <p class="text-danger small mb-2"><i class="fa-solid fa-xmark-circle me-1"></i><strong>Reason:</strong> {{ $row->rejection_reason }}</p>
        @endif
        <div class="app-actions">
            <a href="{{ route('student.applications.show', $row) }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-eye me-1"></i> View</a>
            @if(in_array($row->status, ['Pending', 'Approved']))
                <form method="POST" action="{{ route('student.applications.withdraw', $row) }}" style="display: inline;" onsubmit="return confirm('Withdraw this application? This action cannot be undone.')">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash me-1"></i> Withdraw</button>
                </form>
            @endif
        </div>
    </div>
@empty
    <div class="card p-4 text-center">
        <i class="fa-solid fa-inbox" style="font-size: 2.5rem; color: #cbd5e1; margin-bottom: 12px; display: block;"></i>
        <p class="text-muted mb-0">No applications yet. <a href="{{ route('student.scholarships.index') }}" class="fw-600">Browse scholarships for your university</a> to start your first application.</p>
    </div>
@endforelse

<div class="section-header">
    <h5>My Interview</h5>
</div>

@if($interview && $interview['assignments']->isNotEmpty())
    <div class="card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="font-weight: 600;">Panel</th>
                        <th style="font-weight: 600;">Panelist</th>
                        <th style="font-weight: 600;">Interview Date</th>
                        <th style="font-weight: 600;">Interview Time</th>
                        <th style="font-weight: 600;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($interview['assignments'] as $assignment)
                        <tr>
                            <td>{{ $assignment['panel_name'] ?? '—' }}@include('partials.panel-place', ['panel' => null, 'location' => $assignment['location'] ?? null, 'university' => $assignment['university'] ?? null])</td>
                            <td>{{ $assignment['teacher_name'] ?? '—' }}</td>
                            <td>{{ $assignment['date'] ?? 'To be confirmed' }}</td>
                            <td>{{ $assignment['time'] ?? '—' }}</td>
                            <td>
                                @if(in_array($interview['state'], ['completed', 'in_progress', 'invalid'], true))
                                    <span class="badge bg-{{ $interview['badge'] }}">{{ $interview['label'] }}</span>
                                @elseif($assignment['scheduled'])
                                    <span class="badge bg-primary">Interview Scheduled</span>
                                @else
                                    <span class="badge bg-warning text-dark">Awaiting Schedule</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="card p-4 text-center">
        <p class="text-muted mb-0">
            @if($currentApp && $currentApp->status === 'Approved')
                Your application is approved. The scholarship office will assign your interview panel; the panel, date and time will appear here.
            @else
                Interviews are arranged after an application is approved. Your panel and schedule will appear here after assignment.
            @endif
        </p>
    </div>
@endif

<div class="section-header">
    <h5>Interview Performance</h5>
</div>

@if($interview && $interview['assessments']->isNotEmpty())
    <div class="card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="font-weight: 600;">Panel</th>
                        <th style="font-weight: 600;">Interviewer</th>
                        <th style="font-weight: 600;">Score</th>
                        <th style="font-weight: 600;">Percentage</th>
                        <th style="font-weight: 600;">Performance</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($interview['assessments'] as $a)
                        <tr>
                            <td>{{ $a['panel_name'] ?? '—' }}</td>
                            <td>{{ $a['teacher_name'] ?? '—' }}</td>
                            @if($a['complete'])
                                <td><strong>{{ $a['total'] }}/{{ $a['max_total'] }}</strong></td>
                                <td>{{ number_format($a['percentage'], 2) }}%</td>
                                <td><span class="badge bg-{{ $a['performance']['badge'] }}">{{ $a['performance']['label'] }}</span></td>
                            @elseif($a['invalid'])
                                <td colspan="2" class="text-muted">Being corrected</td>
                                <td><span class="badge bg-secondary">Pending</span></td>
                            @else
                                <td colspan="2" class="text-muted">Assessment in progress ({{ $a['marked'] }}/3 questions)</td>
                                <td><span class="badge bg-secondary">Pending</span></td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-3 py-2 border-top small text-muted">
            Each interview has 3 questions marked out of {{ $interview['max_per_question'] }} (maximum {{ $interview['max_total'] }}).
            @if($interview['overall_percentage'] !== null)
                <span class="ms-1">Overall interview score used for merit: <strong>{{ number_format($interview['overall_percentage'], 2) }}%</strong>.</span>
            @elseif($interview['expected_assessors'] > 0)
                <span class="ms-1">Overall score: Pending ({{ $interview['complete_assessors'] }}/{{ $interview['expected_assessors'] }} assessments complete).</span>
            @endif
        </div>
    </div>
@else
    <div class="card p-4 text-center">
        <i class="fa-solid fa-clipboard" style="font-size: 2.5rem; color: #cbd5e1; margin-bottom: 12px; display: block;"></i>
        <p class="text-muted mb-0">No interview assessment yet. Your score will appear here once your panelist has marked your interview.</p>
    </div>
@endif

{{-- Last: the full step-by-step progress tracker --}}
<div class="section-header">
    <h5>My Scholarship Progress</h5>
</div>
<div class="card p-4 mb-2">
    @if($currentApp)
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
            <div><span class="text-muted small">Tracking application</span><div class="fw-semibold">{{ $currentApp->scholarship?->name }}</div></div>
            @if($result)<div><span class="badge bg-{{ $result['badge'] }} fs-6">{{ $result['label'] }}</span></div>@endif
        </div>
    @endif
    @include('student.partials.progress', ['progress' => $progress])
</div>

@endif

@endsection
