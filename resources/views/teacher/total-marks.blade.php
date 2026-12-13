@extends('layouts.teacher')
@section('title', 'Student Marks | Scholarship System')
@section('page-title', 'Student Marks')
@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="page-heading mb-1"><i class="fa-solid fa-star me-2 text-primary"></i>Student Marks</h4>
        <p class="text-muted small mb-0">Interview assessment progress for your assigned students</p>
    </div>
    <a href="{{ route('teacher.dashboard') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard</a>
</div>

<div class="card p-4">
    @if($students->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>#</th><th>Student Name</th><th>Email</th><th>Panel</th><th>Total Entered</th><th>Assessment</th><th>Questions</th><th></th></tr></thead>
                <tbody>
                    @foreach($students as $row)
                        @php $s = $row->student ?? $row; $m = $s?->marks?->first(); $a = $row->assessment ?? null; @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $s?->name }}</td>
                            <td>{{ $s?->email }}</td>
                            <td>{{ method_exists($row, 'resolvedPanel') ? ($row->resolvedPanel()?->panel_name ?? '—') : '—' }}</td>
                            <td>{{ $s?->total ?? $m?->total ?? 0 }} / {{ $a['max_total'] ?? 300 }}</td>
                            <td>
                                @if($m && $m->isComplete())
                                    <span class="badge bg-success rounded-pill">Completed (3/3)</span>
                                @elseif($m && $m->markedCount() > 0)
                                    <span class="badge bg-warning text-dark rounded-pill">In Progress ({{ $m->markedCount() }}/3) — pending Q{{ implode(', Q', $m->pendingQuestions()) }}</span>
                                @else
                                    <span class="badge bg-secondary rounded-pill">Not Started</span>
                                @endif
                            </td>
                            <td>{{ $m ? $m->markedCount() . '/3' : '0/3' }}</td>
                            <td>@if($s)<a href="{{ route('teacher.marks.create', $s) }}" class="btn btn-sm btn-outline-primary">{{ $m && $m->isComplete() ? 'Review' : ($m && $m->markedCount() > 0 ? 'Continue' : 'Enter Marks') }}</a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="alert alert-info text-center mb-0">No students assigned yet.</div>
    @endif
</div>
@endsection
