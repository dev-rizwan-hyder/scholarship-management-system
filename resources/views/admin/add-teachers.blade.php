@extends('layouts.admin')
@section('title', 'Add New Panelist | Scholarship System')
@section('page-title', 'Add New Panelist')

@push('styles')
<style>
    .form-card { max-width: 500px; margin: 40px auto; }
</style>
@endpush

@section('role-content')

<div class="form-card">
    <div class="card">
        <div class="card-body p-6">
            <div class="page-header mb-4">
                <h1 style="font-size: 1.5rem; margin-bottom: 4px;">Add New Panelist</h1>
                <p style="color: #64748b; margin: 0;">Create an account for an interview panelist</p>
            </div>

            <form method="POST" action="{{ route('admin.teachers.store') }}">
                @csrf

                <div class="form-group mb-4">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" required value="{{ old('name') }}" placeholder="e.g. Dr. Ali Ahmed">
                    @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="form-group mb-4">
                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" required value="{{ old('email') }}" placeholder="name@example.com">
                    @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="form-group mb-6">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password" placeholder="••••••••">
                    @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div class="form-text mt-2">Password should be at least 8 characters</div>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="fa-solid fa-user-plus me-2"></i> Add Panelist</button>
                    <a href="{{ route('admin.teachers.index') }}" class="btn btn-outline-secondary flex-grow-1">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
