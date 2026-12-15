@extends('layouts.admin')
@section('title', 'View Panelist | Scholarship System')
@section('page-title', 'Panelist Details')
@section('role-content')
@if (session('msg') === 'assigned')
    <div class="alert alert-success"><i class="fa-solid fa-circle-check me-1"></i> Student successfully assigned</div>
@endif

<div class="card p-4 mb-4 text-center">
    <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-2" style="width:64px;height:64px;font-size:1.6rem;font-weight:700;">{{ strtoupper(substr($teacher->name, 0, 1)) }}</span>
    <h4 class="mb-1"><i class="fa-solid fa-chalkboard-user me-1 text-primary"></i> {{ $teacher->name }}</h4>
    <p class="text-muted mb-3"><strong>Email:</strong> {{ $teacher->email }}</p>
    <a href="{{ route('admin.teachers.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa fa-arrow-left me-1"></i> Back</a>
</div>

<div class="card p-4 mb-4">
    <h5 class="mb-3"><i class="fa fa-users me-1 text-primary"></i> Approved Students</h5>
    @if($approvedStudents->count() > 0)
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Action</th></tr></thead>
                <tbody>
                @foreach($approvedStudents as $i => $s)
                    <tr>
                        <td>{{ $i + 1 }}</td><td>{{ $s->name }}</td><td>{{ $s->email }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.teachers.assign-student', $teacher->id) }}" style="display:inline;">
                                @csrf
                                <input type="hidden" name="teacher_id" value="{{ $teacher->id }}">
                                <input type="hidden" name="student_id" value="{{ $s->id }}">
                                <button type="submit" class="btn btn-success btn-sm rounded-pill"><i class="fa fa-user-plus me-1"></i> Assign</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-muted mb-0">No approved students available.</p>
    @endif
</div>

<div class="card p-4">
    <h5 class="mb-3"><i class="fa fa-check-circle me-1 text-success"></i> Assigned Students</h5>
    @if($assignedStudents->count() > 0)
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead><tr><th>#</th><th>Name</th><th>Email</th></tr></thead>
                <tbody>
                @foreach($assignedStudents as $i => $a)
                    <tr><td>{{ $i + 1 }}</td><td>{{ $a->student?->name }}</td><td>{{ $a->student?->email }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-muted mb-0">No students assigned yet.</p>
    @endif
</div>
@endsection
