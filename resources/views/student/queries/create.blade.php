@extends('layouts.student')
@section('title', 'Submit a Query | Scholarship System')
@section('page-title', 'Submit a Query')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Submit a Query</h4>
    <a href="{{ route('student.queries.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to My Queries</a>
</div>

<p class="text-muted">Describe your question about scholarships, applications, interviews or anything else. The Super Admin will respond here.</p>

<form method="POST" action="{{ route('student.queries.store') }}">
    @csrf
    <div class="card mb-4">
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label" for="subject">Subject <span class="text-danger">*</span></label>
                <input type="text" name="subject" id="subject" class="form-control" maxlength="150" value="{{ old('subject') }}" placeholder="e.g. Question about my application documents" required>
                @error('subject')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="form-label" for="message">Message <span class="text-danger">*</span></label>
                <textarea name="message" id="message" class="form-control" rows="6" maxlength="5000" placeholder="Write your query in detail..." required>{{ old('message') }}</textarea>
                @error('message')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 pb-4">
        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-paper-plane me-1"></i> Submit Query</button>
        <a href="{{ route('student.queries.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
    </div>
</form>
@endsection
