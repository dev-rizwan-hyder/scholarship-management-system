@extends('layouts.admin')
@section('title', 'Edit Category | Scholarship System')
@section('page-title', 'Edit Category')

@section('role-content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Edit Category</h4>
    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
</div>
<div class="card p-4">
    <form method="POST" action="{{ route('admin.categories.update', $category->id) }}">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required maxlength="100" value="{{ old('name', $category->name) }}">
        </div>
        <div class="mb-3">
            <label class="form-label">Slug (optional)</label>
            <input type="text" name="slug" class="form-control" maxlength="120" value="{{ old('slug', $category->slug) }}">
        </div>
        <div class="mb-4">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3">{{ old('description', $category->description) }}</textarea>
        </div>
        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Update Category</button>
    </form>
</div>
@endsection
