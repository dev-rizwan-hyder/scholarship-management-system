@extends('layouts.app')
@section('title', '404 | Scholarship System')
@section('page-title', 'Page Not Found')
@section('content')
<div class="card p-5 text-center">
    <h1 class="display-4 text-warning">404</h1>
    <h4 class="mb-2">Page Not Found</h4>
    <p class="text-muted">The page or record you are looking for could not be found.</p>
    <a href="{{ auth()->check() ? url('/') : route('login') }}" class="btn btn-primary rounded-pill mt-2">Go to home</a>
</div>
@endsection
