@extends('layouts.admin')
@section('title', (isset($panel) ? 'Edit' : 'Create') . ' Panel | Scholarship System')
@section('page-title', (isset($panel) ? 'Edit' : 'Create') . ' Panel')

@push('styles')
<style>
    .form-card { max-width: 500px; margin: 40px auto; }
</style>
@endpush

@section('role-content')

<div class="form-card">
    <div class="card">
        <div class="card-body p-6">
            <div class="page-header mb-4">
                <h1 style="font-size: 1.5rem; margin-bottom: 4px;">{{ isset($panel) ? 'Edit' : 'Create' }} Interview Panel</h1>
                <p style="color: #64748b; margin: 0;">{{ isset($panel) ? 'Update the panel schedule' : 'Set up a new panel with date and time window' }}</p>
            </div>

            <form method="POST" action="{{ isset($panel) ? route('admin.panels.update', $panel->id) : route('admin.panels.store') }}">
                @csrf
                @if(isset($panel))
                    @method('PUT')
                @endif

                <div class="form-group mb-4">
                    <label class="form-label">Panel Name <span class="text-danger">*</span></label>
                    <input type="text" name="panel_name" class="form-control @error('panel_name') is-invalid @enderror" required value="{{ old('panel_name', isset($panel) ? $panel->panel_name : '') }}" placeholder="e.g. Panel A - Engineering">
                    @error('panel_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="form-group mb-4">
                    <label class="form-label">University</label>
                    <select name="university_id" class="form-select @error('university_id') is-invalid @enderror">
                        <option value="">Not specified</option>
                        @foreach($universities ?? [] as $u)
                            <option value="{{ $u->id }}" @selected((string) old('university_id', $panel->university_id ?? '') === (string) $u->id)>{{ $u->name }}{{ $u->status !== 'active' ? ' (inactive)' : '' }}</option>
                        @endforeach
                    </select>
                    @error('university_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div class="form-text">The university hosting these interviews.</div>
                </div>

                <div class="form-group mb-4">
                    <label class="form-label">Interview Location</label>
                    <input type="text" name="interview_location" maxlength="255" class="form-control @error('interview_location') is-invalid @enderror" value="{{ old('interview_location', $panel->interview_location ?? '') }}" placeholder="e.g. Admin Block, Room 204 — or an online meeting link">
                    @error('interview_location')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div class="form-text">Shown to panelists and students with the interview schedule.</div>
                </div>

                <div class="form-group mb-4">
                    <label class="form-label">Interview Date</label>
                    <input type="date" name="panel_date" class="form-control @error('panel_date') is-invalid @enderror" value="{{ old('panel_date', isset($panel) && $panel->panel_date ? $panel->panel_date->format('Y-m-d') : '') }}">
                    @error('panel_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label">Start Time <span class="text-danger">*</span></label>
                        <input type="time" name="panel_start" class="form-control @error('panel_start') is-invalid @enderror" required value="{{ old('panel_start', isset($panel) && $panel->panel_start ? substr($panel->panel_start, 0, 5) : '') }}">
                        @error('panel_start')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">End Time <span class="text-danger">*</span></label>
                        <input type="time" name="panel_end" class="form-control @error('panel_end') is-invalid @enderror" required value="{{ old('panel_end', isset($panel) && $panel->panel_end ? substr($panel->panel_end, 0, 5) : '') }}">
                        @error('panel_end')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="fa-solid fa-{{ isset($panel) ? 'floppy-disk' : 'plus' }} me-2"></i> {{ isset($panel) ? 'Update' : 'Create' }} Panel</button>
                    <a href="{{ route('admin.panels.index') }}" class="btn btn-outline-secondary flex-grow-1">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
