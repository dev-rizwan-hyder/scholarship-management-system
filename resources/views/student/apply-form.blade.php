@extends('layouts.student')
@section('title', 'Apply Scholarship | Scholarship System')
@section('page-title', 'Apply for Scholarship')

@section('role-content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm p-4">
            <h4 class="text-center mb-1">Scholarship Application Form</h4>
            <p class="text-center text-muted small mb-4">Your academic details below are saved to your student profile and used to check eligibility. Eligibility is verified on submission.</p>

            @if(empty($profile))
                <div class="alert alert-info"><i class="fa-solid fa-circle-info me-1"></i> You do not have a saved profile yet. The details you enter here will create your student profile.</div>
            @endif

            @if(!empty($restriction['selectedApplication']))
                <div class="alert alert-success"><i class="fa-solid fa-circle-check me-1"></i> You have already been selected for the <strong>{{ $restriction['selectedApplication']->scholarship?->name ?? 'another' }} scholarship</strong>. New applications are not allowed. <a href="{{ route('student.applications.show', $restriction['selectedApplication']) }}">View your selected application</a></div>
            @elseif(!empty($restriction['activeApplication']))
                <div class="alert alert-warning"><i class="fa-solid fa-hourglass-half me-1"></i> You already have an application in progress for <strong>{{ $restriction['activeApplication']->scholarship?->name ?? 'another scholarship' }}</strong>. Please wait for its decision before applying for another scholarship. <a href="{{ route('student.applications.show', $restriction['activeApplication']) }}">View your application</a></div>
            @endif

            <form method="POST" action="{{ route('student.apply.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Select Scholarship <span class="text-danger">*</span></label>
                    <select class="form-select" name="scholarship_id" id="scholarshipSelect" required>
                        <option value="">Select Scholarship</option>
                        @foreach($scholarships as $s)
                            @php($isRejected = in_array($s->id, $rejectedIds ?? []))
                            <option value="{{ $s->id }}" {{ (string) old('scholarship_id') === (string) $s->id ? 'selected' : '' }} @if($isRejected) disabled @endif>
                                {{ $s->name }}
                                @if($s->application_closing_date)— closes {{ $s->application_closing_date->format('d M Y') }}@endif
                                @if($isRejected)— previously rejected (cannot reapply)@endif
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Only published scholarships currently open for applications are listed.</div>
                </div>

                <div id="eligibilityHint" class="alert alert-secondary d-none" role="alert"></div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Current CGPA <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" max="4" name="cgpa" class="form-control" placeholder="e.g. 3.25" required value="{{ old('cgpa', $profile->cgpa ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Semester <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="20" name="semester" class="form-control" placeholder="Current semester" required value="{{ old('semester', $profile->semester ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Age <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="120" name="age" class="form-control" placeholder="Your age" required value="{{ old('age', $profile->age ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Father Yearly Income (Rs.) <span class="text-danger">*</span></label>
                        <input type="number" min="0" step="0.01" name="income" class="form-control" placeholder="Annual family income" required value="{{ old('income', $profile->father_income ?? '') }}">
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-12"><h6 class="fw-bold mb-0"><i class="fa-solid fa-building-columns me-1 text-primary"></i> University Affiliation <span class="text-muted fw-normal small">(saved to your profile; required by scholarships restricted to a university)</span></h6></div>
                    <div class="col-md-6">
                        <label class="form-label">University</label>
                        <select name="university_id" id="profileUniversity" class="form-select">
                            <option value="">Select university</option>
                            @foreach($universities ?? [] as $u)
                                <option value="{{ $u->id }}" {{ (string) old('university_id', $profile->university_id ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Academic Session</label>
                        <select name="academic_session_id" id="profileSession" class="form-select">
                            <option value="">Select academic session</option>
                            @foreach($academicSessions ?? [] as $s)
                                <option value="{{ $s->id }}" data-university="{{ $s->university_id }}" {{ (string) old('academic_session_id', $profile->academic_session_id ?? '') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }} ({{ $s->university?->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Academic Year</label>
                        <input type="text" name="academic_year" class="form-control" maxlength="50" placeholder="e.g. 2026-27" value="{{ old('academic_year', $profile->academic_year ?? '') }}">
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label class="form-label">Payslip</label>
                        <input type="file" name="payslip" class="form-control" required accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, JPG, JPEG or PNG, max 20 MB. Stored privately.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Marksheet</label>
                        <input type="file" name="marksheet" class="form-control" required accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, JPG, JPEG or PNG, max 20 MB. Stored privately.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Transcript </label>
                        <input type="file" name="document_transcript" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, JPG, JPEG or PNG, max 20 MB. Upload only if the selected scholarship requires it.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">CNIC </label>
                        <input type="file" name="document_cnic" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, JPG, JPEG or PNG, max 20 MB. Upload only if the selected scholarship requires it.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Domicile </label>
                        <input type="file" name="document_domicile" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, JPG, JPEG or PNG, max 20 MB. Upload only if the selected scholarship requires it.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Other document </label>
                        <input type="file" name="document_other" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, JPG, JPEG or PNG, max 20 MB. Upload only if the selected scholarship requires it.</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 mt-4" @if(in_array($restriction['state'] ?? 'available', ['selected', 'in_progress'], true)) disabled @endif><i class="fa-solid fa-paper-plane me-1"></i> Submit Application</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Display-only hint using server-provided eligibility data.
    // The authoritative check always runs on the server at submission.
    const eligibilityData = @json($eligibility ?? []);
    const select = document.getElementById('scholarshipSelect');
    const hint = document.getElementById('eligibilityHint');
    function updateHint() {
        const id = select.value;
        const data = eligibilityData[id];
        if (!data) { hint.classList.add('d-none'); hint.innerHTML = ''; return; }
        hint.classList.remove('d-none');
        if (data.missing_profile) {
            hint.className = 'alert alert-info';
            hint.innerHTML = '<strong>Profile needed:</strong> ' + data.reasons[0];
        } else if (data.eligible) {
            hint.className = 'alert alert-success';
            hint.innerHTML = '<strong>You appear eligible</strong> for this scholarship based on your saved profile. Details are re-checked on submission.';
        } else {
            hint.className = 'alert alert-warning';
            hint.innerHTML = '<strong>Eligibility notice:</strong><ul class="mb-0 mt-1">' + data.reasons.map(r => '<li>' + r + '</li>').join('') + '</ul>';
        }
    }
    select.addEventListener('change', updateHint);
    updateHint();

    // Affiliation dependency filtering (progressive enhancement; server re-validates).
    const pUni = document.getElementById('profileUniversity');
    function hideNonMatching(sel, test) {
        if (!sel) return;
        [...sel.options].forEach(o => { if (o.value) o.hidden = !test(o); });
        if (sel.selectedOptions[0]?.hidden) sel.value = '';
    }
    function filterAffiliation() {
        hideNonMatching(document.getElementById('profileSession'), o => !pUni.value || o.dataset.university === pUni.value);
    }
    pUni?.addEventListener('change', filterAffiliation);
    filterAffiliation();
</script>
@endpush
