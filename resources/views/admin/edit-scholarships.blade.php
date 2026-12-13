@extends('layouts.admin')
@section('title', 'Edit Scholarship | Scholarship System')
@section('page-title', 'Edit Scholarship')

@push('styles')
<style>
    .form-section { margin-bottom: 24px; }
    .form-section-title { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; font-weight: 700; color: #1e293b; padding-bottom: 12px; border-bottom: 2px solid #e2e8f0; }
    .form-section-title i { color: #60a5fa; font-size: 1.1rem; }
</style>
@endpush

@section('role-content')

<div class="page-header mb-6">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1>Edit Scholarship</h1>
            <p style="color: #64748b; margin: 0;">Update scholarship details and settings</p>
        </div>
    </div>
</div>

<form method="POST" action="{{ route($routePrefix . '.scholarships.update', $scholarship->id) }}">
    @csrf
    @method('PUT')

    <!-- Basic Information -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="form-section-title">
                <i class="fa-solid fa-circle-info"></i>
                <span>Basic Information</span>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Scholarship Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required maxlength="100" value="{{ old('name', $scholarship->name) }}" placeholder="e.g. Merit Excellence Scholarship">
                    @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Scholarship Code</label>
                    <input type="text" name="scholarship_code" class="form-control" maxlength="50" value="{{ old('scholarship_code', $scholarship->scholarship_code) }}" placeholder="e.g. SEEF">
                    @error('scholarship_code')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="draft" {{ old('status', $scholarship->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="published" {{ old('status', $scholarship->status) === 'published' ? 'selected' : '' }}>Published</option>
                        <option value="unpublished" {{ old('status', $scholarship->status) === 'unpublished' ? 'selected' : '' }}>Unpublished</option>
                        <option value="archived" {{ old('status', $scholarship->status) === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                    @error('status')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">Select category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $scholarship->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Scholarship Type</label>
                    <input type="text" name="scholarship_type" class="form-control" maxlength="100" value="{{ old('scholarship_type', $scholarship->scholarship_type) }}" placeholder="e.g. Government / Trust / University">
                    @error('scholarship_type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="4" placeholder="Describe the scholarship program...">{{ old('description', $scholarship->description) }}</textarea>
                    @error('description')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    @include('admin._scholarship-universities')

    <div class="card mb-4">
        <div class="card-body">
            <div class="form-section-title">
                <i class="fa-solid fa-scale-balanced me-1 text-warning"></i>
                <span>Merit Calculation Settings</span>
            </div>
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
                    <div class="form-text">Academic % = CGPA / this x 100.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Interview Max per Question</label>
                    <input type="number" min="1" max="100" name="interview_max_per_question" class="form-control" value="{{ old('interview_max_per_question', $scholarship->interview_max_per_question ?? 100) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tie-Breaking Method</label>
                    <select name="tie_breaking_method" class="form-select">
                        <option value="academic_then_interview" @selected(old('tie_breaking_method', $scholarship->tie_breaking_method ?? 'academic_then_interview') === 'academic_then_interview')>Higher academic %, then interview %</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Actions -->
    <div style="display: flex; gap: 12px; margin-bottom: 32px;">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-2"></i> Update Scholarship</button>
        <a href="{{ route($routePrefix . '.scholarships.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>

@endsection
