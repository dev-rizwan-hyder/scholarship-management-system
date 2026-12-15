@extends('layouts.admin')
@section('title', 'University Dashboard | Scholarship System')
@section('page-title', $university?->name ?? 'My University')

@push('styles')
<style>
    .dashboard-header { margin-bottom: 28px; }
    .dashboard-header h1 { font-size: 1.8rem; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
    .dashboard-header p { color: #64748b; font-size: .95rem; margin: 0; }
    .university-badge { display: inline-flex; align-items: center; gap: 8px; background: #eff6ff; color: #0369a1; padding: 8px 12px; border-radius: 6px; font-size: .9rem; font-weight: 500; margin-top: 8px; }
    
    .stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 8px; }
    .action-grid.workflow-grid { grid-template-columns: repeat(3, 1fr); }
    .workflow-grid .action-card { display: flex; align-items: center; gap: 14px; text-align: left; padding: 16px 18px; }
    .workflow-grid .action-card i { margin: 0; width: 44px; height: 44px; border-radius: 10px; background: #eff6ff; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
    /* Each group fills the full width: Students 2, Applications 3, Interviews 3, Merit & Results 4. */
    .stat-grid.stat-cols-2 { grid-template-columns: repeat(2, 1fr); }
    .stat-grid.stat-cols-3 { grid-template-columns: repeat(3, 1fr); }
    @media (max-width: 1200px) { .stat-grid.stat-cols-4 { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 992px) { .stat-grid, .stat-grid.stat-cols-3, .action-grid.workflow-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 576px) { .stat-grid, .stat-grid.stat-cols-2, .stat-grid.stat-cols-3, .stat-grid.stat-cols-4, .action-grid.workflow-grid { grid-template-columns: 1fr; } }
    .stat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; transition: all 0.3s ease; display: flex; align-items: flex-start; gap: 14px; }
    .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08); border-color: #cbd5e1; }
    .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; flex-shrink: 0; }
    .stat-num { font-size: 1.5rem; font-weight: 700; color: #1e293b; }
    .stat-label { font-size: .8rem; color: #64748b; font-weight: 500; text-transform: uppercase; letter-spacing: 0.3px; margin-top: 2px; }
    
    .section-header { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; margin-top: 32px; }
    .section-header h5 { font-size: 1.1rem; font-weight: 700; color: #1e293b; margin: 0; }
    .section-header::before { content: ''; width: 4px; height: 20px; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border-radius: 2px; }
    
    .action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 32px; }
    .action-card { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; text-align: center; text-decoration: none !important; color: #1e293b; transition: all 0.3s ease; }
    .action-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08); border-color: #60a5fa; }
    .action-card i { font-size: 1.6rem; margin-bottom: 8px; color: #3b82f6; display: block; }
    .action-card h6 { font-weight: 600; font-size: .85rem; margin: 0; color: #1e293b; }
</style>
@endpush

@section('role-content')
<div class="dashboard-header">
    <h1>{{ $university?->name ?? 'University Admin Dashboard' }}</h1>
    <p>You manage the scholarship process for your university: verify student profiles, review applications and documents, monitor interviews, and recommend candidates from the merit list. The Super Admin schedules interviews, makes the final selection and publishes results.</p>
    @if($university)
        <div class="university-badge">
            <i class="fa-solid fa-building-columns"></i>
            <span>{{ $university->code }} • Status: <strong>{{ ucfirst($university->status) }}</strong></span>
        </div>
    @endif
</div>

@if($unlinked ?? false)
    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> Your account is not linked to a university yet, so no university records are available. Please ask the Super Admin to assign your university under <em>University Admins</em>.</div>
@else

@php
    $groupColumns = ['Students' => 2, 'Applications' => 3, 'Interviews' => 3, 'Merit & Results' => 4];
    $groups = [
        'Students' => [
            ['Profiles Awaiting Verification', $stats['profiles_pending'] ?? 0, 'fa-user-clock', '#f59e0b'],
            ['Verified Students', $stats['profiles_approved'] ?? 0, 'fa-user-check', '#16a34a'],
        ],
        'Applications' => [
            ['Assigned Scholarships', $stats['scholarships'] ?? 0, 'fa-award', '#3b82f6'],
            ['Total Applications', $stats['applications'] ?? 0, 'fa-file-lines', '#2563eb'],
            ['Pending Review', $stats['pending'] ?? 0, 'fa-hourglass-half', '#f59e0b'],
            ['Approved', $stats['approved'] ?? 0, 'fa-circle-check', '#10b981'],
            ['Rejected', $stats['rejected'] ?? 0, 'fa-circle-xmark', '#ef4444'],
            ['Documents to Verify', $stats['documents_pending'] ?? 0, 'fa-folder-open', '#f97316'],
        ],
        'Interviews' => [
            ['Awaiting Interview Assignment', $stats['awaiting_interview'] ?? 0, 'fa-user-clock', '#64748b'],
            ['Interviews Scheduled / In Progress', $stats['interviews_scheduled'] ?? 0, 'fa-calendar-day', '#0ea5e9'],
            ['Interviews Completed', $stats['interviews_completed'] ?? 0, 'fa-clipboard-check', '#16a34a'],
        ],
        'Merit & Results' => [
            ['Merit Lists Needing Your Review', $stats['merit_awaiting_review'] ?? 0, 'fa-ranking-star', '#8b5cf6'],
            ['Recommendations Submitted', $stats['recommendations_submitted'] ?? 0, 'fa-paper-plane', '#6366f1'],
            ['Approved, Awaiting Publication', $stats['awaiting_publication'] ?? 0, 'fa-stamp', '#0284c7'],
            ['Selected Students (Published)', $stats['final_selected'] ?? 0, 'fa-trophy', '#ca8a04'],
        ],
    ];
@endphp
@foreach($groups as $title => $cards)
    <div class="section-header"><h5>{{ $title }}</h5></div>
    <div class="stat-grid stat-cols-{{ $groupColumns[$title] ?? 4 }}">
        @foreach($cards as [$label, $value, $icon, $color])
            <div class="stat-card">
                <div class="stat-icon" style="background: {{ $color }};"><i class="fa-solid {{ $icon }}"></i></div>
                <div><div class="stat-num">{{ $value }}</div><div class="stat-label">{{ $label }}</div></div>
            </div>
        @endforeach
    </div>
@endforeach

<div class="section-header"><h5>Budget Allocation</h5></div>
<div class="card p-3 mb-2">
    @if($allocation)
        <div class="d-flex justify-content-between flex-wrap gap-2 align-items-center">
            <div>
                <div class="text-muted small">Allocated to your university for {{ $allocation->budget?->academic_year ?? '—' }}</div>
                <div class="fs-4 fw-bold">{{ $allocation->budget?->currency ?? 'PKR' }} {{ number_format((float) $allocation->allocated_amount, 0) }}</div>
            </div>
            <a href="{{ route('university_admin.budget.allocation') }}" class="btn btn-sm btn-outline-primary">View allocation history</a>
        </div>
        <div class="small text-muted mt-2">Allocations are set by the Super Admin. Spending against the allocation is not tracked in this system.</div>
    @else
        <span class="text-muted">No budget has been allocated to your university yet.</span>
    @endif
</div>

<div class="section-header"><h5>Scholarships Closing Soon</h5></div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="font-weight: 600;">Scholarship</th>
                    <th style="font-weight: 600;">Applications</th>
                    <th style="font-weight: 600;">Closing Date</th>
                    <th style="font-weight: 600;">Days Left</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($closingSoon ?? [] as $scholarship)
                    @php $daysLeft = (int) now()->startOfDay()->diffInDays($scholarship->application_closing_date); @endphp
                    <tr>
                        <td><strong>{{ $scholarship->name }}</strong></td>
                        <td><span class="badge bg-primary">{{ $scholarship->applications_count ?? 0 }}</span></td>
                        <td>{{ \Illuminate\Support\Carbon::parse($scholarship->application_closing_date)->format('d M Y') }}</td>
                        <td><span class="badge {{ $daysLeft <= 3 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $daysLeft }} days</span></td>
                        <td><a href="{{ route('university_admin.scholarships.show', $scholarship->id) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No scholarships closing within 14 days</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="section-header"><h5>Pending Actions</h5></div>
@forelse($pendingActions as $action)
    <div class="alert alert-{{ $action['tone'] }} d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <span><i class="fa-solid {{ $action['icon'] }} me-2"></i>{{ $action['text'] }}</span>
        <a href="{{ $action['url'] }}" class="btn btn-sm btn-{{ $action['tone'] === 'primary' ? 'primary' : 'dark' }}">{{ $action['cta'] }}</a>
    </div>
@empty
    <div class="alert alert-success mb-2"><i class="fa-solid fa-circle-check me-2"></i>Nothing needs your attention right now.</div>
@endforelse

<div class="section-header"><h5>Your Workflow</h5></div>
@php
    $steps = [
        ['n' => 1, 'icon' => 'fa-user-check', 'title' => 'Student Verification', 'desc' => ($stats['profiles_pending'] ?? 0) . ' awaiting verification', 'url' => route('university_admin.student-verifications.index')],
        ['n' => 2, 'icon' => 'fa-award', 'title' => 'Scholarships', 'desc' => ($stats['published'] ?? 0) . ' published of ' . ($stats['scholarships'] ?? 0), 'url' => route('university_admin.scholarships.index')],
        ['n' => 3, 'icon' => 'fa-file-lines', 'title' => 'Applications', 'desc' => ($stats['pending'] ?? 0) . ' awaiting review', 'url' => route('university_admin.applications.index')],
        ['n' => 4, 'icon' => 'fa-folder-open', 'title' => 'Document Review', 'desc' => ($stats['documents_pending'] ?? 0) . ' to verify', 'url' => route('documents.index')],
        ['n' => 5, 'icon' => 'fa-calendar-check', 'title' => 'Interview Monitoring', 'desc' => ($stats['interviews_completed'] ?? 0) . ' completed', 'url' => route('university_admin.interviews.index')],
        ['n' => 6, 'icon' => 'fa-ranking-star', 'title' => 'Merit Review', 'desc' => ($stats['merit_awaiting_review'] ?? 0) . ' need recommendations', 'url' => route('university_admin.merit-lists.index')],
        ['n' => 7, 'icon' => 'fa-trophy', 'title' => 'Final Results', 'desc' => ($stats['published_lists'] ?? 0) . ' published', 'url' => route('university_admin.merit-lists.index', ['status' => 'published'])],
        ['n' => 8, 'icon' => 'fa-wallet', 'title' => 'Budget Allocation', 'desc' => 'View your allocation', 'url' => route('university_admin.budget.allocation')],
        ['n' => 9, 'icon' => 'fa-file-csv', 'title' => 'Reports', 'desc' => 'CSV exports', 'url' => route('university_admin.reports.index')],
    ];
@endphp
<div class="action-grid workflow-grid">
    @foreach($steps as $step)
        <a href="{{ $step['url'] }}" class="action-card">
            <i class="fa-solid {{ $step['icon'] }}"></i>
            <div>
                <h6><span class="text-muted">{{ $step['n'] }}.</span> {{ $step['title'] }}</h6>
                <div class="small text-muted mt-1">{{ $step['desc'] }}</div>
            </div>
        </a>
    @endforeach
</div>
@endif

@endsection
