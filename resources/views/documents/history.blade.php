@extends('layouts.app')
@section('title', 'Document History | Scholarship System')
@section('page-title', 'Document History')
@section('content')
<div class="card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="fa-solid fa-clock-rotate-left me-1 text-primary"></i> {{ ucfirst($document->doc_type ?? 'Document') }} — history</h4>
        <a href="{{ route('documents.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Documents</a>
    </div>
    <p class="text-muted small">Student: {{ $document->application?->student?->name ?? '—' }} &middot; Status: {{ ucfirst($document->status ?? 'pending') }} &middot; Current file: {{ $document->file_path }}</p>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>When</th><th>Action</th><th>Actor</th><th>Old file</th><th>New file</th><th>Type</th><th>Reason</th></tr></thead>
            <tbody>
            @forelse($histories as $history)
                <tr>
                    <td class="small">{{ optional($history->created_at)->format('d M Y, H:i') }}</td>
                    <td><span class="badge bg-primary">{{ ucfirst($history->action) }}</span></td>
                    <td>{{ $history->actor?->name ?? 'System' }}</td>
                    <td class="small">{{ $history->old_file_path ?? '—' }}</td>
                    <td class="small">{{ $history->new_file_path ?? '—' }}</td>
                    <td class="small">{{ $history->old_doc_type ?? '—' }} → {{ $history->new_doc_type ?? '—' }}</td>
                    <td class="small">{{ $history->reason ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No history recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
