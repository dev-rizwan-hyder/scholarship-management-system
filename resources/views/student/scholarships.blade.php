@extends('layouts.student')
@section('title', 'Browse Scholarships | Scholarship System')
@section('page-title', 'Browse Scholarships')

@push('styles')
<style>
    :root { --line: #e3e9f5; --indigo: #4f46e5; --amber: #f59e0b; --navy: #25306e; }
    .text-grad { background: linear-gradient(92deg, #818cf8 0%, #f59e0b 55%, #2dd4bf 110%); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .text-grad-dark { background: linear-gradient(92deg, var(--indigo) 10%, #9333ea 55%, var(--amber) 115%); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .btn-grad { background: linear-gradient(135deg, #6366f1, #4338ca 55%, #3730a3); border: 0; color: #fff; font-weight: 600; box-shadow: 0 10px 24px rgba(79,70,229,.35); transition: transform .25s ease, box-shadow .25s ease; }
    .btn-grad:hover, .btn-grad:focus { color: #fff; transform: translateY(-2px); box-shadow: 0 16px 32px rgba(79,70,229,.45); }
    .search-panel { background: #fff; border-radius: 22px; border: 1px solid var(--line); box-shadow: 0 30px 60px rgba(23,32,84,.16); }
    .search-panel .form-label { font-weight: 600; font-size: .85rem; color: #334155; }
    .sch-card { background: #fff; border: 1px solid var(--line); border-radius: 20px; height: 100%; position: relative; overflow: hidden; display: flex; flex-direction: column; transition: transform .35s cubic-bezier(.2,.7,.3,1.2), box-shadow .35s ease; }
    .sch-card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 5px; background: linear-gradient(90deg, var(--indigo), #9333ea, var(--amber)); }
    .sch-card:hover { transform: translateY(-10px) perspective(900px) rotateX(2deg); box-shadow: 0 30px 50px rgba(23,32,84,.18); }
    .sch-card .amount-chip { background: linear-gradient(135deg, #eef2ff, #fef3c7); color: var(--navy); border-radius: 999px; padding: .3rem .8rem; font-weight: 700; font-size: .85rem; }
</style>
@endpush

@section('role-content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><i class="fa-solid fa-award me-1"></i> Browse <span class="text-grad-dark">Scholarships</span></h4>
    <a href="{{ route('student.apply.create') }}" class="btn btn-grad rounded-pill"><i class="fa-solid fa-file-circle-plus me-1"></i> Apply Now</a>
</div>
<p class="text-muted mb-4">Published scholarships currently open for applications. Filter by category, university or funding type.</p>

<div class="search-panel p-4 mb-5">
    <form method="GET" action="{{ route('student.scholarships.index') }}" class="row g-3 align-items-end">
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
@endsection
