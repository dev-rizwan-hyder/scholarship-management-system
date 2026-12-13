@extends('layouts.admin')
@section('title', 'Scholarship Categories | Scholarship System')
@section('page-title', 'Scholarship Categories')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Scholarship Categories</h4>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-plus me-1"></i> Add Category</a>
</div>

<div class="card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Slug</th><th>Description</th><th>Scholarships</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td class="fw-semibold">{{ $category->name }}</td>
                        <td><code>{{ $category->slug }}</code></td>
                        <td>{{ $category->description ?? '&mdash;' }}</td>
                        <td><span class="badge bg-primary rounded-pill">{{ $category->scholarships_count }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.categories.edit', $category->id) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category->id) }}" class="d-inline" onsubmit="return confirm('Delete this category? Scholarships using it will keep working without a category.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No categories found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $categories->links() }}</div>
@endsection
