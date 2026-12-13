@extends('layouts.admin')
@section('title', 'Scholarships | Scholarship System')
@section('page-title', 'Scholarships')

@push('styles')
<style>
    .filter-card { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 20px; }
    .filter-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; align-items: flex-end; }
    .search-btn { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; border: none; }
    .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
    .table-actions { display: flex; gap: 4px; justify-content: flex-end; }
    .status-badge { font-size: .8rem; padding: 4px 10px; border-radius: 6px; font-weight: 500; }
    .status-draft { background: #f1f5f9; color: #64748b; }
    .status-published { background: #dcfce7; color: #166534; }
    .status-unpublished { background: #fef3c7; color: #92400e; }
    .status-archived { background: #e2e8f0; color: #475569; }
</style>
@endpush

@section('role-content')
@php $routePrefix = $routePrefix ?? 'admin'; @endphp

<div class="page-header">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1>Scholarships</h1>
            <p style="color: #64748b; margin: 0;">Manage and organize all scholarship programs</p>
        </div>
        <div class="action-buttons">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-tags me-1"></i> Categories</a>
            @endif
            <a href="{{ route($routePrefix . '.scholarships.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> New Scholarship</a>
        </div>
    </div>
</div>

<div class="filter-card">
    <form method="GET" action="{{ route($routePrefix . '.scholarships.index') }}" class="filter-row">
        <div class="form-group mb-0">
            <label class="form-label">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Name, code or description" value="{{ request('q') }}">
        </div>
        <div class="form-group mb-0">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select">
                <option value="">All</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group mb-0">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                <option value="unpublished" {{ request('status') === 'unpublished' ? 'selected' : '' }}>Unpublished</option>
                <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
            </select>
        </div>
        <div class="form-group mb-0">
            <label class="form-label">Funding</label>
            <select name="funding_type" class="form-select">
                <option value="">All</option>
                <option value="full" {{ request('funding_type') === 'full' ? 'selected' : '' }}>Full</option>
                <option value="partial" {{ request('funding_type') === 'partial' ? 'selected' : '' }}>Partial</option>
            </select>
        </div>
        @if(auth()->user()->isAdmin())
        <div class="form-group mb-0">
            <label class="form-label">University</label>
            <select name="university_id" class="form-select">
                <option value="">All</option>
                <option value="unassigned" {{ request('university_id') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                @foreach($universities ?? [] as $u)
                    <option value="{{ $u->id }}" {{ (string) request('university_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="form-group mb-0">
            <label class="form-label">Sort</label>
            <select name="sort" class="form-select">
                <option value="">Newest</option>
                <option value="closing" {{ request('sort') === 'closing' ? 'selected' : '' }}>Closing</option>
                <option value="amount_desc" {{ request('sort') === 'amount_desc' ? 'selected' : '' }}>Amount ↓</option>
                <option value="amount_asc" {{ request('sort') === 'amount_asc' ? 'selected' : '' }}>Amount ↑</option>
                <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>Name</option>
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
                    <th>University</th>
                    <th>Amount</th>
                    <th>Funding</th>
                    <th>Seats</th>
                    <th>Closing</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($scholarships as $sch)
                    <tr>
                        <td>
                            <a href="{{ route($routePrefix . '.scholarships.show', $sch->id) }}" class="fw-semibold text-decoration-none" style="color: #1e293b;">{{ $sch->name }}</a>
                            @if($sch->scholarship_code)<div class="small text-muted">{{ $sch->scholarship_code }}</div>@endif
                        </td>
                        <td><span class="badge bg-info">{{ $sch->category?->name ?? '—' }}</span></td>
                        <td>
                            @foreach($sch->universities as $u)
                                <div class="small">{{ $u->name }}</div>
                            @endforeach
                            @if($sch->universities->isEmpty())
                                Unassigned
                            @endif
                            @if($sch->universities->count() > 1)<span class="badge bg-warning-subtle text-warning-emphasis">Shared</span>@endif
                        </td>
                        <td><strong>Rs. {{ $sch->scholarship_amount ? number_format((float) $sch->scholarship_amount) : '—' }}</strong></td>
                        <td>{{ $sch->funding_type ? ucfirst($sch->funding_type) : '—' }}</td>
                        @php
                            $listSeats = auth()->user()->isUniversityAdmin()
                                ? $sch->universities->firstWhere('id', (int) auth()->user()->university_id)?->pivot?->available_seats
                                : $sch->available_seats;
                        @endphp
                        <td><span class="badge bg-primary">{{ $listSeats ?? '∞' }}</span></td>
                        <td>{{ $sch->application_closing_date ? $sch->application_closing_date->format('d M Y') : '—' }}</td>
                        <td><span class="status-badge status-{{ $sch->status }}">{{ ucfirst($sch->status) }}</span></td>
                        <td class="text-end">
                            <div class="table-actions">
                                <a href="{{ route($routePrefix . '.scholarships.show', $sch->id) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                @if(auth()->user()->isUniversityAdmin() && $sch->universities->count() > 1)
                                    <span class="small text-muted" title="Shared scholarships are managed by the Super Admin">Managed centrally</span>
                                @else
                                <a href="{{ route($routePrefix . '.scholarships.edit', $sch->id) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                @if($sch->status !== 'published')
                                    <form method="POST" action="{{ route($routePrefix . '.scholarships.publish', $sch->id) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-success" title="Publish"><i class="fa-solid fa-check"></i></button></form>
                                @else
                                    <form method="POST" action="{{ route($routePrefix . '.scholarships.unpublish', $sch->id) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" title="Unpublish"><i class="fa-solid fa-xmark"></i></button></form>
                                @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <i class="fa-solid fa-award"></i>
                                <h5>No scholarships found</h5>
                                <p>Get started by creating a new scholarship program</p>
                                <a href="{{ route($routePrefix . '.scholarships.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Create Scholarship</a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $scholarships->links() }}</div>

@endsection
