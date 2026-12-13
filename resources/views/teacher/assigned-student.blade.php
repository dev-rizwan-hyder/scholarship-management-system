@extends('layouts.teacher')
@section('title', 'Assigned Students | Scholarship System')
@section('page-title', 'Assigned Students')
@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="page-heading mb-1"><i class="fa-solid fa-user-graduate me-2 text-primary"></i>Assigned Students</h4>
        <p class="text-muted small mb-0">Click on a student to enter marks</p>
    </div>
    <a href="{{ route('teacher.panels.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
</div>

@if ($students->count() > 0)
    <div class="card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>#</th><th>Student Name</th><th>Email</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @foreach($students as $s)
                        <tr onclick="window.location='{{ route("teacher.marks.create", ["student" => $s->id]) }}'" style="cursor:pointer;">
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $s->name }}</td>
                            <td>{{ $s->email }}</td>
                            <td class="text-end"><a href="{{ route("teacher.marks.create", ["student" => $s->id]) }}" class="btn btn-sm btn-outline-primary rounded-pill"><i class="fa-solid fa-pen me-1"></i>Enter Marks</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="alert alert-info text-center"><i class="fa-solid fa-user-slash me-1"></i> No students assigned yet.</div>
@endif
@endsection
