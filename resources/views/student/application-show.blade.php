@extends('layouts.student')
@section('title', 'My Application | Scholarship System')
@section('page-title', 'My Application')
@section('role-content')
<div class="card p-4">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h4 class="mb-1">{{ $application->scholarship?->name }}</h4>
            <p class="mb-0">Status:
                @if($application->status === 'Pending') <span class="badge bg-warning text-dark">Pending</span>
                @elseif($application->status === 'Approved') <span class="badge bg-success">Approved</span> <span class="text-muted small">(eligible for interview and merit ranking — not yet a scholarship award)</span>
                @elseif($application->status === 'Rejected') <span class="badge bg-danger">Rejected</span>
                @else <span class="badge bg-secondary">{{ $application->status }}</span>
                @endif
            </p>
            @if($application->status === 'Rejected' && $application->rejection_reason)
                <p class="text-danger small mt-1 mb-0"><strong>Rejection reason:</strong> {{ $application->rejection_reason }}</p>
            @endif
        </div>
        @if(in_array($application->status, ['Pending', 'Approved']))
            <form method="POST" action="{{ route('student.applications.withdraw', $application) }}" onsubmit="return confirm('Withdraw this application? This cannot be undone.')">
                @csrf
                <button type="submit" class="btn btn-outline-danger rounded-pill">Withdraw application</button>
            </form>
        @endif
    </div>

    @isset($progress)
        <h5 class="mt-3">Progress</h5>
        <div class="alert alert-{{ $progress['headline']['tone'] }} small"><i class="fa-solid {{ $progress['headline']['icon'] }} me-1"></i> {{ $progress['headline']['text'] }}</div>
        @include('student.partials.progress', ['progress' => $progress])
    @endisset

    <h5 class="mt-3">Required documents</h5>
    @forelse($checklist as $row)
        <div class="border rounded-3 p-3 mb-2 d-flex justify-content-between align-items-center gap-2">
            <span class="fw-semibold">{{ ucfirst(str_replace('_', ' ', $row['type'])) }}</span>
            <span class="d-flex align-items-center gap-2">
                @if($row['state'] === 'Verified') <span class="badge bg-success">Verified</span>
                @elseif($row['state'] === 'Rejected') <span class="badge bg-danger">Rejected</span>
                @elseif($row['state'] === 'Uploaded') <span class="badge bg-warning text-dark">Uploaded — pending verification</span>
                @else <span class="badge bg-secondary">Missing</span>
                @endif
                @if($row['document'])
                    <a href="{{ route('documents.download', $row['document']) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill">Download</a>
                @endif
            </span>
        </div>
        @if($row['state'] === 'Rejected' && $row['document']?->rejection_reason)
            <p class="text-danger small ms-1">Reason: {{ $row['document']->rejection_reason }}</p>
        @endif
    @empty
        <div class="alert alert-info mb-0">This scholarship does not require any documents.</div>
    @endforelse

    <h5 class="mt-4">Uploaded documents</h5>
    @forelse($application->documents as $document)
        <div class="border rounded-3 p-2 mb-2 d-flex justify-content-between align-items-center">
            <span>{{ ucfirst($document->doc_type ?? 'Document') }} <small class="text-muted">({{ ucfirst($document->status ?? 'pending') }})</small></span>
            <span>
                <a href="{{ route('documents.download', $document) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill">Download</a>
                <a href="{{ route('documents.history', $document) }}" class="btn btn-sm btn-outline-secondary rounded-pill">History</a>
            </span>
        </div>
    @empty
        <div class="alert alert-info mb-0">No documents uploaded yet.</div>
    @endforelse

    <a href="{{ route('student.dashboard') }}" class="btn btn-outline-secondary rounded-pill mt-3"><i class="fa-solid fa-arrow-left me-1"></i> Back to dashboard</a>
</div>
@endsection
