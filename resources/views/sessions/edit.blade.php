@extends('layouts.admin')
@section('title', 'Edit Academic Session | Scholarship System')
@section('page-title', 'Edit Academic Session')
@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h4 class="mb-0">Edit Academic Session</h4><a href="{{ route($routePrefix . '.sessions.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to Sessions</a></div>
<form method="POST" action="{{ route($routePrefix . '.sessions.update', $session->id) }}">@csrf @method('PUT') @include('sessions._form', ['session' => $session])
<div class="d-flex gap-2 pb-4"><button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Update Session</button><a href="{{ route($routePrefix . '.sessions.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a></div></form>
@endsection
