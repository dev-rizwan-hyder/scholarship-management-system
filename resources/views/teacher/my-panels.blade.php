@extends('layouts.teacher')
@section('title', 'Assigned Panels | Scholarship System')
@section('page-title', 'Assigned Panels')
@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="page-heading mb-1"><i class="fa-solid fa-chalkboard-user me-2 text-primary"></i>Assigned Panels</h4>
        <p class="text-muted small mb-0">Your interview panels and student counts</p>
    </div>
    <a href="{{ route('teacher.dashboard') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
</div>

@if ($panels->count() > 0)
    <div class="row g-3">
    @foreach ($panels as $panel)
        <div class="col-lg-6">
            <a href="{{ route('teacher.students.index', ['panel' => $panel->id]) }}" class="text-decoration-none">
                <div class="card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="text-dark mb-1"><i class="fa-solid fa-users me-1 text-primary"></i> {{ $panel->panel_name }}</h5>
                            <p class="text-muted small mb-0"><i class="fa-regular fa-clock me-1"></i>{{ date("h:i A", strtotime($panel->panel_start)) }} – {{ date("h:i A", strtotime($panel->panel_end)) }}{{ $panel->panel_date ? ' · ' . $panel->panel_date->format('d M Y') : '' }}</p>
                            @include('partials.panel-place', ['panel' => $panel])
                        </div>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2"><i class="fa-solid fa-user-graduate me-1"></i>{{ $panel->students_count ?? 0 }} Students</span>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
    </div>
@else
    <div class="alert alert-info text-center">No panels assigned yet.</div>
@endif
@endsection
