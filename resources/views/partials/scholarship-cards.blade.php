@forelse($scholarships as $sch)
    <div class="col-md-6 col-xl-4 reveal">
        <article class="sch-card p-4">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <h5 class="mb-0 fw-bold">{{ $sch->name }}</h5>
                @if($sch->funding_type)
                    <span class="badge rounded-pill {{ $sch->funding_type === 'full' ? 'bg-success' : 'bg-primary' }}">{{ ucfirst($sch->funding_type) }}</span>
                @endif
            </div>
            <div class="small text-muted mb-2">
                @if($sch->scholarship_code)<span class="fw-semibold">{{ $sch->scholarship_code }}</span> &middot; @endif
                {{ $sch->category?->name ?? 'General' }}
                @php
                    // Students see their own university and its seats; others see every assigned university.
                    $viewerUniversityId = auth()->user()?->isStudent() ? (int) auth()->user()->studentProfile?->university_id : null;
                    $cardUniversities = $viewerUniversityId ? $sch->universities->where('id', $viewerUniversityId) : $sch->universities;
                    $cardSeats = $viewerUniversityId ? $sch->universities->firstWhere('id', $viewerUniversityId)?->pivot?->available_seats : $sch->available_seats;
                @endphp
                @foreach($cardUniversities as $u)<span class="badge bg-primary-subtle text-primary-emphasis rounded-pill ms-1"><i class="fa-solid fa-building-columns me-1"></i>{{ $u->name }}</span>@endforeach
            </div>
            @if($sch->description)
                <p class="text-muted small flex-grow-1">{{ \Illuminate\Support\Str::limit($sch->description, 130) }}</p>
            @else
                <p class="flex-grow-1 mb-0"></p>
            @endif
            @if($sch->scholarship_amount)
                <div class="mb-3"><span class="amount-chip"><i class="fa-solid fa-money-bill-wave me-1"></i>Rs. {{ number_format((float) $sch->scholarship_amount) }}@if($sch->tuition_coverage)<span class="fw-normal"> · {{ rtrim(rtrim(number_format((float) $sch->tuition_coverage, 2), '0'), '.') }}% tuition</span>@endif</span></div>
            @endif
            <ul class="list-unstyled small mb-3 d-grid gap-1">
                @if($sch->monthly_stipend)<li><i class="fa-solid fa-wallet text-success me-1"></i> Rs. {{ number_format((float) $sch->monthly_stipend) }}/month stipend</li>@endif
                @if($sch->min_cgpa)<li><i class="fa-solid fa-chart-line text-primary me-1"></i> Min CGPA {{ $sch->min_cgpa }}</li>@endif
                @if($cardSeats)<li><i class="fa-solid fa-users text-secondary me-1"></i> {{ $cardSeats }} seats available</li>@endif
                @if($sch->application_closing_date)
                    <li class="{{ $sch->application_closing_date->diffInDays(now()) <= 7 && $sch->application_closing_date->isFuture() ? 'text-danger fw-semibold' : '' }}">
                        <i class="fa-regular fa-calendar-days me-1"></i> Apply before {{ $sch->application_closing_date->format('d M Y') }}
                    </li>
                @endif
            </ul>
            @isset($eligibility)
                @if(auth()->user()?->isStudent() && isset($eligibility[$sch->id]))
                    @if($eligibility[$sch->id]['eligible'])
                        <span class="badge bg-success-subtle text-success-emphasis rounded-pill align-self-start mb-2"><i class="fa-solid fa-circle-check me-1"></i> You appear eligible</span>
                    @elseif($eligibility[$sch->id]['missing_profile'])
                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill align-self-start mb-2"><i class="fa-solid fa-triangle-exclamation me-1"></i> Complete your profile to check eligibility</span>
                    @else
                        <span class="badge bg-danger-subtle text-danger-emphasis rounded-pill align-self-start mb-2"><i class="fa-solid fa-circle-xmark me-1"></i> Eligibility criteria not met</span>
                    @endif
                @endif
            @endisset
            <a href="{{ route('scholarships.show', $sch->id) }}" class="btn btn-grad rounded-pill w-100 mt-auto py-2">View Details <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </article>
    </div>
@empty
    <div class="col-12"><div class="alert alert-info text-center rounded-4 py-4 mb-0">No scholarships are currently available.</div></div>
@endforelse
