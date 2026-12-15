@extends('layouts.admin')
@section('title', 'Interview Monitoring | Scholarship System')
@section('page-title', 'Interview Monitoring')
@section('role-content')
<div class="mb-3">
    <h4 class="mb-1"><i class="fa-solid fa-calendar-check me-1 text-primary"></i> Interview Monitoring</h4>
    <p class="text-muted small mb-0">
        Approved applicants of {{ $university?->name ?? 'your university' }} and the progress of their interviews.
        This page is read-only: the Super Admin assigns panels, panelists and schedules; assigned teachers enter the marks.
    </p>
</div>

<div class="row g-2 mb-3">
    @foreach($states as $key => $label)
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('university_admin.interviews.index', array_merge(request()->except(['state', 'page']), ['state' => $key])) }}" class="card p-3 text-decoration-none h-100 {{ request('state') === $key ? 'border-primary' : '' }}">
                <div class="fs-4 fw-bold text-dark">{{ $counts[$key] ?? 0 }}</div>
                <div class="small text-muted">{{ $label }}</div>
            </a>
        </div>
    @endforeach
</div>

<div class="card p-3 mb-3">
    <form method="GET" action="{{ route('university_admin.interviews.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small mb-1">Search student</label><input type="text" name="q" class="form-control" placeholder="Name or email" value="{{ request('q') }}"></div>
        <div class="col-md-3"><label class="form-label small mb-1">Scholarship</label>
            <select name="scholarship_id" class="form-select"><option value="">All scholarships</option>
                @foreach($scholarships as $s)<option value="{{ $s->id }}" @selected((string) request('scholarship_id') === (string) $s->id)>{{ $s->name }}</option>@endforeach
            </select></div>
        <div class="col-md-3"><label class="form-label small mb-1">Interview status</label>
            <select name="state" class="form-select"><option value="">All statuses</option>
                @foreach($states as $key => $label)<option value="{{ $key }}" @selected(request('state') === $key)>{{ $label }}</option>@endforeach
            </select></div>
        <div class="col-md-2 d-flex gap-1"><button class="btn btn-primary flex-grow-1"><i class="fa-solid fa-filter me-1"></i> Filter</button><a href="{{ route('university_admin.interviews.index') }}" class="btn btn-outline-secondary">Clear</a></div>
    </form>
</div>

<div class="card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th>Student</th><th>Scholarship</th><th>Panel</th><th>Panelist</th><th>Date &amp; Time</th><th>Interview Status</th><th>Assessments</th>
            </tr></thead>
            <tbody>
            @forelse($rows as $row)
                @php $app = $row['application']; $iv = $row['interview']; $first = $iv['assignments']->first(); @endphp
                <tr>
                    <td><div class="fw-semibold">{{ $app->student?->name }}</div><div class="small text-muted">{{ $app->student?->email }}</div></td>
                    <td>{{ $app->scholarship?->name }}</td>
                    <td>{{ $first['panel_name'] ?? '—' }}@include('partials.panel-place', ['panel' => null, 'location' => $first['location'] ?? null, 'university' => $first['university'] ?? null])</td>
                    <td>{{ $iv['assignments']->pluck('teacher_name')->filter()->join(', ') ?: '—' }}</td>
                    <td>@if($first && $first['date']){{ $first['date'] }}<div class="small text-muted">{{ $first['time'] ?? '' }}</div>@else<span class="text-muted">Not scheduled</span>@endif</td>
                    <td><span class="badge bg-{{ $iv['badge'] }}">{{ $iv['label'] }}</span></td>
                    <td class="small">
                        @if($iv['expected_assessors'] > 0)
                            {{ $iv['complete_assessors'] }}/{{ $iv['expected_assessors'] }} complete
                        @else
                            —
                        @endif
                        @if($iv['overall_percentage'] !== null)<div class="text-muted">Interview score: {{ number_format($iv['overall_percentage'], 2) }}%</div>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No approved applications match these filters. Applications appear here after they are approved.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
