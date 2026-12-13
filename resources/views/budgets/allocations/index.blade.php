@extends('layouts.admin')
@section('title', 'Budget Allocations | Scholarship System')
@section('page-title', 'University Allocations')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><i class="fa-solid fa-share-nodes me-1"></i> University Allocations — {{ $budget->academic_year }}</h4>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.budgets.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to Budgets</a>
        <a href="{{ route('admin.budgets.allocations.create', $budget) }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-plus me-1"></i> Allocate University Budget</a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Annual Budget ({{ $budget->academic_year }})</div>
            <div class="fw-bold fs-5">PKR {{ number_format((float) $budget->total_amount, 0) }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Total Allocated</div>
            <div class="fw-bold fs-5">PKR {{ number_format((float) $allocatedTotal, 0) }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Unallocated Balance</div>
            <div class="fw-bold fs-5">PKR {{ number_format((float) $unallocated, 0) }}</div>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>University</th>
                        <th>Allocated Amount</th>
                        <th>Description</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($allocations as $allocation)
                    <tr>
                        <td class="fw-semibold">{{ $allocation->university?->name ?? '—' }}</td>
                        <td>PKR {{ number_format((float) $allocation->allocated_amount, 0) }}</td>
                        <td class="small text-muted">{{ $allocation->description ?: '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.budgets.allocations.edit', [$budget, $allocation]) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fa-solid fa-pen"></i> Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            <i class="fa-solid fa-share-nodes fa-2x mb-2 d-block" style="color:#cbd5e1;"></i>
                            No universities have been allocated a budget for {{ $budget->academic_year }} yet.<br>
                            <a href="{{ route('admin.budgets.allocations.create', $budget) }}" class="btn btn-sm btn-primary rounded-pill mt-2">Allocate University Budget</a>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
