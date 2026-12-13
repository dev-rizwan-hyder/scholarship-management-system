@extends('layouts.admin')
@section('title', 'Edit University Allocation | Scholarship System')
@section('page-title', 'Edit Allocation')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Edit University Allocation — {{ $budget->academic_year }}</h4>
    <a href="{{ route('admin.budgets.allocations.index', $budget) }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to Allocations</a>
</div>
<form method="POST" action="{{ route('admin.budgets.allocations.update', [$budget, $allocation]) }}">
    @csrf
    @method('PUT')
    @include('budgets.allocations._form')
    <div class="d-flex gap-2 pb-4">
        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Update Allocation</button>
        <a href="{{ route('admin.budgets.allocations.index', $budget) }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
    </div>
</form>
@endsection
