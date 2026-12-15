@extends('layouts.teacher')
@section('title', 'Enter Marks - ' . $student->name . ' | Scholarship System')
@section('page-title', 'Enter Marks')
@section('role-content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card p-4">
            @php $maxPerQuestion = $maxPerQuestion ?? 100; $schedule = \App\Services\ScholarshipWorkflowService::scheduleFor($panel ?? null); @endphp
            <h4 class="page-heading mb-2"><i class="fa-solid fa-user-graduate me-2 text-primary"></i>Enter Marks for {{ $student->name }}</h4>
            <p class="text-muted small mb-4">
                Panel: <strong>{{ ($panel ?? null)?->panel_name ?? '—' }}</strong>
                · Interview: {{ $schedule['date'] ?? 'Date to be confirmed' }}{{ $schedule['time'] ? ', ' . $schedule['time'] : '' }}
                @if(($panel ?? null)?->interview_location) · <i class="fa-solid fa-location-dot text-danger"></i> {{ $panel->interview_location }}@endif
                @if(($panel ?? null)?->university) · <i class="fa-solid fa-building-columns"></i> {{ $panel->university->name }}@endif
                · Each question is marked out of <strong>{{ $maxPerQuestion }}</strong> (total {{ 3 * $maxPerQuestion }}).
            </p>

            <form method="POST" action="{{ route('teacher.marks.store') }}" id="marks-form">
                @csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}">

                <div class="alert {{ ($existingMarks && $existingMarks->isComplete()) ? 'alert-success' : 'alert-warning' }}" id="assessment-status">
                    @if($existingMarks && $existingMarks->isComplete())
                        <i class="fa-solid fa-circle-check me-1"></i> Assessment complete (3/3 questions marked).
                    @elseif($existingMarks && $existingMarks->markedCount() > 0)
                        <i class="fa-solid fa-hourglass-half me-1"></i> Assessment incomplete — {{ $existingMarks->markedCount() }}/3 marked
                        (pending: Q{{ implode(', Q', $existingMarks->pendingQuestions()) }}).
                    @else
                        <i class="fa-solid fa-circle-info me-1"></i> Not assessed yet — enter a mark for each question you assess.
                        Leave a field blank to keep it unassessed; enter 0 only when zero was actually awarded.
                    @endif
                </div>

                <div class="mb-3">
                    <label class="form-label" for="q1">Appearance (Out of {{ $maxPerQuestion }})</label>
                    <input id="q1" type="number" name="q1" class="form-control mark-input @error('q1') is-invalid @enderror" min="0" max="{{ $maxPerQuestion }}" placeholder="Blank = not assessed; 0 = awarded zero" data-question="1" value="{{ old('q1', $existingMarks->q1 ?? '') }}">
                    @error('q1')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="q2">Introduce Yourself (Out of {{ $maxPerQuestion }})</label>
                    <input id="q2" type="number" name="q2" class="form-control mark-input @error('q2') is-invalid @enderror" min="0" max="{{ $maxPerQuestion }}" placeholder="Blank = not assessed; 0 = awarded zero" data-question="2" value="{{ old('q2', $existingMarks->q2 ?? '') }}">
                    @error('q2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-4">
                    <label class="form-label" for="q3">Academic Strengths &amp; Achievements (Out of {{ $maxPerQuestion }})</label>
                    <input id="q3" type="number" name="q3" class="form-control mark-input @error('q3') is-invalid @enderror" min="0" max="{{ $maxPerQuestion }}" placeholder="Blank = not assessed; 0 = awarded zero" data-question="3" value="{{ old('q3', $existingMarks->q3 ?? '') }}">
                    @error('q3')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="{{ route('teacher.marks.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
                    <button class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-paper-plane me-1"></i> Submit Marks</button>
                </div>
            </form>

            @if ($existingMarks)
                <div class="mt-4">
                    <div class="d-flex justify-content-between small mb-1"><span><strong>Total Marks Entered:</strong> {{ $existingMarks->total }} / {{ 3 * $maxPerQuestion }}</span><span>{{ $existingMarks->markedCount() }}/3 questions assessed</span></div>
                    <div class="progress" style="height:12px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: {{ ($existingMarks->markedCount()/3)*100 }}%"></div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    var inputs = document.querySelectorAll('.mark-input');
    var status = document.getElementById('assessment-status');
    var form = document.getElementById('marks-form');
    function refresh() {
        var pending = [];
        inputs.forEach(function (input) {
            if (input.value.trim() === '') pending.push('Q' + input.dataset.question);
        });
        var marked = 3 - pending.length;
        if (pending.length === 0) {
            status.className = 'alert alert-success';
            status.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Assessment complete (3/3 questions marked).';
        } else if (marked > 0) {
            status.className = 'alert alert-warning';
            status.innerHTML = '<i class="fa-solid fa-hourglass-half me-1"></i> Assessment incomplete — ' + marked + '/3 marked (pending: ' + pending.join(', ') + '). Saving now keeps it incomplete.';
        } else {
            status.className = 'alert alert-warning';
            status.innerHTML = '<i class="fa-solid fa-circle-info me-1"></i> No questions marked yet.';
        }
        return pending.length === 0;
    }
    inputs.forEach(function (input) { input.addEventListener('input', function () { refresh(); }); });
    refresh();
    form.addEventListener('submit', function (event) {
        if (!refresh() && !window.confirm('This assessment is incomplete and will be saved as incomplete. Continue?')) {
            event.preventDefault();
        }
    });
})();
</script>
@endsection
