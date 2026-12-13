@extends('layouts.admin')
@section('title', 'Assign Scholarship to University | Scholarship System')
@section('page-title', 'Assign Scholarship to University')

@push('styles')
<style>
    .review-card { background: linear-gradient(135deg, #f8fafc 0%, #fff 100%); border: 1px solid #e2e8f0; border-radius: 10px; }
    .review-item { padding: 12px 0; border-bottom: 1px solid #e2e8f0; }
    .review-item:last-child { border-bottom: none; }
    .review-label { color: #64748b; font-size: 0.85rem; font-weight: 600; }
    .review-value { color: #1e293b; font-weight: 600; margin-top: 4px; }
</style>
@endpush

@section('role-content')

<div class="page-header mb-6">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1>Assign Scholarship to University</h1>
            <p style="color: #64748b; margin: 0;">Link an unassigned scholarship with a university</p>
        </div>
    </div>
</div>

<!-- Scholarship Review Card -->
<div class="card mb-4 review-card">
    <div class="card-body p-5">
        <h6 class="fw-bold mb-4" style="color: #1e293b;">Scholarship Overview</h6>
        <div class="row g-4">
            <div class="col-md-3">
                <div class="review-label">Scholarship Name</div>
                <div class="review-value">{{ $scholarship->name }}</div>
                @if($scholarship->scholarship_code)
                    <div class="text-muted small mt-1">{{ $scholarship->scholarship_code }}</div>
                @endif
            </div>
            <div class="col-md-3">
                <div class="review-label">Current Status</div>
                <div class="review-value"><span class="badge bg-warning text-dark">Unassigned</span></div>
            </div>
            <div class="col-md-3">
                <div class="review-label">Category</div>
                <div class="review-value">{{ $scholarship->category?->name ?? 'General' }}</div>
            </div>
            <div class="col-md-3">
                <div class="review-label">Applications</div>
                <div class="review-value">{{ $applicationsCount }}</div>
            </div>
        </div>

        @if($applicationsCount > 0)
            <div style="background: #fef3c7; border: 1px solid #fcd34d; border-radius: 8px; padding: 14px 16px; margin-top: 20px; display: flex; gap: 12px; align-items: flex-start;">
                <i class="fa-solid fa-triangle-exclamation" style="color: #f59e0b; flex-shrink: 0; margin-top: 2px;"></i>
                <div>
                    <strong style="color: #92400e;">{{ $applicationsCount }} existing application(s)</strong>
                    <p style="color: #92400e; margin: 4px 0 0 0; font-size: 0.9rem;">Assigning this scholarship means the university admin will review these applications. Applications and student profiles will not change.</p>
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Assignment Form -->
<form method="POST" action="{{ route('admin.unassigned-scholarships.assign', $scholarship->id) }}">
    @csrf

    <div class="card mb-4">
        <div class="card-body p-5">
            <h6 class="fw-bold mb-4" style="color: #1e293b;">Select University & Affiliation</h6>

            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">University <span class="text-danger">*</span></label>
                    <select name="university_id" id="assignUniversity" class="form-select @error('university_id') is-invalid @enderror" required>
                        <option value="">Choose a university...</option>
                        @foreach($universities as $u)
                            <option value="{{ $u->id }}" {{ old('university_id') == $u->id ? 'selected' : '' }}>
                                {{ $u->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('university_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Academic Session</label>
                    <select name="academic_session_id" id="assignSession" class="form-select @error('academic_session_id') is-invalid @enderror">
                        <option value="">No session restriction</option>
                        @foreach($academicSessions as $s)
                            <option value="{{ $s->id }}" data-university="{{ $s->university_id }}" {{ old('academic_session_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('academic_session_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div class="form-text mt-2">The academic session must belong to the selected university.</div>
                </div>

                @if($applicationsCount > 0)
                    <div class="col-12">
                        <div class="form-check" style="background: #fef3c7; border: 1px solid #fcd34d; border-radius: 8px; padding: 14px 16px; padding-left: 48px;">
                            <input class="form-check-input" type="checkbox" name="confirm_move" value="1" id="confirmMove" {{ old('confirm_move') ? 'checked' : '' }} required>
                            <label class="form-check-label fw-semibold" for="confirmMove" style="color: #92400e;">
                                I confirm assigning this scholarship with {{ $applicationsCount }} existing application(s) to the selected university
                            </label>
                            @error('confirm_move')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Form Actions -->
    <div style="display: flex; gap: 12px; margin-bottom: 32px;">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-link me-2"></i> Assign to University</button>
        <a href="{{ route('admin.unassigned-scholarships.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>

@endsection

@push('scripts')
<script>
    const aUni = document.getElementById('assignUniversity');
    const aSess = document.getElementById('assignSession');
    function hideNonMatching(sel, test) {
        if (!sel) return;
        [...sel.options].forEach(o => { if (o.value) o.hidden = !test(o); });
        if (sel.selectedOptions[0]?.hidden) sel.value = '';
    }
    function filterAffiliation() {
        hideNonMatching(aSess, o => !aUni.value || o.dataset.university === aUni.value);
    }
    aUni?.addEventListener('change', filterAffiliation);
    filterAffiliation();
</script>
@endpush
