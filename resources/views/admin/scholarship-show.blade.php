@extends('layouts.admin')
@section('title', $scholarship->name . ' | Scholarship System')
@section('page-title', 'Scholarship Details')
@php
    // Shared scholarships are changed by the Super Admin only.
    $sharedLocked = auth()->user()->isUniversityAdmin() && $scholarship->universities->count() > 1;
    $ownUniversityId = auth()->user()->isUniversityAdmin() ? (int) auth()->user()->university_id : null;
@endphp

@push('styles')
<style>
    .detail-label { color: #64748b; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px; display: block; }
    .detail-value { color: #1e293b; font-weight: 600; }
    .detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
</style>
@endpush

@section('role-content')

<div class="page-header mb-6">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1>{{ $scholarship->name }}</h1>
            <p style="color: #64748b; margin: 0;">View and manage scholarship details</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            @unless($sharedLocked)
            <a href="{{ route($routePrefix . '.scholarships.edit', $scholarship->id) }}" class="btn btn-outline-warning"><i class="fa-solid fa-pen me-1"></i> Edit</a>
            @endunless
            <a href="{{ route($routePrefix . '.scholarships.index') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Overview Section -->
        <div class="card mb-4">
            <div class="card-body p-5">
                <h5 class="fw-bold mb-4" style="color: #1e293b; padding-bottom: 12px; border-bottom: 2px solid #e2e8f0;">
                    <i class="fa-solid fa-circle-info me-2" style="color: #60a5fa;"></i>Overview
                </h5>
                <div class="detail-grid">
                    <div>
                        <span class="detail-label">Scholarship Code</span>
                        <span class="detail-value">{{ $scholarship->scholarship_code ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Status</span>
                        <span class="badge" style="background: 
                            @if($scholarship->status === 'published') #dcfce7; color: #166534;
                            @elseif($scholarship->status === 'draft') #f1f5f9; color: #64748b;
                            @elseif($scholarship->status === 'unpublished') #fef3c7; color: #92400e;
                            @else #e2e8f0; color: #475569; @endif
                        ">{{ ucfirst($scholarship->status) }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Category</span>
                        <span class="detail-value">{{ $scholarship->category?->name ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Type</span>
                        <span class="detail-value">{{ $scholarship->scholarship_type ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Funding Type</span>
                        <span class="detail-value">{{ $scholarship->funding_type ? ucfirst($scholarship->funding_type) : '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Applications</span>
                        <span class="detail-value"><span class="badge bg-info">{{ $scholarship->applications->count() }}</span></span>
                    </div>
                    <div>
                        <span class="detail-label">{{ $scholarship->universities->count() > 1 ? 'Universities (shared)' : 'University' }}</span>
                        <span class="detail-value">{{ $scholarship->universities->isNotEmpty() ? $scholarship->universityNames() : 'Unassigned' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Academic Session</span>
                        <span class="detail-value">{{ $scholarship->academicSession?->name ?? '—' }}</span>
                    </div>
                </div>
                @if($scholarship->description)
                    <hr style="margin-top: 20px; margin-bottom: 20px;">
                    <div>
                        <span class="detail-label">Description</span>
                        <p style="color: #1e293b; margin: 0; margin-top: 4px;">{{ $scholarship->description }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Funding & Benefits -->
        <div class="card mb-4">
            <div class="card-body p-5">
                <h5 class="fw-bold mb-4" style="color: #1e293b; padding-bottom: 12px; border-bottom: 2px solid #e2e8f0;">
                    <i class="fa-solid fa-credit-card me-2" style="color: #10b981;"></i>Funding & Benefits
                </h5>
                <div class="detail-grid">
                    <div>
                        <span class="detail-label">Scholarship Amount</span>
                        <span class="detail-value">{{ $scholarship->scholarship_amount ? 'Rs. ' . number_format((float) $scholarship->scholarship_amount) : '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Tuition Coverage</span>
                        <span class="detail-value">{{ $scholarship->tuition_coverage !== null ? $scholarship->tuition_coverage . '%' : '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Monthly Stipend</span>
                        <span class="detail-value">{{ $scholarship->monthly_stipend ? 'Rs. ' . number_format((float) $scholarship->monthly_stipend) : '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Duration</span>
                        <span class="detail-value">{{ $scholarship->duration ? $scholarship->duration . ' months' : '—' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Eligibility Criteria -->
        <div class="card mb-4">
            <div class="card-body p-5">
                <h5 class="fw-bold mb-4" style="color: #1e293b; padding-bottom: 12px; border-bottom: 2px solid #e2e8f0;">
                    <i class="fa-solid fa-medal me-2" style="color: #f59e0b;"></i>Eligibility Criteria
                </h5>
                <div class="detail-grid">
                    <div>
                        <span class="detail-label">Minimum CGPA</span>
                        <span class="detail-value">{{ $scholarship->min_cgpa ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Maximum Income</span>
                        <span class="detail-value">{{ $scholarship->max_income ? 'Rs. ' . number_format($scholarship->max_income) : '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Minimum Semester</span>
                        <span class="detail-value">{{ $scholarship->min_semester ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="detail-label">Maximum Age</span>
                        <span class="detail-value">{{ $scholarship->max_age ?? '—' }}</span>
                    </div>
                    <div class="col-12">
                        <span class="detail-label">Strict Eligibility Enforcement</span>
                        <span class="detail-value">{{ $scholarship->eligibility_strict ? 'Enforced (ineligible students blocked)' : 'Advisory only' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Application Window -->
        <div class="card mb-4">
            <div class="card-body p-5">
                <h5 class="fw-bold mb-4" style="color: #1e293b; padding-bottom: 12px; border-bottom: 2px solid #e2e8f0;">
                    <i class="fa-solid fa-calendar me-2" style="color: #0891b2;"></i>Application Window
                </h5>
                <div class="mb-3">
                    <span class="detail-label">Opening Date</span>
                    <span class="detail-value">{{ $scholarship->application_opening_date ? $scholarship->application_opening_date->format('d M Y') : 'No restriction' }}</span>
                </div>
                <div class="mb-3">
                    <span class="detail-label">Closing Date</span>
                    <span class="detail-value">{{ $scholarship->application_closing_date ? $scholarship->application_closing_date->format('d M Y') : 'No restriction' }}</span>
                </div>
                <div class="mb-3">
                    <span class="detail-label">Seats</span>
                    @if($scholarship->universities->isEmpty())
                        <span class="detail-value">{{ $scholarship->available_seats ?? 'Unlimited' }}</span>
                    @else
                        <table class="table table-sm mb-0 mt-1" data-testid="seats-by-university">
                            <thead><tr><th>University</th><th>Seats</th><th>Selected</th><th>Remaining</th></tr></thead>
                            <tbody>
                            @foreach($scholarship->universities as $u)
                                @continue($ownUniversityId && $u->id !== $ownUniversityId)
                                @php
                                    $seats = $u->pivot->available_seats;
                                    $selected = $scholarship->selectedSeatsCount($u->id);
                                @endphp
                                <tr>
                                    <td>{{ $u->name }}</td>
                                    <td>{{ $seats ?? 'Unlimited' }}</td>
                                    <td>{{ $selected }}</td>
                                    <td>{{ $seats === null ? 'Unlimited' : max(0, $seats - $selected) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                <div>
                    <span class="detail-label">Required Documents</span>
                    @forelse((array) ($scholarship->required_documents ?? []) as $doc)
                        <span class="badge bg-info rounded-pill me-1 mb-2">{{ ucfirst($doc) }}</span>
                    @empty
                        <span class="text-muted">None specified</span>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Status Actions -->
        <div class="card">
            <div class="card-body p-5">
                <h5 class="fw-bold mb-4" style="color: #1e293b; padding-bottom: 12px; border-bottom: 2px solid #e2e8f0;">
                    <i class="fa-solid fa-cog me-2" style="color: #64748b;"></i>Actions
                </h5>
                <div style="display: grid; gap: 10px;">
                    @if($sharedLocked)
                        <p class="small text-muted mb-0">This scholarship is shared with other universities, so only the Super Admin can change, publish or delete it. You manage your own university's applications, interviews and merit list.</p>
                    @else
                    @if($scholarship->status !== 'published')
                        <form method="POST" action="{{ route($routePrefix . '.scholarships.publish', $scholarship->id) }}">
                            @csrf
                            <button class="btn btn-success w-100" type="submit"><i class="fa-solid fa-upload me-1"></i> Publish</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route($routePrefix . '.scholarships.unpublish', $scholarship->id) }}">
                            @csrf
                            <button class="btn btn-outline-warning w-100" type="submit"><i class="fa-solid fa-eye-slash me-1"></i> Unpublish</button>
                        </form>
                    @endif
                    @if($scholarship->status !== 'archived')
                        <form method="POST" action="{{ route($routePrefix . '.scholarships.archive', $scholarship->id) }}" onsubmit="return confirm('Archive this scholarship?')">
                            @csrf
                            <button class="btn btn-outline-secondary w-100" type="submit"><i class="fa-solid fa-box-archive me-1"></i> Archive</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route($routePrefix . '.scholarships.destroy', $scholarship->id) }}" onsubmit="return confirm('Delete permanently?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger w-100" type="submit"><i class="fa-solid fa-trash me-1"></i> Delete</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
