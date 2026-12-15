@extends('layouts.admin')
@section('title', 'Admin Dashboard | Scholarship System')
@section('page-title', 'Admin Dashboard')

@push('styles')
<style>
    .dashboard-header { margin-bottom: 32px; }
    .dashboard-header h1 { font-size: 2rem; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
    .dashboard-header p { color: #64748b; font-size: .95rem; }
    
    .stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 32px; }
    .stat-grid.stat-grid-3 { grid-template-columns: repeat(3, 1fr); }
    .stat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); display: flex; align-items: flex-start; gap: 16px; }
    .stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08); border-color: #cbd5e1; }
    
    @media (max-width: 1024px) {
        .stat-grid, .stat-grid.stat-grid-3 { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 640px) {
        .stat-grid, .stat-grid.stat-grid-3 { grid-template-columns: 1fr; }
    }
    .stat-icon { width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #fff; flex-shrink: 0; }
    .stat-content { flex: 1; }
    .stat-num { font-size: 1.75rem; font-weight: 700; color: #1e293b; line-height: 1.2; margin-bottom: 2px; }
    .stat-label { color: #64748b; font-size: .85rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
    
    .action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin-bottom: 32px; }
    .action-card { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; text-align: center; transition: all 0.3s ease; cursor: pointer; }
    .action-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08); border-color: #60a5fa; background: linear-gradient(135deg, #fff 0%, #eff6ff 100%); }
    .action-card i { font-size: 28px; margin-bottom: 10px; color: #3b82f6; display: block; }
    .action-card h6 { font-weight: 600; font-size: .9rem; color: #1e293b; margin: 0; line-height: 1.3; }
    
    .section-header { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; margin-top: 32px; }
    .section-header h5 { font-size: 1.1rem; font-weight: 700; color: #1e293b; margin: 0; }
    .section-header::before { content: ''; width: 4px; height: 20px; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border-radius: 2px; }
    
    .data-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; margin-bottom: 20px; }
    .data-card-header { background: #f8fafc; padding: 16px 20px; border-bottom: 1px solid #e2e8f0; }
    .data-card-header h6 { font-weight: 600; color: #1e293b; margin: 0; }
    .data-card-body { padding: 20px; }
    
    .alert-item { display: flex; gap: 12px; margin-bottom: 12px; }
    .alert-item:last-child { margin-bottom: 0; }
    .alert-item-icon { flex-shrink: 0; }
    .alert-item-content { flex: 1; }
    .alert-item-title { font-weight: 600; color: #1e293b; margin-bottom: 2px; }
    .alert-item-desc { font-size: .85rem; color: #64748b; }
    
    .badge-active { background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 6px; font-size: .8rem; font-weight: 500; }
    .badge-inactive { background: #f1f5f9; color: #64748b; padding: 4px 10px; border-radius: 6px; font-size: .8rem; font-weight: 500; }
</style>
@endpush

@section('role-content')
<div class="dashboard-header">
    <h1>Welcome back, {{ auth()->user()->name }}</h1>
    <p>Super Admin — you set up scholarships, schedule interviews, make final selections and publish results.</p>
</div>


<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);"><i class="fa-solid fa-award"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['published_scholarships'] ?? 0 }} <span class="text-muted" style="font-size:.9rem">/ {{ $stats['scholarships'] ?? 0 }}</span></div>
            <div class="stat-label">Published Scholarships</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);"><i class="fa-solid fa-file-lines"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['applications'] ?? 0 }}</div>
            <div class="stat-label">Total Applications</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);"><i class="fa-solid fa-hourglass-half"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['pending'] ?? 0 }}</div>
            <div class="stat-label">Pending Review</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);"><i class="fa-solid fa-circle-check"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['approved'] ?? 0 }}</div>
            <div class="stat-label">Approved</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);"><i class="fa-solid fa-circle-xmark"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['rejected'] ?? 0 }}</div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);"><i class="fa-solid fa-user-graduate"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['students'] ?? 0 }}</div>
            <div class="stat-label">Total Students</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);"><i class="fa-solid fa-chalkboard-teacher"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['teachers'] ?? 0 }}</div>
            <div class="stat-label">Panelists</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);"><i class="fa-solid fa-building-columns"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['universities'] ?? 0 }}</div>
            <div class="stat-label">Universities</div>
        </div>
    </div>
