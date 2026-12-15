@extends('layouts.teacher')
@section('title', 'Interview Marks | Scholarship System')
@section('page-title', 'Interview Marks')
@section('role-content')
@php
    $rows = $students;
    $completed = $rows->filter(fn ($r) => ($r->assessment['status'] ?? '') === 'Completed')->count();
    $inProgress = $rows->filter(fn ($r) => ($r->assessment['status'] ?? '') === 'In Progress')->count();
    $notStarted = $rows->count() - $completed - $inProgress;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="page-heading mb-1"><i class="fa-solid fa-star me-2 text-primary"></i>Interview Marks</h4>
        <p class="text-muted small mb-0">Students assigned to you for interview. Open a student to enter or review their marks.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <span class="badge bg-secondary rounded-pill px-3 py-2">{{ $notStarted }} not started</span>
        <span class="badge bg-warning text-dark rounded-pill px-3 py-2">{{ $inProgress }} in progress</span>
        <span class="badge bg-success rounded-pill px-3 py-2">{{ $completed }} completed</span>
    </div>
</div>

<div class="card overflow-hidden">
    @if($rows->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th>Scholarship</th>
                        <th>Panel &amp; Location</th>
                        <th>Interview</th>
                        <th>Marks</th>
                        <th>Assessment</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        @php
                            $s = $row->student;
                            $m = $row->assessment['mark'] ?? null;
                            $a = $row->assessment;
                            $panel = $row->resolvedPanel();
                            $application = $s?->applications?->first();
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-semibold">{{ $s?->name }}</div>
                                <div class="small text-muted">{{ $s?->email }}</div>
                            </td>
                            <td>{{ $application?->scholarship?->name ?? '—' }}</td>
                            <td>{{ $panel?->panel_name ?? '—' }}@include('partials.panel-place', ['panel' => $panel])</td>
                            <td>
                                @if($panel?->panel_date)
                                    <div>{{ $panel->panel_date->format('d M Y') }}</div>
                                    @if($panel->panel_start && $panel->panel_end)
                                        <div class="small text-muted">{{ \Carbon\Carbon::parse($panel->panel_start)->format('h:i A') }} - {{ \Carbon\Carbon::parse($panel->panel_end)->format('h:i A') }}</div>
                                    @endif
                                @else
                                    <span class="text-muted">To be confirmed</span>
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $a['total'] ?? 0 }} / {{ $a['max_total'] ?? 300 }}</td>
                            <td>
                                @if($m && $m->isComplete())
                                    <span class="badge bg-success rounded-pill">Completed (3/3)</span>
                                @elseif($m && $m->markedCount() > 0)
                                    <span class="badge bg-warning text-dark rounded-pill">In Progress ({{ $m->markedCount() }}/3)</span>
                                    <div class="small text-muted mt-1">pending Q{{ implode(', Q', $m->pendingQuestions()) }}</div>
                                @else
                                    <span class="badge bg-secondary rounded-pill">Not Started</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($s)
                                    <a href="{{ route('teacher.marks.create', $s) }}" class="btn btn-sm {{ $m && $m->isComplete() ? 'btn-outline-primary' : 'btn-primary' }}" style="white-space: nowrap;">
                                        <i class="fa-solid {{ $m && $m->isComplete() ? 'fa-eye' : 'fa-pen-to-square' }} me-1"></i>{{ $m && $m->isComplete() ? 'Review Marks' : ($m && $m->markedCount() > 0 ? 'Continue Marks' : 'Enter Marks') }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="text-center text-muted py-5">
            <i class="fa-solid fa-user-graduate fa-2x mb-2 d-block"></i>
            No students have been assigned to you for interview yet.
        </div>
    @endif
</div>
@endsection
