@extends('layouts.app')
@section('title', '403 | Scholarship System')
@section('page-title', 'Access Denied')
@section('content')
<div class="card p-5 text-center">
    <h1 class="display-4 text-danger">403</h1>
    <h4 class="mb-2">Access Denied</h4>
    <p class="text-muted">You do not have permission to view this page.</p>
    <a href="{{ auth()->check() ? url('/') : route('login') }}" class="btn btn-primary rounded-pill mt-2">Go to home</a>
</div>
@endsection