</div>

@php($budgetSummary = $budgetSummary ?? ['has_budget' => false, 'academic_year' => null, 'total' => 0, 'utilized' => 0, 'remaining' => 0, 'percentage' => 0, 'allocated' => 0, 'unallocated' => 0])
<div class="section-header">
    <h5>Scholarship Budget Overview @if($budgetSummary['has_budget'])<span class="badge bg-primary rounded-pill ms-1">{{ $budgetSummary['academic_year'] }}</span>@endif</h5>
</div>

@if($budgetSummary['has_budget'])
<div class="stat-grid stat-grid-3">
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #0f766e 0%, #115e59 100%);"><i class="fa-solid fa-wallet"></i></div>
        <div class="stat-content">
            <div class="stat-num">PKR {{ number_format((float) $budgetSummary['total'], 0) }}</div>
            <div class="stat-label">Total Allocated Budget</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #b45309 0%, #92400e 100%);"><i class="fa-solid fa-hand-holding-dollar"></i></div>
        <div class="stat-content">
            <div class="stat-num">PKR {{ number_format((float) $budgetSummary['utilized'], 0) }}</div>
            <div class="stat-label">Utilized Budget</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #0369a1 0%, #075985 100%);"><i class="fa-solid fa-piggy-bank"></i></div>
        <div class="stat-content">
            <div class="stat-num">PKR {{ number_format((float) $budgetSummary['remaining'], 0) }}</div>
            <div class="stat-label">Remaining Budget</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #15803d 0%, #166534 100%);"><i class="fa-solid fa-share-nodes"></i></div>
        <div class="stat-content">
            <div class="stat-num">PKR {{ number_format((float) ($budgetSummary['allocated'] ?? 0), 0) }}</div>
            <div class="stat-label">Allocated to Universities</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #475569 0%, #334155 100%);"><i class="fa-solid fa-scale-balanced"></i></div>
        <div class="stat-content">
            <div class="stat-num">PKR {{ number_format((float) ($budgetSummary['unallocated'] ?? 0), 0) }}</div>
            <div class="stat-label">Unallocated Balance</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);"><i class="fa-solid fa-percent"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ number_format((float) $budgetSummary['percentage'], 2) }}%</div>
            <div class="stat-label">Budget Utilization Percentage</div>
        </div>
    </div>
</div>
<div class="card mb-2">
    <div class="card-body py-3">
        <div class="d-flex justify-content-between small mb-1">
            <span>Budget utilization &mdash; {{ $budgetSummary['academic_year'] }}</span>
            <span>{{ number_format((float) $budgetSummary['percentage'], 2) }}%</span>
        </div>
        <div class="progress" style="height:14px;" role="progressbar" aria-label="Budget utilization" aria-valuenow="{{ min(100, (float) $budgetSummary['percentage']) }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar bg-success" style="width: {{ min(100, (float) $budgetSummary['percentage']) }}%"></div>
        </div>
        <p class="text-muted small mb-0 mt-2">
            Utilized amount is currently PKR 0 because individual scholarship award amounts are not recorded.
            Allocations to universities are distributions of the annual budget, not utilization.
            <a href="{{ route('admin.budgets.index') }}">Manage budgets and allocations</a>
        </p>
    </div>
</div>
@else
<div class="card mb-2">
    <div class="card-body text-center py-4">
        <p class="text-muted mb-2">No scholarship budget has been created yet.</p>
        <a href="{{ route('admin.budgets.create') }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-plus me-1"></i> Create Scholarship Budget</a>
    </div>
