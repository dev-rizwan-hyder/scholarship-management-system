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
            <p style="color: #64748b; margin: 0;">Add universities to this scholarship or remove them. Students only see scholarships assigned to their university.</p>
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
                <div class="review-value">
                    @if($assigned->isEmpty())
                        <span class="badge bg-warning text-dark">Unassigned</span>
                    @else
                        <span class="badge bg-success">Assigned to {{ $assigned->count() }} {{ \Illuminate\Support\Str::plural('university', $assigned->count()) }}</span>
                    @endif
                </div>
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

        @if($applicationsCount > 0 && $assigned->isEmpty())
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
                    <label class="form-label">{{ $assigned->isEmpty() ? 'University' : 'Add another university' }} <span class="text-danger">*</span></label>
                    <select name="university_id" id="assignUniversity" class="form-select @error('university_id') is-invalid @enderror" required @disabled($universities->isEmpty())>
                        <option value="">{{ $universities->isEmpty() ? 'Assigned to every university' : 'Choose a university...' }}</option>
                        @foreach($universities as $u)
                            <option value="{{ $u->id }}" {{ old('university_id') == $u->id ? 'selected' : '' }}>
                                {{ $u->name }}{{ $u->status !== 'active' ? ' (inactive)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('university_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Seats for this university</label>
                    <input type="number" min="0" name="available_seats" class="form-control @error('available_seats') is-invalid @enderror" placeholder="Unlimited" value="{{ old('available_seats', $assigned->isEmpty() ? $scholarship->available_seats : '') }}" @disabled($universities->isEmpty())>
                    @error('available_seats')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div class="form-text mt-2">Leave empty for unlimited.</div>
                </div>

                @if($assigned->isEmpty())
                    <div class="col-md-3">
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
                        <div class="form-text mt-2">Must belong to the selected university.</div>
                    </div>
                @elseif($scholarship->academicSession)
                    <div class="col-md-3">
                        <label class="form-label">Academic Session</label>
                        <div class="form-control bg-light">{{ $scholarship->academicSession->name }}</div>
                        <div class="form-text mt-2">Adding another university clears this restriction, because a session belongs to one university.</div>
                    </div>
                @endif

                @if($applicationsCount > 0 && $assigned->isEmpty())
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

                <div class="col-12">
                    <button type="submit" class="btn btn-primary" @disabled($universities->isEmpty())><i class="fa-solid fa-link me-2"></i> Assign to University</button>
                </div>
            </div>

            {{-- Universities that currently have this scholarship --}}
            <div class="mt-5 pt-4" style="border-top: 1px solid #e2e8f0;">
                <h6 class="fw-bold mb-1" style="color: #1e293b;">Currently assigned universities</h6>
                <p class="text-muted small mb-3">Removing a university hides this scholarship from its students. Existing applications are kept.</p>
                @forelse($assigned as $u)
                    <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap py-2 px-3 mb-2" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                        <div>
                            <div class="fw-semibold" style="color: #1e293b;"><i class="fa-solid fa-building-columns me-2 text-primary"></i>{{ $u->name }}</div>
                            <div class="small text-muted">
                                Seats: {{ $u->pivot->available_seats ?? 'Unlimited' }}
                                &middot; Applications: {{ $applicationsByUniversity[$u->id] ?? 0 }}
                            </div>
                        </div>
                        <button type="submit" form="unassign-{{ $u->id }}" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-link-slash me-1"></i> Remove</button>
                    </div>
                @empty
                    <div class="text-muted small"><i class="fa-solid fa-circle-info me-1"></i> Not assigned to any university yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</form>

@foreach($assigned as $u)
    <form id="unassign-{{ $u->id }}" method="POST" action="{{ route('admin.unassigned-scholarships.unassign', [$scholarship->id, $u->id]) }}" class="d-none"
          onsubmit="return confirm('Remove {{ addslashes($u->name) }} from this scholarship?\n\nIts students will no longer see or be able to apply for it. Existing applications ({{ $applicationsByUniversity[$u->id] ?? 0 }}) are kept.')">
        @csrf @method('DELETE')
    </form>
@endforeach

<div style="display: flex; gap: 12px; margin-bottom: 32px;">
    <a href="{{ route('admin.unassigned-scholarships.index') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Back to Assigned Scholarships</a>
    <a href="{{ route('admin.scholarships.show', $scholarship->id) }}" class="btn btn-outline-primary">View Scholarship</a>
</div>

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
