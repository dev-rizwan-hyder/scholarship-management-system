@extends('layouts.admin')
@section('title', 'Add Category | Scholarship System')
@section('page-title', 'Add Category')

@section('role-content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Add Category</h4>
    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
</div>
<div class="card p-4">
    <form method="POST" action="{{ route('admin.categories.store') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required maxlength="100" value="{{ old('name') }}">
        </div>
        <div class="mb-3">
            <label class="form-label">Slug (optional)</label>
            <input type="text" name="slug" class="form-control" maxlength="120" value="{{ old('slug') }}" placeholder="Auto-generated from name if blank">
        </div>
        <div class="mb-4">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
        </div>
        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Create Category</button>
    </form>
</div>
@endsection