</div>
@endif

<div class="section-header">
    <h5>Quick Actions</h5>
</div>
<div class="action-grid">
    <a href="{{ route('admin.scholarships.index') }}" class="action-card text-decoration-none">
        <i class="fa-solid fa-graduation-cap"></i>
        <h6>Manage Scholarships</h6>
    </a>
    <a href="{{ route('admin.applications.index') }}" class="action-card text-decoration-none">
        <i class="fa-solid fa-file-lines"></i>
        <h6>Review<br>Applications</h6>
    </a>
    <a href="{{ route('admin.teachers.index') }}" class="action-card text-decoration-none">
        <i class="fa-solid fa-chalkboard-teacher"></i>
        <h6>Interview<br>Panelists</h6>
    </a>
    <a href="{{ route('admin.panels.index') }}" class="action-card text-decoration-none">
        <i class="fa-solid fa-users-line"></i>
        <h6>Interview<br>Panels</h6>
    </a>
    <a href="{{ route('admin.categories.index') }}" class="action-card text-decoration-none">
        <i class="fa-solid fa-tags"></i>
        <h6>Scholarship<br>Categories</h6>
    </a>
    <a href="{{ route('admin.universities.index') }}" class="action-card text-decoration-none">
        <i class="fa-solid fa-building-columns"></i>
        <h6>Manage<br>Universities</h6>
    </a>
</div>

<div class="section-header">
    <h5>Universities Overview</h5>
</div>
<div class="data-card">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>University</th><th>Status</th><th>Students</th><th>Scholarships</th><th>Applications</th><th>Admins</th></tr></thead>
        <tbody>
        @forelse($universitiesBreakdown ?? [] as $u)
            <tr>
                <td><a href="{{ route('admin.universities.show', $u->id) }}" class="fw-semibold text-decoration-none">{{ $u->name }}</a></td>
                <td><span class="badge-{{ $u->status === 'active' ? 'active' : 'inactive' }}">{{ ucfirst($u->status) }}</span></td>
                <td>{{ $u->student_profiles_count }}</td>
                <td>{{ $u->scholarships_count }}</td>
                <td>{{ $u->applications_count }}</td>
                <td>{{ $u->university_admins_count }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No universities yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

<div class="section-header">
    <h5>Scholarships Closing Soon</h5>
</div>
<div class="data-card">
    <div class="data-card-body">
        @forelse($closingSoon ?? [] as $scholarship)
            <div class="alert-item">
                <div class="alert-item-icon"><i class="fa-solid fa-calendar-days" style="color: #f59e0b; font-size: 1.1rem;"></i></div>
                <div class="alert-item-content">
                    <div class="alert-item-title">{{ $scholarship->name }}</div>
                    <div class="alert-item-desc">Applications close {{ \Illuminate\Support\Carbon::parse($scholarship->application_closing_date)->format('d M Y') }} ({{ now()->diffInDays($scholarship->application_closing_date) }} days left)</div>
                </div>
            </div>
        @empty
            <p class="text-muted mb-0">No published scholarships are closing within the next 14 days.</p>
        @endforelse
    </div>
</div>


<div class="section-header"><h5>Needs Your Attention</h5></div>
<div class="card mb-4">
    <ul class="list-group list-group-flush">
        @foreach($workflow ?? [] as [$label, $count, $url, $icon])
            <li class="list-group-item d-flex justify-content-between align-items-center {{ $count ? '' : 'text-muted' }}">
                <span><i class="fa-solid {{ $icon }} me-2 {{ $count ? 'text-primary' : '' }}"></i>{{ $label }}</span>
                <span class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill {{ $count ? 'bg-warning text-dark' : 'bg-light text-muted border' }}">{{ $count }}</span>
                    @if($count)<a href="{{ $url }}" class="btn btn-sm btn-outline-primary">Open</a>@endif
                </span>
            </li>
        @endforeach
    </ul>
</div>

@endsection
