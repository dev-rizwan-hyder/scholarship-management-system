@extends('layouts.admin')
@section('title', 'Edit Scholarship Budget | Scholarship System')
@section('page-title', 'Edit Budget')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Edit Scholarship Budget</h4>
    <a href="{{ route('admin.budgets.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to Budgets</a>
</div>
<form method="POST" action="{{ route('admin.budgets.update', $budget) }}">
    @csrf
    @method('PUT')
    @include('budgets._form')
    <div class="d-flex gap-2 pb-4">
        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Update Budget</button>
        <a href="{{ route('admin.budgets.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
    </div>
</form>
@endsection
