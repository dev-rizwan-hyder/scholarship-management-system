<div class="card p-4 mb-4"><div class="row g-3">
    @if(auth()->user()->isAdmin())
    <div class="col-md-4">
        <label class="form-label">University <span class="text-danger">*</span></label>
        <select name="university_id" class="form-select" required>
            <option value="">Select university</option>
            @foreach($universities as $u)<option value="{{ $u->id }}" {{ (string) old('university_id', $session->university_id ?? ($presetUniversityId ?? '')) === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach
        </select>
    </div>
    @else
    <div class="col-md-4"><label class="form-label">University</label><input type="text" class="form-control" value="{{ auth()->user()->university?->name ?? '' }}" disabled><div class="form-text">Records are always created under your own university.</div></div>
    @endif
    <div class="col-md-4"><label class="form-label">Session Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" required maxlength="150" value="{{ old('name', $session->name ?? '') }}" placeholder="e.g. Fall 2026"></div>
    <div class="col-md-4"><label class="form-label">Academic Year</label><input type="text" name="academic_year" class="form-control" maxlength="50" value="{{ old('academic_year', $session->academic_year ?? '') }}" placeholder="e.g. 2026-27"></div>
    <div class="col-md-3"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" value="{{ old('start_date', isset($session) && $session->start_date ? $session->start_date->format('Y-m-d') : '') }}"></div>
    <div class="col-md-3"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control" value="{{ old('end_date', isset($session) && $session->end_date ? $session->end_date->format('Y-m-d') : '') }}"></div>
    <div class="col-md-3"><label class="form-label">Session Status</label><select name="session_status" class="form-select">@foreach(['draft','upcoming','active','completed','archived'] as $s)<option value="{{ $s }}" {{ old('session_status', $session->session_status ?? 'draft') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">Application Status</label><select name="application_status" class="form-select">@foreach(['open','closed'] as $s)<option value="{{ $s }}" {{ old('application_status', $session->application_status ?? 'closed') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">Applications Open From</label><input type="date" name="application_open_date" class="form-control" value="{{ old('application_open_date', isset($session) && $session->application_open_date ? $session->application_open_date->format('Y-m-d') : '') }}"></div>
    <div class="col-md-3"><label class="form-label">Applications Close On</label><input type="date" name="application_close_date" class="form-control" value="{{ old('application_close_date', isset($session) && $session->application_close_date ? $session->application_close_date->format('Y-m-d') : '') }}"></div>
    <div class="col-12"><div class="form-text">Draft and archived sessions never accept applications. Even for open sessions, scholarships stop accepting applications outside this window (in addition to each scholarship's own dates). Leave the application window blank for no date restriction.</div></div>
</div></div>
