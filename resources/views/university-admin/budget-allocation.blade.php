@extends('layouts.admin')
@section('title', 'Budget Allocation | Scholarship System')
@section('page-title', 'Budget Allocation')

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><i class="fa-solid fa-wallet me-1"></i> Budget Allocation</h4>
</div>

<p class="text-muted">Scholarship budget allocated to <strong>{{ $university?->name ?? 'your university' }}</strong> by the central administration. This view is read-only.</p>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Academic Year</th>
                        <th>Allocated Amount</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($allocations as $allocation)
                    <tr>
                        <td class="fw-semibold">{{ $allocation->budget?->academic_year ?? '—' }}</td>
                        <td>PKR {{ number_format((float) $allocation->allocated_amount, 0) }}</td>
                        <td class="small text-muted">{{ $allocation->description ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center text-muted py-4">
                            <i class="fa-solid fa-wallet fa-2x mb-2 d-block" style="color:#cbd5e1;"></i>
                            No budget has been allocated to your university yet.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
