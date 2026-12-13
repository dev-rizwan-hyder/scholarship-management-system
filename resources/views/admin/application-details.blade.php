@extends('layouts.admin')
@section('title', 'Application Details | Scholarship System')
@section('page-title', 'Application Details')
@section('role-content')
<div class="mb-3">
    <a href="{{ route(($routePrefix ?? 'admin') . '.applications.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
</div>

<div class="card p-4">
    <h4 class="page-heading mb-1">Student Application Details</h4>
    <p class="text-muted small mb-4">Review the student, scholarship and uploaded documents, then approve or reject.</p>

    <div class="row g-4">
        <div class="col-md-4">
            <h6 class="text-primary"><i class="fa-solid fa-user me-1"></i> Student Info</h6>
            <dl class="row small mb-0">
                <dt class="col-5">Name</dt><dd class="col-7">{{ $application->student->name }}</dd>
                <dt class="col-5">Email</dt><dd class="col-7">{{ $application->student->email }}</dd>
                <dt class="col-5">Age</dt><dd class="col-7">{{ $application->student->studentProfile->age ?? 'N/A' }}</dd>
                <dt class="col-5">Semester</dt><dd class="col-7">{{ $application->student->studentProfile->semester ?? 'N/A' }}</dd>
            </dl>
        </div>
        <div class="col-md-4">
            <h6 class="text-success"><i class="fa-solid fa-book me-1"></i> Academic Info</h6>
            <dl class="row small mb-0">
                <dt class="col-5">CGPA</dt><dd class="col-7">{{ $application->student->studentProfile->cgpa ?? 'N/A' }}</dd>
                <dt class="col-5">Father Income</dt><dd class="col-7">Rs. {{ number_format($application->student->studentProfile->father_income ?? 0) }}</dd>
            </dl>
        </div>
        <div class="col-md-4">
            <h6 class="text-warning"><i class="fa-solid fa-graduation-cap me-1"></i> Scholarship</h6>
            <dl class="row small mb-0">
                <dt class="col-5">Name</dt><dd class="col-7">{{ $application->scholarship->name }}</dd>
                <dt class="col-5">Status</dt>
                <dd class="col-7">
                    @if($application->status == "Approved") <span class="badge bg-success rounded-pill px-3 py-2">{{ $application->status }}</span>
                    @elseif($application->status == "Rejected") <span class="badge bg-danger rounded-pill px-3 py-2">{{ $application->status }}</span>
                    @elseif($application->status == "Withdrawn") <span class="badge bg-secondary rounded-pill px-3 py-2">{{ $application->status }}</span>
                    @else <span class="badge bg-warning text-dark rounded-pill px-3 py-2">{{ $application->status }}</span>
                    @endif
                </dd>
            </dl>
        </div>
    </div>

    <hr>
    <h6><i class="fa-solid fa-file-lines me-1 text-primary"></i> Uploaded Documents</h6>
    @if(!empty($application->documents) && $application->documents->count())
        <div class="list-group list-group-flush">
        @foreach($application->documents as $doc)
            <div class="list-group-item px-0 d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('documents.download', $doc) }}" target="_blank" class="fw-semibold text-decoration-none">
                    <i class="fa-solid fa-file-lines me-1"></i>{{ ucfirst($doc->doc_type) }}
                </a>
                <span class="badge {{ ($doc->status ?? 'pending') === 'verified' ? 'bg-success' : (($doc->status ?? '') === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }} rounded-pill">{{ ucfirst($doc->status ?? 'pending') }}</span>
                @if(($doc->status ?? '') === 'rejected' && $doc->rejection_reason)<span class="small text-danger">{{ $doc->rejection_reason }}</span>@endif
                <a href="{{ route('documents.history', $doc) }}" class="small">History</a>
                <span class="ms-auto d-inline-flex flex-wrap gap-2 align-items-center">
                    @if(($doc->status ?? 'pending') !== 'verified')
                        <form method="POST" action="{{ route('documents.verify', $doc) }}">@csrf<button type="submit" class="btn btn-sm btn-success rounded-pill">Verify</button></form>
                    @endif
                    <form method="POST" action="{{ route('documents.reject', $doc) }}" class="d-inline-flex gap-1 align-items-center">
                        @csrf
                        <input type="text" name="reason" required placeholder="Rejection reason" class="form-control form-control-sm" style="width:170px">
                        <button type="submit" class="btn btn-sm btn-danger rounded-pill">Reject</button>
                    </form>
                </span>
            </div>
        @endforeach
        </div>
    @else
        <span class="text-muted">No documents uploaded</span>
    @endif

    <hr>
    <h6>Actions</h6>
    @if($application->status !== 'Withdrawn')
        <div class="d-flex flex-wrap gap-3 align-items-start">
            <form method="POST" action="{{ route(($routePrefix ?? 'admin') . '.applications.update', $application->id) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="Approved">
                <button type="submit" class="btn btn-success rounded-pill px-4"><i class="fa-solid fa-check me-1"></i> Approve</button>
            </form>
            <form method="POST" action="{{ route(($routePrefix ?? 'admin') . '.applications.update', $application->id) }}" class="d-inline-flex gap-2 align-items-center">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="Rejected">
                <input type="text" name="rejection_reason" required maxlength="500" placeholder="Rejection reason (required)" style="width:280px" class="form-control @error('rejection_reason') is-invalid @enderror" value="{{ old('rejection_reason') }}">
                <button type="submit" class="btn btn-danger rounded-pill px-4"><i class="fa-solid fa-xmark me-1"></i> Reject</button>
            </form>
        </div>
        @error('rejection_reason')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
    @else
        <p class="text-muted small mb-0">This application was withdrawn by the student and can no longer be reviewed.</p>
    @endif
</div>
@endsection
