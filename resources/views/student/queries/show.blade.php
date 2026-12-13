@extends('layouts.student')
@section('title', 'Query Details | Scholarship System')
@section('page-title', 'Query Details')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">{{ $query->subject }}</h4>
    <a href="{{ route('student.queries.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to My Queries</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="mb-3">
    @if($query->status === 'resolved')
        <span class="badge bg-success">Resolved</span>
    @elseif($query->status === 'replied')
        <span class="badge bg-info text-dark">Replied — awaiting your follow-up</span>
    @else
        <span class="badge bg-warning text-dark">Open — awaiting response</span>
    @endif
    <span class="text-muted small ms-2">Submitted {{ $query->created_at?->format('d M Y, H:i') }}</span>
</div>

<div class="card mb-4">
    <div class="card-body">
        <h6 class="fw-bold mb-3">Conversation</h6>
        @foreach($query->replies as $reply)
            <div class="mb-3 pb-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                <div class="d-flex justify-content-between flex-wrap gap-1">
                    <strong>{{ $reply->sender?->name ?? 'User' }}
                        @if($reply->sender_id === auth()->id())<span class="text-muted fw-normal">(You)</span>@endif
                    </strong>
                    <span class="text-muted small">{{ $reply->created_at?->format('d M Y, H:i') }}</span>
                </div>
                <p class="mb-0 mt-1" style="white-space: pre-wrap;">{{ $reply->message }}</p>
            </div>
        @endforeach
    </div>
</div>

@if($query->status === 'resolved')
    <div class="alert alert-success">This query has been resolved by the Super Admin.</div>
@else
    <div class="card">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Send a follow-up</h6>
            <form method="POST" action="{{ route('student.queries.reply', $query) }}">
                @csrf
                <textarea name="message" class="form-control" rows="4" maxlength="5000" placeholder="Write your follow-up..." required>{{ old('message') }}</textarea>
                @error('message')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                <button type="submit" class="btn btn-primary rounded-pill px-4 mt-3"><i class="fa-solid fa-paper-plane me-1"></i> Send Follow-up</button>
            </form>
        </div>
    </div>
@endif
@endsection
