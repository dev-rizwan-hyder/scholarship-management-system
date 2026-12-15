@extends('layouts.admin')
@section('title', 'All Panels | Scholarship System')
@section('page-title', 'Panels')

@push('styles')
<style>
    .filter-card { background: linear-gradient(135deg, #fff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 20px; }
    .filter-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; align-items: flex-end; }
    .search-btn { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; border: none; }
    .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
    .table-actions { display: flex; gap: 4px; justify-content: flex-end; }
</style>
@endpush

@section('role-content')

<div class="page-header">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1>Interview Panels</h1>
            <p style="color: #64748b; margin: 0;">Manage and schedule interview panels</p>
        </div>
        <div class="action-buttons">
            <a href="{{ route('admin.panels.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Create Panel</a>
        </div>
    </div>
</div>

<div class="filter-card">
    <form method="GET" action="{{ route('admin.panels.index') }}" class="filter-row">
        <div class="form-group mb-0">
            <label class="form-label">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Panel name" value="{{ request('q') }}">
        </div>
        <button type="submit" class="btn search-btn" style="margin-top: 20px;"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
    </form>
</div>

<div class="card mb-4" id="assign-panelist">
    <div class="card-header"><h5 class="mb-0">Assign Panelist to Panel</h5></div>
    <div class="card-body">
        <p class="text-muted small mb-3">A teacher can only be assigned to students under a panel they belong to. Add panelists here before assigning students on the <a href="{{ route('admin.teacher-panels.create') }}">Interview Assignments</a> page.</p>
        @error('message')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
        <form method="POST" action="{{ route('admin.teacher-panels.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-5">
                <label class="form-label">Panel <span class="text-danger">*</span></label>
                <select name="panel_id" class="form-select @error('panel_id') is-invalid @enderror" required>
                    <option value="">Choose a panel...</option>
                    @foreach ($allPanels as $panelOption)
                        <option value="{{ $panelOption->id }}" {{ (string) old('panel_id', request('panel_id')) === (string) $panelOption->id ? 'selected' : '' }}>{{ $panelOption->panel_name }}</option>
                    @endforeach
                </select>
                @error('panel_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-5">
                <label class="form-label">Panelist <span class="text-danger">*</span></label>
                <select name="teacher_id" class="form-select @error('teacher_id') is-invalid @enderror" required>
                    <option value="">Choose a panelist...</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" {{ (string) old('teacher_id') === (string) $teacher->id ? 'selected' : '' }}>{{ $teacher->name }}{{ $teacher->email ? ' (' . $teacher->email . ')' : '' }}</option>
                    @endforeach
                </select>
                @error('teacher_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100" {{ $allPanels->isEmpty() || $teachers->isEmpty() ? 'disabled' : '' }}><i class="fa-solid fa-link me-1"></i> Assign Panelist</button>
            </div>
        </form>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Panel Name</th>
                    <th>University</th>
                    <th>Interview Location</th>
                    <th>Interview Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Panelists</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($panels as $row)
                    <tr>
                        <td>
                            <div class="fw-semibold" style="color: #1e293b;">
                                <i class="fa-solid fa-layer-group me-2" style="color: #60a5fa;"></i>{{ $row->panel_name }}
                            </div>
                        </td>
                        <td>{!! $row->university ? e($row->university->name) : '<span class="text-muted">—</span>' !!}</td>
                        <td>@if($row->interview_location)<i class="fa-solid fa-location-dot me-1 text-danger"></i>{{ $row->interview_location }}@else<span class="text-muted">—</span>@endif</td>
                        <td>
                            @if($row->panel_date)
                                <span class="badge bg-info">{{ $row->panel_date->format('d M Y') }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td><small class="text-muted">{{ $row->panel_start ? date("h:i A", strtotime($row->panel_start)) : '—' }}</small></td>
                        <td><small class="text-muted">{{ $row->panel_end ? date("h:i A", strtotime($row->panel_end)) : '—' }}</small></td>
                        <td>
                            <span class="badge bg-secondary">{{ $row->teacherPanels?->count() ?? 0 }} assigned</span>
                            @if($row->teacherPanels?->isNotEmpty())
                                <div class="small text-muted mt-1">{{ $row->teacherPanels->map(fn ($tp) => $tp->teacher?->name)->filter()->join(', ') }}</div>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="table-actions">
                                <a href="{{ route('admin.panels.index', array_merge(request()->only(['q', 'page']), ['panel_id' => $row->id])) }}#assign-panelist" class="btn btn-sm btn-outline-primary" title="Assign Panelist"><i class="fa-solid fa-user-plus"></i></a>
                                <form method="POST" action="{{ route('admin.panels.destroy', $row->id) }}" class="d-inline" onsubmit="return confirm('Delete this panel permanently?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="fa-solid fa-layer-group"></i>
                                <h5>No panels created yet</h5>
                                <p>Create a new panel to start scheduling interviews</p>
                                <a href="{{ route('admin.panels.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Create Panel</a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    @if(method_exists($panels, 'links'))
        {{ $panels->links() }}
    @endif
</div>

@endsection
