@extends('layouts.app')
@section('title', 'Documents | Scholarship System')
@section('page-title', 'Documents')
@section('content')
<div class="card p-4">
    <h4 class="mb-1"><i class="fa-solid fa-folder-open me-1 text-primary"></i> Documents</h4>
    <p class="text-muted small">Uploaded application documents and their verification status. Files are stored privately and only served to authorised users.</p>

    <form method="GET" action="{{ route('documents.index') }}" class="row g-2 align-items-end mb-3">
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach($statuses as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Document type</label>
            <input type="text" name="doc_type" class="form-control" value="{{ request('doc_type') }}" placeholder="e.g. payslip">
        </div>
        <div class="col-md-4">
            <label class="form-label small mb-1">Search student</label>
            <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Name or email">
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Student</th><th>Scholarship</th><th>Type</th><th>Status</th><th>Reviewed</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($documents as $document)
                <tr>
                    <td>{{ $document->application?->student?->name ?? '—' }}</td>
                    <td>{{ $document->application?->scholarship?->name ?? '—' }}</td>
                    <td>{{ ucfirst($document->doc_type ?? 'Document') }}</td>
                    <td>
                        <span class="badge {{ $document->status === 'verified' ? 'bg-success' : ($document->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($document->status ?? 'pending') }}</span>
                        @if($document->status === 'rejected' && $document->rejection_reason)
                            <div class="small text-danger mt-1">{{ $document->rejection_reason }}</div>
                        @endif
                    </td>
                    <td class="small">
                        @if($document->reviewer)
                            {{ $document->reviewer->name }}<br><span class="text-muted">{{ optional($document->reviewed_at)->format('d M Y, H:i') }}</span>
                        @else — @endif
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <a href="{{ route('documents.download', $document) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill"><i class="fa-solid fa-download me-1"></i>Download</a>
                            <a href="{{ route('documents.history', $document) }}" class="btn btn-sm btn-outline-secondary rounded-pill">History</a>
                            @if($canVerify)
                                @if($document->status !== 'verified')
                                    <form method="POST" action="{{ route('documents.verify', $document) }}">@csrf<button class="btn btn-sm btn-success rounded-pill">Verify</button></form>
                                @endif
                                <form method="POST" action="{{ route('documents.reject', $document) }}" class="d-flex gap-1">
                                    @csrf
                                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="Rejection reason" required style="max-width:150px">
                                    <button class="btn btn-sm btn-danger rounded-pill">Reject</button>
                                </form>
                            @endif
                            @if($isStudent || $canVerify)
                                <form method="POST" action="{{ route('documents.replace', $document) }}" enctype="multipart/form-data" class="d-flex gap-1">
                                    @csrf
                                    <input type="file" name="file" class="form-control form-control-sm" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" style="max-width:170px">
                                    <button class="btn btn-sm btn-outline-dark rounded-pill">Replace</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No documents found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $documents->links() }}</div>
</div>
@endsection
