@extends('layouts.admin')
@section('title', 'Create University | Scholarship System')
@section('page-title', 'Create University')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Create University</h4>
    <a href="{{ route('admin.universities.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to Universities</a>
</div>
<form method="POST" action="{{ route('admin.universities.store') }}" enctype="multipart/form-data">
    @csrf
    @include('universities._form')
    <div class="d-flex gap-2 pb-4">
        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Create University</button>
        <a href="{{ route('admin.universities.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
    </div>
</form>
@endsection
