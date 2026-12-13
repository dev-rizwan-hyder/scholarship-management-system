<div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-circle-info me-1 text-primary"></i> Basic Information</h6>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Scholarship Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required maxlength="100" value="{{ old('name', $scholarship->name ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Scholarship Code</label>
            <input type="text" name="scholarship_code" class="form-control" maxlength="50" value="{{ old('scholarship_code', $scholarship->scholarship_code ?? '') }}" placeholder="e.g. SEEF">
        </div>
        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                @foreach(['draft' => 'Draft', 'published' => 'Published', 'unpublished' => 'Unpublished', 'archived' => 'Archived'] as $value => $label)
                    <option value="{{ $value }}" {{ old('status', $scholarship->status ?? 'draft') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select">
                <option value="">Select category</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) old('category_id', $scholarship->category_id ?? '') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Scholarship Type</label>
            <input type="text" name="scholarship_type" class="form-control" maxlength="100" value="{{ old('scholarship_type', $scholarship->scholarship_type ?? '') }}" placeholder="e.g. Government / Trust / University">
        </div>
        <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="4">{{ old('description', $scholarship->description ?? '') }}</textarea>
        </div>
    </div>
</div>

<div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-building-columns me-1 text-primary"></i> University Affiliation</h6>
    <div class="row g-3">
        @if(auth()->user()->isUniversityAdmin())
            <div class="col-md-6">
                <label class="form-label">University</label>
                <input type="text" class="form-control" value="{{ auth()->user()->university?->name ?? 'Not assigned' }}" disabled>
                <div class="form-text">Scholarships you create always belong to your own university.</div>
            </div>
        @else
            <div class="col-md-6">
                <label class="form-label">University</label>
                <select name="university_id" id="scholarshipUniversity" class="form-select">
                    <option value="">Select university (or leave unassigned)</option>
                    @foreach($universities ?? [] as $u)
                        <option value="{{ $u->id }}" {{ (string) old('university_id', $scholarship->university_id ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">Leave blank only for system-wide scholarships not tied to a university.</div>
            </div>
        @endif
        <div class="col-md-6">
            <label class="form-label">Academic Session</label>
            <select name="academic_session_id" id="scholarshipSession" class="form-select">
                <option value="">Select academic session</option>
                @foreach($academicSessions ?? [] as $s)
                    <option value="{{ $s->id }}" data-university="{{ $s->university_id }}" {{ (string) old('academic_session_id', $scholarship->academic_session_id ?? '') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }} ({{ $s->university?->code }})</option>
                @endforeach
            </select>
            <div class="form-text">The academic session must belong to the selected university (enforced on the server).</div>
        </div>
    </div>
</div>

@if(isset($scholarship) && $scholarship->exists && $scholarship->applications()->count() > 0)
<div class="card p-4 mb-4 border-warning">
    <h6 class="fw-bold mb-3 text-warning"><i class="fa-solid fa-triangle-exclamation me-1"></i> University Change Confirmation</h6>
    <p class="small text-muted mb-2">This scholarship already has {{ $scholarship->applications()->count() }} application(s). If you change its university, applications themselves will not be moved, but the new university's administrator will be able to review them. Tick the box below to confirm a university change.</p>
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="confirm_move" value="1" id="confirmMove" {{ old('confirm_move') ? 'checked' : '' }}>
        <label class="form-check-label fw-semibold" for="confirmMove">I confirm changing this scholarship's university affiliation</label>
    </div>
</div>
@endif

<div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-money-bill-wave me-1 text-success"></i> Funding &amp; Benefits</h6>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Scholarship Amount</label>
            <div class="input-group"><span class="input-group-text">Rs.</span><input type="number" step="0.01" min="0" name="scholarship_amount" class="form-control" value="{{ old('scholarship_amount', $scholarship->scholarship_amount ?? '') }}"></div>
        </div>
        <div class="col-md-4">
            <label class="form-label">Funding Type</label>
            <select name="funding_type" class="form-select">
                <option value="">Select funding type</option>
                <option value="full" {{ old('funding_type', $scholarship->funding_type ?? '') === 'full' ? 'selected' : '' }}>Full Funding</option>
                <option value="partial" {{ old('funding_type', $scholarship->funding_type ?? '') === 'partial' ? 'selected' : '' }}>Partial Funding</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Tuition Coverage (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="tuition_coverage" class="form-control" value="{{ old('tuition_coverage', $scholarship->tuition_coverage ?? '') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Monthly Stipend (Rs.)</label>
            <input type="number" step="0.01" min="0" name="monthly_stipend" class="form-control" value="{{ old('monthly_stipend', $scholarship->monthly_stipend ?? '') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Duration (months)</label>
            <input type="number" min="1" name="duration" class="form-control" value="{{ old('duration', $scholarship->duration ?? '') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Available Seats</label>
            <input type="number" min="0" name="available_seats" class="form-control" value="{{ old('available_seats', $scholarship->available_seats ?? '') }}">
            <div class="form-text">Leave blank for unlimited seats. 0 closes selection.</div>
        </div>
    </div>
</div>

<div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-scale-balanced me-1 text-warning"></i> Merit Calculation Settings</h6>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Academic Weight (%)</label>
            <input type="number" min="0" max="100" name="academic_weight" class="form-control" value="{{ old('academic_weight', $scholarship->academic_weight ?? 60) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Interview Weight (%)</label>
            <input type="number" min="0" max="100" name="interview_weight" class="form-control" value="{{ old('interview_weight', $scholarship->interview_weight ?? 40) }}">
            <div class="form-text">Weights must total exactly 100.</div>
        </div>
        <div class="col-md-3">
            <label class="form-label">Academic Scoring Method</label>
            <select name="academic_scoring_method" class="form-select">
                <option value="cgpa_linear" @selected(old('academic_scoring_method', $scholarship->academic_scoring_method ?? 'cgpa_linear') === 'cgpa_linear')>CGPA (linear to percentage)</option>
                <option value="percentage" @selected(old('academic_scoring_method', $scholarship->academic_scoring_method ?? '') === 'percentage')>Percentage (profile / 100)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">CGPA Scale Maximum</label>
            <input type="number" step="0.01" min="0.01" name="cgpa_scale_max" class="form-control" value="{{ old('cgpa_scale_max', $scholarship->cgpa_scale_max ?? '4.00') }}">
            <div class="form-text">Academic % = CGPA / this × 100.</div>
        </div>
        <div class="col-md-3">
            <label class="form-label">Interview Max per Question</label>
            <input type="number" min="1" max="100" name="interview_max_per_question" class="form-control" value="{{ old('interview_max_per_question', $scholarship->interview_max_per_question ?? 100) }}">
            <div class="form-text">Across Q1, Q2, Q3 (existing entry validation allows 0–100).</div>
        </div>
        <div class="col-md-3">
            <label class="form-label">Tie-Breaking Method</label>
            <select name="tie_breaking_method" class="form-select">
                <option value="academic_then_interview" @selected(old('tie_breaking_method', $scholarship->tie_breaking_method ?? 'academic_then_interview') === 'academic_then_interview')>Higher academic %, then interview %</option>
            </select>
        </div>
    </div>
</div>

<div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-clipboard-check me-1 text-warning"></i> Eligibility Criteria</h6>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Minimum CGPA</label>
            <input type="number" step="0.01" min="0" max="4" name="min_cgpa" class="form-control" value="{{ old('min_cgpa', $scholarship->min_cgpa ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Maximum Family Income (Rs./year)</label>
            <input type="number" min="0" name="max_income" class="form-control" value="{{ old('max_income', $scholarship->max_income ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Minimum Semester</label>
            <input type="number" min="1" name="min_semester" class="form-control" value="{{ old('min_semester', $scholarship->min_semester ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Maximum Age</label>
            <input type="number" min="1" name="max_age" class="form-control" value="{{ old('max_age', $scholarship->max_age ?? '') }}">
        </div>
        <div class="col-12">
            <div class="form-check form-switch">
                <input type="hidden" name="eligibility_strict" value="0">
                <input class="form-check-input" type="checkbox" role="switch" id="eligibilityStrict" name="eligibility_strict" value="1"
                    {{ old('eligibility_strict', $scholarship->eligibility_strict ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="eligibilityStrict">Enforce eligibility strictly (block ineligible applications)</label>
            </div>
            <div class="form-text">Leave criteria blank when a requirement does not apply to this scholarship.</div>
        </div>
    </div>
</div>

<div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="fa-regular fa-calendar-days me-1 text-danger"></i> Application Window &amp; Documents</h6>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Application Opening Date</label>
            <input type="date" name="application_opening_date" class="form-control" value="{{ old('application_opening_date', isset($scholarship) && $scholarship->application_opening_date ? $scholarship->application_opening_date->format('Y-m-d') : '') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">Application Closing Date</label>
            <input type="date" name="application_closing_date" class="form-control" value="{{ old('application_closing_date', isset($scholarship) && $scholarship->application_closing_date ? $scholarship->application_closing_date->format('Y-m-d') : '') }}">
        </div>
        <div class="col-12">
            <label class="form-label d-block">Required Document Types</label>
            @php($selectedDocs = old('required_documents', $scholarship->required_documents ?? []))
            @foreach($documentTypes as $type)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="required_documents[]" value="{{ $type }}" id="doc_{{ $type }}"
                        {{ in_array($type, (array) $selectedDocs) ? 'checked' : '' }}>
                    <label class="form-check-label" for="doc_{{ $type }}">{{ ucfirst($type) }}</label>
                </div>
            @endforeach
            <div class="form-text">Students will be asked to upload payslip and marksheet; other types are recorded as requirements for review.</div>
        </div>
    </div>
</div>

@include('partials.dependent-select-js')
@push('scripts')
<script>
    // Dependent session select loaded from the secure JSON endpoint.
    // Server-side validation remains authoritative.
    const sUni = document.getElementById('scholarshipUniversity');
    const sSess = document.getElementById('scholarshipSession');
    const sessByUniUrl = @json(route('dependent-selects.sessions', '__ID__'));
    async function loadByUniversity() {
        if (!sUni?.value) return;
        await window.__reloadOptions(sSess, window.__optionsUrl(sessByUniUrl, sUni.value), 'Select academic session',
            item => item.name + (item.academic_year ? ' (' + item.academic_year + ')' : ''));
    }
    sUni?.addEventListener('change', loadByUniversity);
</script>
@endpush
