@extends('layouts.public')
@section('title', 'Available Scholarships | Scholarship System')
@section('page-title', 'Available Scholarships')
@section('content')

<header class="hero">
    <img class="hero-img" src="{{ asset('images/poster-library.jpg') }}" alt="" aria-hidden="true">
    <div class="container position-relative py-5" style="z-index:1;">
        <span class="hero-badge mb-3"><span class="pulse-dot"></span> Currently open for applications</span>
        <h1 class="display-6 fw-bold mb-2">Available <span class="text-grad">Scholarships</span></h1>
        <p class="lead mb-0" style="color:#e0e7ff;max-width:640px;">Browse published scholarships that are currently open for applications. Filter by category, university or funding type.</p>
    </div>
</header>

<main class="container py-5">
    <div class="search-panel p-4 mb-5 reveal" style="margin-top:-64px;position:relative;z-index:2;">
        <form method="GET" action="{{ route('scholarships.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="q">Search</label>
                <input id="q" type="text" name="q" class="form-control form-control-lg" placeholder="Scholarship name or code" value="{{ request('q') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-select form-select-lg">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="university_id">University</label>
                <select id="university_id" name="university_id" class="form-select form-select-lg">
                    <option value="">All universities</option>
                    @foreach($universities ?? [] as $u)
                        <option value="{{ $u->id }}" {{ (string) request('university_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="funding_type">Funding</label>
                <select id="funding_type" name="funding_type" class="form-select form-select-lg">
                    <option value="">All</option>
                    <option value="full" {{ request('funding_type') === 'full' ? 'selected' : '' }}>Full</option>
                    <option value="partial" {{ request('funding_type') === 'partial' ? 'selected' : '' }}>Partial</option>
                </select>
            </div>
            <div class="col-md-10">
                <label class="form-label" for="sort">Sort by</label>
                <select id="sort" name="sort" class="form-select form-select-lg">
                    <option value="" {{ !request('sort') ? 'selected' : '' }}>Newest first</option>
                    <option value="closing" {{ request('sort') === 'closing' ? 'selected' : '' }}>Closing soonest</option>
                    <option value="amount_desc" {{ request('sort') === 'amount_desc' ? 'selected' : '' }}>Amount (high to low)</option>
                    <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>Name</option>
                </select>
            </div>
            <div class="col-md-2 d-grid"><button type="submit" class="btn btn-grad btn-lg rounded-pill"><i class="fa-solid fa-magnifying-glass me-1"></i> Search</button></div>
        </form>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <h2 class="fw-bold mb-0">Scholarships <span class="text-grad-dark">open now</span></h2>
        <span class="text-muted small">{{ $scholarships->total() }} result{{ $scholarships->total() === 1 ? '' : 's' }}</span>
    </div>

    <div class="row g-4">
        @include('partials.scholarship-cards', ['scholarships' => $scholarships])
    </div>

    <div class="d-flex justify-content-center mt-4">{{ $scholarships->links() }}</div>
</main>
@endsection
