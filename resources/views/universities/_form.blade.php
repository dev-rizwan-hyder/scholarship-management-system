<div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-building-columns me-1 text-primary"></i> Basic Information</h6>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">University Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required maxlength="200" value="{{ old('name', $university->name ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Code <span class="text-danger">*</span></label>
            <input type="text" name="code" class="form-control" required maxlength="50" value="{{ old('code', $university->code ?? '') }}" placeholder="e.g. DUT">
        </div>
        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="active" {{ old('status', $university->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ old('status', $university->status ?? 'active') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Type</label>
            <select name="type" class="form-select">
                <option value="public" {{ old('type', $university->type ?? 'public') === 'public' ? 'selected' : '' }}>Public</option>
                <option value="private" {{ old('type', $university->type ?? 'public') === 'private' ? 'selected' : '' }}>Private</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Established Year</label>
            <input type="number" name="established_year" class="form-control" min="1800" max="{{ now()->year }}" value="{{ old('established_year', $university->established_year ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Accreditation</label>
            <input type="text" name="accreditation" class="form-control" maxlength="255" value="{{ old('accreditation', $university->accreditation ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Logo</label>
            <input type="file" name="logo" class="form-control" accept=".jpg,.jpeg,.png,.svg,.webp">
            @if(!empty($university->logo ?? null))<div class="form-text">Current logo will be replaced if a new file is chosen.</div>@endif
        </div>
        <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3">{{ old('description', $university->description ?? '') }}</textarea>
        </div>
    </div>
</div>

<div class="card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-address-card me-1 text-success"></i> Contact &amp; Location</h6>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Website</label>
            <input type="url" name="website" class="form-control" value="{{ old('website', $university->website ?? '') }}" placeholder="https://">
        </div>
        <div class="col-md-4">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email', $university->email ?? '') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" maxlength="50" value="{{ old('phone', $university->phone ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Country</label>
            <input type="text" name="country" class="form-control" maxlength="100" value="{{ old('country', $university->country ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Province</label>
            <input type="text" name="province" class="form-control" maxlength="100" value="{{ old('province', $university->province ?? '') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">City</label>
            <input type="text" name="city" class="form-control" maxlength="100" value="{{ old('city', $university->city ?? '') }}">
        </div>
        <div class="col-12">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2">{{ old('address', $university->address ?? '') }}</textarea>
        </div>
    </div>
</div>
