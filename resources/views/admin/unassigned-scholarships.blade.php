@extends('layouts.admin')
@section('title', 'Unassigned Scholarships | Scholarship System')
@section('page-title', 'Unassigned Scholarships')

@push('styles')
<style>
    .filter-card { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 20px; }
    .filter-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; align-items: flex-end; }
    .search-btn { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; border: none; }
    .status-draft { background: #f1f5f9; color: #64748b; }
    .status-published { background: #dcfce7; color: #166534; }
    .status-unpublished { background: #fef3c7; color: #92400e; }
    .status-archived { background: #e2e8f0; color: #475569; }
</style>
@endpush

@section('role-content')

<div class="page-header">
    <div>
        <h1>Unassigned Scholarships</h1>
        <p style="color: #64748b; margin: 0;">Scholarships not yet assigned to any university. Each must be explicitly assigned - affiliations are never guessed. Only central administrators can assign.</p>
    </div>
</div>

<div class="filter-card">
    <form method="GET" action="{{ route('admin.unassigned-scholarships.index') }}" class="filter-row">
        <div class="form-group mb-0">
            <label class="form-label">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Name or code" value="{{ request('q') }}">
        </div>
        <div class="form-group mb-0">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select">
                <option value="">All categories</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" {{ (string) request('category_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group mb-0">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['draft'=>'Draft','published'=>'Published','unpublished'=>'Unpublished','archived'=>'Archived'] as $v=>$l)
                    <option value="{{ $v }}" {{ request('status') === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn search-btn" style="margin-top: 20px;"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
    </form>
</div>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Scholarship</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Applications</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($scholarships as $sch)
                    <tr>
                        <td>
                            <a href="{{ route('admin.scholarships.show', $sch->id) }}" class="fw-semibold text-decoration-none" style="color: #1e293b;">{{ $sch->name }}</a>
                            @if($sch->scholarship_code)<div class="small text-muted">{{ $sch->scholarship_code }}</div>@endif
                        </td>
                        <td><span class="badge bg-info">{{ $sch->category?->name ?? '—' }}</span></td>
                        <td><strong>Rs. {{ $sch->scholarship_amount ? number_format((float) $sch->scholarship_amount) : '—' }}</strong></td>
                        <td>
                            <div class="fw-semibold">{{ $sch->applications_count }}</div>
                            @if($sch->applications_count > 0)<span class="badge bg-warning text-dark mt-1">Has applications</span>@endif
                        </td>
                        <td><span class="badge status-{{ $sch->status }}">{{ ucfirst($sch->status) }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.unassigned-scholarships.assign-form', $sch->id) }}" class="btn btn-sm btn-primary"><i class="fa-solid fa-building-columns me-1"></i> Assign University</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <i class="fa-solid fa-award"></i>
                                <h5>All scholarships assigned</h5>
                                <p>Every scholarship is now tied to a university</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $scholarships->links() }}
</div>

@endsection
