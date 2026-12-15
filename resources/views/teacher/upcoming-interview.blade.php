@extends('layouts.teacher')
@section('title', 'Upcoming Interviews | Scholarship System')
@section('page-title', 'Upcoming Interviews')

@push('styles')
<style>
    .interview-item { background: #fff; border: 0; border-radius: 14px; padding: 20px 22px; margin-bottom: 14px; box-shadow: 0 6px 18px rgba(15,23,42,.06); transition: transform .2s ease, box-shadow .2s ease; color: #0f172a; }
    .interview-item:hover { transform: translateY(-3px); box-shadow: 0 12px 26px rgba(15,23,42,.12); color: #1e40af; }
    .interview-item .time { color: #64748b; font-size: .92rem; }
    .interview-item .chev { color: #94a3b8; }
</style>
@endpush

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-1">Upcoming Interviews</h4>
        <p class="text-muted mb-0">Panels assigned to you, ordered by start time. Select a panel to view its students.</p>
    </div>
    <a href="{{ route('teacher.dashboard') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Dashboard</a>
</div>

@if(($panels ?? collect())->count() > 0)
    @foreach($panels as $p)
        <a href="{{ route('teacher.students.index', ['panel' => $p->id]) }}" class="text-decoration-none">
            <div class="interview-item d-flex justify-content-between align-items-center gap-3">
                <div>
                    <div class="fw-semibold"><i class="fa-solid fa-users me-2 text-primary"></i>{{ $p->panel_name }}</div>
                    <div class="time mt-1"><i class="fa-regular fa-clock me-1"></i>{{ date("h:i A", strtotime($p->panel_start)) }} &ndash; {{ date("h:i A", strtotime($p->panel_end)) }}@if($p->panel_date) &middot; {{ $p->panel_date->format('d M Y') }}@endif</div>
                    @include('partials.panel-place', ['panel' => $p])
                </div>
                <i class="fa-solid fa-chevron-right chev"></i>
            </div>
        </a>
    @endforeach
@else
    <div class="alert alert-info text-center rounded-4 py-4"><i class="fa-regular fa-calendar me-2"></i>No upcoming interviews assigned to you yet.</div>
@endif
@endsection
