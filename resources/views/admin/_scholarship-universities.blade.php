{{--
    Universities & seats for a scholarship. Super Admin can assign one
    scholarship to several universities with a seat count for each
    (blank = unlimited). A university admin works only with their own
    university; shared scholarships are managed by the Super Admin.
--}}
@php
    $editing = isset($scholarship) && $scholarship->exists;
    $assigned = $editing ? $scholarship->universities->keyBy('id') : collect();
    $oldUniversities = old('universities');
    $applicationCounts = $editing
        ? $scholarship->applications()->selectRaw('university_id, COUNT(*) as total')->groupBy('university_id')->pluck('total', 'university_id')
        : collect();
@endphp
<div class="card mb-4">
    <div class="card-body">
        <div class="form-section-title">
            <i class="fa-solid fa-building-columns"></i>
            <span>Universities &amp; Seats</span>
        </div>

        @if(auth()->user()->isUniversityAdmin())
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">University</label>
                    <div class="p-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                        <strong>{{ auth()->user()->university?->name ?? 'Not assigned' }}</strong>
                        <div class="small text-muted mt-2">Scholarships you create belong to your university. The Super Admin can share a scholarship with other universities.</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Seats</label>
                    <input type="number" min="0" name="available_seats" class="form-control"
                           value="{{ old('available_seats', $editing ? $scholarship->seatsFor((int) auth()->user()->university_id) : '') }}">
                    <div class="form-text">Blank = unlimited. 0 closes selection.</div>
                    @error('available_seats')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div>
        @else
            <input type="hidden" name="universities_submitted" value="1">
            <p class="text-muted small mb-2">Tick every university whose students may apply. Each university reviews its own applicants, gets its own merit list and uses its own seats. Leave all unticked for an unassigned scholarship (hidden from students).</p>
            @error('universities')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th style="width:40px"></th><th>University</th><th style="width:180px">Seats</th><th class="text-muted small">Applications</th></tr></thead>
                    <tbody>
                    @foreach($universities ?? [] as $u)
                        @php
                            $isChecked = is_array($oldUniversities)
                                ? !empty($oldUniversities[$u->id]['assigned'])
                                : $assigned->has($u->id);
                            $seatValue = is_array($oldUniversities)
                                ? ($oldUniversities[$u->id]['seats'] ?? '')
                                : ($assigned->get($u->id)?->pivot?->available_seats ?? '');
                        @endphp
                        <tr>
                            <td><input class="form-check-input" type="checkbox" name="universities[{{ $u->id }}][assigned]" value="1" id="uni{{ $u->id }}" @checked($isChecked)></td>
                            <td><label for="uni{{ $u->id }}" class="mb-0">{{ $u->name }}</label>@if(!$u->isActive()) <span class="badge bg-secondary">Inactive</span>@endif</td>
                            <td>
                                <input type="number" min="0" class="form-control form-control-sm" name="universities[{{ $u->id }}][seats]" value="{{ $seatValue }}" placeholder="Unlimited">
                                @error('universities.' . $u->id . '.seats')<div class="text-danger small">{{ $message }}</div>@enderror
                            </td>
                            <td class="small text-muted">{{ $applicationCounts[$u->id] ?? 0 }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Academic Session</label>
                <select name="academic_session_id" id="scholarshipSession" class="form-select">
                    <option value="">No specific session</option>
                    @foreach($academicSessions ?? [] as $s)
                        <option value="{{ $s->id }}" data-university="{{ $s->university_id }}" @selected((string) old('academic_session_id', $scholarship->academic_session_id ?? '') === (string) $s->id)>{{ $s->name }} ({{ $s->university?->name }})</option>
                    @endforeach
                </select>
                <div class="form-text">Sessions belong to one university, so a session can only be set when the scholarship has exactly one university.</div>
                @error('academic_session_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        </div>

        @if($editing && $scholarship->applications()->exists())
            <div class="mt-3 p-3" style="border-left: 4px solid #f59e0b; background:#fffbeb;">
                <p class="small mb-2">This scholarship has {{ $scholarship->applications()->count() }} application(s). Removing a university that has applications needs confirmation. Existing applications are never moved: they stay with the university the student applied through.</p>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="confirm_move" value="1" id="confirmMove" @checked(old('confirm_move'))>
                    <label class="form-check-label fw-semibold" for="confirmMove">I confirm removing a university that has applications</label>
                </div>
                @error('confirm_move')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            </div>
        @endif
    </div>
</div>
