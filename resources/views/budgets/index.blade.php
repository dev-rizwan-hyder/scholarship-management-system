@extends('layouts.admin')
@section('title', 'Scholarship Budgets | Scholarship System')
@section('page-title', 'Budget Management')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><i class="fa-solid fa-wallet me-1"></i> Scholarship Budgets</h4>
    <a href="{{ route('admin.budgets.create') }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-plus me-1"></i> Add Budget</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Academic Year</th>
                        <th>Total Budget</th>
                        <th>Allocated to Universities</th>
                        <th>Unallocated</th>
                        <th>Utilized</th>
                        <th>Remaining Budget</th>
                        <th>Utilization</th>
                        <th>Description</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($budgets as $budget)
                    <tr>
                        <td class="fw-semibold">{{ $budget->academic_year }}</td>
                        <td>PKR {{ number_format((float) $budget->figures['total'], 0) }}</td>
                        <td>PKR {{ number_format((float) ($budget->figures['allocated'] ?? 0), 0) }}</td>
                        <td>PKR {{ number_format((float) ($budget->figures['unallocated'] ?? 0), 0) }}</td>
                        <td>PKR {{ number_format((float) $budget->figures['utilized'], 0) }}</td>
                        <td>PKR {{ number_format((float) $budget->figures['remaining'], 0) }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress" style="width:110px;height:8px;" role="progressbar" aria-valuenow="{{ min(100, $budget->figures['percentage']) }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar bg-success" style="width: {{ min(100, $budget->figures['percentage']) }}%"></div>
                                </div>
                                <span class="small">{{ number_format((float) $budget->figures['percentage'], 2) }}%</span>
                            </div>
                        </td>
                        <td class="small text-muted">{{ $budget->description ?: '—' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.budgets.allocations.index', $budget) }}" class="btn btn-sm btn-outline-success" title="University allocations"><i class="fa-solid fa-share-nodes"></i> Allocations</a>
                            <a href="{{ route('admin.budgets.edit', $budget) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fa-solid fa-pen"></i> Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            <i class="fa-solid fa-wallet fa-2x mb-2 d-block" style="color:#cbd5e1;"></i>
                            No scholarship budgets have been created yet.<br>
                            <a href="{{ route('admin.budgets.create') }}" class="btn btn-sm btn-primary rounded-pill mt-2">Create the first budget</a>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<p class="text-muted small mt-2">
    Utilized amount is currently PKR 0 because individual scholarship award amounts are not recorded.
    University allocations above are distributions of the annual budget, not utilization.
</p>
@endsection
