@extends('layouts.student')
@section('title', 'Merit Results | Scholarship System')
@section('page-title', 'Merit Results')
@section('role-content')
<div class="mb-3">
    <h4 class="mb-1"><i class="fa-solid fa-ranking-star me-1 text-primary"></i> Merit Results</h4>
    <p class="text-muted small mb-0">Only published results for your own applications are shown here. Unpublished merit lists are not visible to students.</p>
</div>

@if($entries->isEmpty())
    <div class="alert alert-info"><i class="fa-solid fa-circle-info me-1"></i> No published results yet. Your application status is visible on your dashboard.</div>
@else
<div class="card p-0 overflow-hidden"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Scholarship</th><th>Rank</th><th>Academic %</th><th>Interview %</th><th>Final Score</th><th>Assessment</th><th>Selection Result</th><th>Published</th></tr></thead>
    <tbody>
    @foreach($entries as $entry)
        @php $dec = $entry->currentDecision; @endphp
        <tr>
            <td class="fw-semibold">{{ $entry->meritList->scholarship?->name ?? '—' }} <span class="text-muted small">(v{{ $entry->meritList->version }})</span></td>
            <td>{{ $entry->merit_rank ?? '—' }}</td>
            <td>{{ $entry->academic_percentage ?? '—' }}</td>
            <td>{{ $entry->interview_percentage ?? '—' }}</td>
            <td class="fw-bold">{{ $entry->final_merit_score ?? '—' }}</td>
            <td><span class="badge bg-{{ $entry->assessment_status === 'complete' ? 'success' : 'warning' }}">{{ ucfirst($entry->assessment_status) }}</span></td>
            <td>
                @if($dec)
                    <span class="badge bg-{{ match($dec->decision) { 'selected' => 'success', 'waiting_list' => 'warning', 'disqualified' => 'danger', default => 'secondary' } }}">{{ str_replace('_', ' ', ucfirst($dec->decision)) }}</span>
                @else
                    <span class="text-muted small">Result published — no selection decision recorded</span>
                @endif
            </td>
            <td class="small">{{ $entry->meritList->published_at?->format('d M Y') }}</td>
        </tr>
    @endforeach
    </tbody>
</table></div></div>
@endif
@endsection
