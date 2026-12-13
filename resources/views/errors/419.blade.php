@extends('layouts.app')
@section('title', '419 | Scholarship System')
@section('page-title', 'Session Expired')
@section('content')
<div class="card p-5 text-center">
    <h1 class="display-4 text-warning">419</h1>
    <h4 class="mb-2">Page Expired</h4>
    <p class="text-muted">Your session has expired. Please go back and try again.</p>
    <a href="{{ url()->previous() }}" class="btn btn-primary rounded-pill mt-2">Go back</a>
</div>
@endsection
