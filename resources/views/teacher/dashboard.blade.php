@extends('layouts.teacher')
@section('title', 'Panelist Dashboard | Scholarship System')
@section('page-title', 'Panelist Dashboard')

@push('styles')
<style>
    .dashboard-header { margin-bottom: 32px; }
    .dashboard-header h1 { font-size: 1.8rem; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
    .dashboard-header p { color: #64748b; font-size: .95rem; }
    
    .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 32px; }
    .stat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); display: flex; align-items: flex-start; gap: 16px; }
    .stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08); border-color: #cbd5e1; cursor: pointer; }
    .stat-icon { width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #fff; flex-shrink: 0; }
    .stat-content { flex: 1; }
    .stat-num { font-size: 1.75rem; font-weight: 700; color: #1e293b; line-height: 1.2; margin-bottom: 2px; }
    .stat-label { color: #64748b; font-size: .85rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
    
    .action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 32px; }
    .action-card { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; text-decoration: none !important; color: #1e293b; transition: all 0.3s ease; }
    .action-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08); border-color: #60a5fa; background: linear-gradient(135deg, #fff 0%, #eff6ff 100%); }
    .action-card i { font-size: 1.8rem; margin-bottom: 12px; color: #3b82f6; display: block; }
    .action-card h6 { font-weight: 600; font-size: .95rem; color: #1e293b; margin-bottom: 4px; }
    .action-card p { font-size: .85rem; color: #64748b; margin: 0; }
    
    .section-header { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; margin-top: 32px; }
    .section-header h5 { font-size: 1.1rem; font-weight: 700; color: #1e293b; margin: 0; }
    .section-header::before { content: ''; width: 4px; height: 20px; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); border-radius: 2px; }
</style>
@endpush

@section('role-content')
<div class="dashboard-header">
    <h1>Welcome, {{ auth()->user()->name }}</h1>
    <p>Interview the students assigned to you and record their assessment marks. Students, schedules and panels are assigned by the Super Admin.</p>
</div>

@if(($stats['incomplete_assessments'] ?? 0) > 0)
    <div class="alert alert-warning d-flex align-items-center gap-2"><i class="fa-solid fa-list-check"></i>
        <div><strong>Your next step:</strong> {{ $stats['incomplete_assessments'] }} assigned student(s) still need complete interview marks. Use <em>Enter Marks</em> in the table below.</div></div>
@elseif(($stats['assigned_students'] ?? 0) > 0)
    <div class="alert alert-success d-flex align-items-center gap-2"><i class="fa-solid fa-circle-check"></i>
        <div>All of your assigned interview assessments are complete. No action is needed right now.</div></div>
@endif

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);"><i class="fa-solid fa-user-graduate"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['assigned_students'] ?? 0 }}</div>
            <div class="stat-label">Assigned Students</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);"><i class="fa-solid fa-hourglass-half"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['incomplete_assessments'] ?? 0 }}</div>
            <div class="stat-label">Assessments Pending</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);"><i class="fa-solid fa-clipboard-check"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['completed_assessments'] ?? 0 }}</div>
            <div class="stat-label">Assessments Completed</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);"><i class="fa-regular fa-calendar-check"></i></div>
        <div class="stat-content">
            <div class="stat-num">{{ $stats['upcoming_panels'] ?? 0 }}</div>
            <div class="stat-label">My Upcoming Panels</div>
        </div>
    </div>
</div>

<div class="section-header">
    <h5>Assigned Interview Students</h5>
</div>

@if(($assignedInterviewStudents ?? collect())->count() > 0)
    <div class="card overflow-hidden" style="margin-bottom: 32px;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="font-weight: 600;">Student</th>
                        <th style="font-weight: 600;">Panel</th>
                        <th style="font-weight: 600;">Interview Date</th>
                        <th style="font-weight: 600;">Interview Time</th>
                        <th style="font-weight: 600;">Assessment</th>
                        <th style="font-weight: 600;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($assignedInterviewStudents as $assignment)
                        @php $panel = $assignment->resolvedPanel(); @endphp
                        <tr>
                            <td>{{ $assignment->student?->name }}</td>
                            <td>{{ $panel?->panel_name ?? '—' }}@include('partials.panel-place', ['panel' => $panel])</td>
                            <td>{{ $panel?->panel_date ? $panel->panel_date->format('d M Y') : 'Schedule to be confirmed' }}</td>
                            <td>{{ $panel && $panel->panel_start && $panel->panel_end ? \Carbon\Carbon::parse($panel->panel_start)->format('h:i A') . ' - ' . \Carbon\Carbon::parse($panel->panel_end)->format('h:i A') : '—' }}</td>
                            @php $mk = $assignment->my_mark; $marked = $mk ? $mk->markedCount() : 0; @endphp
                            <td>
                                @if($mk && $mk->isComplete())<span class="badge bg-success">Completed</span>
                                @elseif($marked > 0)<span class="badge bg-warning text-dark">In Progress ({{ $marked }}/3)</span>
                                @else<span class="badge bg-secondary">Not Started</span>@endif
                            </td>
                            <td>@if($assignment->student)<a href="{{ route('teacher.marks.create', $assignment->student) }}" class="btn btn-sm {{ $mk && $mk->isComplete() ? 'btn-outline-primary' : 'btn-primary' }}">{{ $mk && $mk->isComplete() ? 'Review Marks' : ($marked > 0 ? 'Continue' : 'Enter Marks') }}</a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="card p-4 text-center" style="margin-bottom: 32px;">
        <p class="text-muted mb-0">No students are assigned to you for interview yet.</p>
    </div>
@endif

<div class="section-header">
    <h5>Quick Actions</h5>
</div>
<div class="action-grid">
    <a href="{{ route('teacher.panels.index') }}" class="action-card">
        <i class="fa-solid fa-users-line"></i>
        <h6>My Panels</h6>
        <p>View all your assigned interview panels</p>
    </a>
    <a href="{{ route('teacher.marks.index') }}" class="action-card">
        <i class="fa-solid fa-pen-to-square"></i>
        <h6>Enter Marks</h6>
        <p>Evaluate and score your students</p>
    </a>
    <a href="{{ route('teacher.total-marks') }}" class="action-card">
        <i class="fa-solid fa-chart-simple"></i>
        <h6>Assessment Summary</h6>
        <p>View all your assessments progress</p>
    </a>
    <a href="{{ route('teacher.upcoming-interviews') }}" class="action-card">
        <i class="fa-regular fa-calendar-check"></i>
        <h6>Interview Schedule</h6>
        <p>Your upcoming interview assignments</p>
    </a>
</div>

@endsection
