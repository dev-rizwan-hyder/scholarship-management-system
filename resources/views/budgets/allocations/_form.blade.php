<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            @isset($universities)
                <div class="col-md-6">
                    <label class="form-label" for="university_id">University <span class="text-danger">*</span></label>
                    <select name="university_id" id="university_id" class="form-select" required>
                        <option value="">Select university</option>
                        @foreach($universities as $university)
                            <option value="{{ $university->id }}" {{ old('university_id') == $university->id ? 'selected' : '' }}>{{ $university->name }}</option>
                        @endforeach
                    </select>
                    @error('university_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            @else
                <div class="col-md-6">
                    <label class="form-label">University</label>
                    <input type="text" class="form-control" value="{{ $allocation->university?->name ?? '—' }}" readonly>
                </div>
            @endisset
            <div class="col-md-6">
                <label class="form-label" for="allocated_amount">Allocated Amount (PKR) <span class="text-danger">*</span></label>
                <input type="number" name="allocated_amount" id="allocated_amount" class="form-control" step="0.01" min="0" value="{{ old('allocated_amount', $allocation->allocated_amount) }}" placeholder="3000000" required>
                @isset($unallocated)
                    <div class="form-text">Unallocated balance for {{ $budget->academic_year }}: PKR {{ number_format((float) $unallocated, 0) }}</div>
                @endisset
                @isset($maxEditable)
                    <div class="form-text">Maximum for this allocation: PKR {{ number_format((float) $maxEditable, 0) }}</div>
                @endisset
                @error('allocated_amount')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-12">
                <label class="form-label" for="description">Description <span class="text-muted">(optional)</span></label>
                <textarea name="description" id="description" class="form-control" rows="3" maxlength="1000" placeholder="e.g. Allocation for undergraduate scholarships">{{ old('description', $allocation->description) }}</textarea>
                @error('description')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>
