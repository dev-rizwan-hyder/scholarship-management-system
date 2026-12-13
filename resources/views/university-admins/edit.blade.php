@extends('layouts.admin')
@section('title', 'Edit University Admin | Scholarship System')
@section('page-title', 'Edit University Admin')
@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h4 class="mb-0">Edit University Administrator</h4><a href="{{ route('admin.university-admins.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to University Admins</a></div>
<form method="POST" action="{{ route('admin.university-admins.update', $universityAdmin->id) }}">@csrf @method('PUT') @include('university-admins._form', ['universityAdmin' => $universityAdmin])
<div class="d-flex gap-2 pb-4"><button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Update Administrator</button><a href="{{ route('admin.university-admins.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a></div></form>
@endsection
