{{-- Scholarship progress tracker. $progress from ScholarshipWorkflowService::studentProgress().
     Only stages backed by real records are marked done; future stages stay "upcoming". --}}
@once
@push('styles')
<style>
    .progress-steps { list-style: none; padding: 0; margin: 0; }
    .progress-steps li { display: flex; gap: 12px; padding: 0 0 14px 0; position: relative; }
    .progress-steps li:not(:last-child)::after { content: ''; position: absolute; left: 13px; top: 28px; bottom: 0; width: 2px; background: #e2e8f0; }
    .progress-steps .step-dot { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: .8rem; border: 2px solid #cbd5e1; background: #fff; color: #94a3b8; position: relative; z-index: 1; }
    .progress-steps .done .step-dot { background: #16a34a; border-color: #16a34a; color: #fff; }
    .progress-steps .current .step-dot { background: #fff; border-color: #2563eb; color: #2563eb; }
    .progress-steps .next .step-dot { background: #eff6ff; border: 2px dashed #2563eb; color: #2563eb; }
    .progress-steps .failed .step-dot { background: #dc2626; border-color: #dc2626; color: #fff; }
    .progress-steps .skipped { opacity: .45; }
    .progress-steps .step-label { font-weight: 600; color: #1e293b; font-size: .92rem; }
    .progress-steps .upcoming .step-label, .progress-steps .skipped .step-label { color: #94a3b8; font-weight: 500; }
    .progress-steps .step-note { font-size: .8rem; color: #64748b; }
</style>
@endpush
@endonce
<ol class="progress-steps" aria-label="Scholarship progress">
    @foreach($progress['stages'] as $i => $stage)
        <li class="{{ $stage['state'] }}" data-stage="{{ $stage['key'] }}" data-state="{{ $stage['state'] }}">
            <span class="step-dot">
                @switch($stage['state'])
                    @case('done')<i class="fa-solid fa-check"></i>@break
                    @case('failed')<i class="fa-solid fa-xmark"></i>@break
                    @case('current')<i class="fa-solid fa-circle" style="font-size:.5rem"></i>@break
                    @default {{ $i + 1 }}
                @endswitch
            </span>
            <div>
                <div class="step-label">{{ $stage['label'] }}
                    @if($stage['state'] === 'current')<span class="badge bg-primary-subtle text-primary border ms-1" style="font-size:.65rem">In progress</span>@endif
                    @if($stage['state'] === 'next')<span class="badge bg-warning-subtle text-warning-emphasis border ms-1" style="font-size:.65rem">Next step</span>@endif
                </div>
                @if($stage['note'])<div class="step-note">{{ $stage['note'] }}</div>@endif
            </div>
        </li>
    @endforeach
</ol>
