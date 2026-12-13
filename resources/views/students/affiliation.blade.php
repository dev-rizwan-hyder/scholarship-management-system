@extends('layouts.admin')
@section('title', 'Student Affiliation | Scholarship System')
@section('page-title', 'Edit Student Affiliation')
@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Student Affiliation</h4>
    <a href="{{ route($routePrefix . '.students.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to Students</a>
</div>

<div class="card p-4 mb-3">
    <div class="d-flex flex-wrap gap-4">
        <div><div class="text-muted small">Student</div><div class="fw-semibold">{{ $profile->user?->name }}</div></div>
        <div><div class="text-muted small">Email</div><div class="fw-semibold">{{ $profile->user?->email }}</div></div>
        <div><div class="text-muted small">CGPA</div><div class="fw-semibold">{{ $profile->cgpa ?? '&mdash;' }}</div></div>
        <div><div class="text-muted small">Father Income</div><div class="fw-semibold">{{ $profile->father_income ? 'Rs. ' . number_format($profile->father_income) : '&mdash;' }}</div></div>
        <div><div class="text-muted small">Age</div><div class="fw-semibold">{{ $profile->age ?? '&mdash;' }}</div></div>
    </div>
    <p class="small text-muted mt-2 mb-0">Only affiliation fields below are saved. Existing academic information (CGPA, income, age) is preserved unchanged.</p>
</div>

<div class="alert alert-info small"><i class="fa-solid fa-circle-info me-1"></i> Verification status: <strong>{{ $profile->verificationLabel() }}</strong>. Changing the university resets verification to <strong>Pending</strong> and the new university's admin must verify the student again; approval is never transferred between universities.</div>
<form method="POST" action="{{ route($routePrefix . '.students.affiliation.update', $profile->id) }}">
    @csrf
    @method('PUT')
    <div class="card p-4 mb-4"><div class="row g-3">
        @if(auth()->user()->isAdmin())
        <div class="col-md-6">
            <label class="form-label">University</label>
            <select name="university_id" id="affUniversity" class="form-select">
                <option value="">Select university (leave blank to unassign)</option>
                @foreach($universities as $u)<option value="{{ $u->id }}" {{ (string) old('university_id', $profile->university_id ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach
            </select>
        </div>
        @else
        <div class="col-md-6">
            <label class="form-label">University</label>
            <input type="text" class="form-control" value="{{ auth()->user()->university?->name ?? '' }}" disabled>
            <div class="form-text">Your university cannot be changed here.</div>
        </div>
        @endif
        <div class="col-md-6">
            <label class="form-label">Academic Session</label>
            <select name="academic_session_id" id="affSession" class="form-select">
                <option value="">Select academic session</option>
                @foreach($academicSessions as $s)<option value="{{ $s->id }}" data-university="{{ $s->university_id }}" {{ (string) old('academic_session_id', $profile->academic_session_id ?? '') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }} ({{ $s->university?->code }})</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Academic Year</label>
            <input type="text" name="academic_year" class="form-control" maxlength="50" value="{{ old('academic_year', $profile->academic_year ?? '') }}" placeholder="e.g. 2026-27">
        </div>
        <div class="col-md-3">
            <label class="form-label">Current Semester</label>
            <input type="number" name="semester" class="form-control" min="1" max="20" value="{{ old('semester', $profile->semester ?? '') }}">
        </div>
        <div class="col-12">
            <div class="form-text">The academic session must belong to the selected university. Mismatched combinations are rejected on save.</div>
        </div>
    </div></div>
    <div class="d-flex gap-2 pb-4">
        <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Save Affiliation</button>
        <a href="{{ route($routePrefix . '.students.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
    </div>
</form>
@endsection

@include('partials.dependent-select-js')
@push('scripts')
<script>
    const aUni = document.getElementById('affUniversity');
    const sessionsUrl = @json(route('dependent-selects.sessions', '__ID__'));
    async function loadByUniversity() {
        if (!aUni?.value) return;
        await window.__reloadOptions(document.getElementById('affSession'), window.__optionsUrl(sessionsUrl, aUni.value), 'Select academic session',
            item => item.name + (item.academic_year ? ' (' + item.academic_year + ')' : ''));
    }
    aUni?.addEventListener('change', loadByUniversity);
</script>
@endpush
