<div class="card p-4 mb-4"><div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Full Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" required maxlength="100" value="{{ old('name', $universityAdmin->name ?? '') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control" required maxlength="100" value="{{ old('email', $universityAdmin->email ?? '') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Assigned University <span class="text-danger">*</span></label>
        <select name="university_id" class="form-select" required>
            <option value="">Select university</option>
            @foreach($universities as $u)
                <option value="{{ $u->id }}" {{ (string) old('university_id', $universityAdmin->university_id ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->code }})</option>
            @endforeach
        </select>
        <div class="form-text">This administrator will only ever see data belonging to this university.</div>
    </div>
    <div class="col-md-3">
        <label class="form-label">Password @if(empty($universityAdmin->id))<span class="text-danger">*</span>@endif</label>
        <input type="password" name="password" class="form-control" minlength="6" @if(empty($universityAdmin->id)) required @endif autocomplete="new-password">
        @if(!empty($universityAdmin->id))<div class="form-text">Leave blank to keep the current password.</div>@endif
    </div>
    <div class="col-md-3">
        <label class="form-label">Confirm Password @if(empty($universityAdmin->id))<span class="text-danger">*</span>@endif</label>
        <input type="password" name="password_confirmation" class="form-control" minlength="6" @if(empty($universityAdmin->id)) required @endif autocomplete="new-password">
    </div>
</div></div>
