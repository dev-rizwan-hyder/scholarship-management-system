<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="academic_year">Academic Year <span class="text-danger">*</span></label>
                <input type="text" name="academic_year" id="academic_year" class="form-control" value="{{ old('academic_year', $budget->academic_year) }}" placeholder="2026-27" list="academicYears" required>
                <datalist id="academicYears">
                    @foreach($academicYears ?? [] as $year)
                        <option value="{{ $year }}">
                    @endforeach
                </datalist>
                <div class="form-text">Format: YYYY-YY (e.g. 2026-27). One budget per academic year.</div>
                @error('academic_year')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="total_amount">Total Budget Amount <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">PKR</span>
                    <input type="number" name="total_amount" id="total_amount" class="form-control" step="0.01" min="0" value="{{ old('total_amount', $budget->total_amount) }}" placeholder="1000000" required>
                </div>
                @error('total_amount')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Currency</label>
                <input type="text" class="form-control" value="PKR" readonly>
            </div>
            <div class="col-md-12">
                <label class="form-label" for="description">Description <span class="text-muted">(optional)</span></label>
                <textarea name="description" id="description" class="form-control" rows="3" maxlength="1000" placeholder="e.g. Overall scholarship budget for undergraduate programs">{{ old('description', $budget->description) }}</textarea>
                @error('description')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>
