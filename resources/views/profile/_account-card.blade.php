<div class="card p-4 mt-4">
    <h5 class="mb-3"><i class="fa-solid fa-key me-2 text-primary"></i>Account Details &amp; Password</h5>
    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" required value="{{ old('name', $user->name) }}">
                @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" required value="{{ old('email', $user->email) }}">
                @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Current Password <span class="text-muted fw-normal">(only to change password)</span></label>
                <input type="password" name="current_password" class="form-control" autocomplete="current-password">
                @error('current_password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">New Password</label>
                <input type="password" name="password" class="form-control" autocomplete="new-password">
                @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
            </div>
        </div>
        <button type="submit" class="btn btn-primary rounded-pill px-4 mt-4"><i class="fa-solid fa-floppy-disk me-1"></i> Save Account Details</button>
    </form>
</div>
