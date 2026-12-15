@extends('layouts.admin')
@section('title', 'Interview Assignments | Scholarship System')
@section('page-title', 'Interview Assignments')

@section('role-content')

<div class="page-header mb-4">
    <h1 style="font-size: 1.5rem; margin-bottom: 4px;">Interview Assignments</h1>
    <p style="color: #64748b; margin: 0;">Assign approved students to interview panels and panelists, and manage interview schedules. Application approval only makes a student eligible for interview — it is not a final scholarship award.</p>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Please fix the following:</strong>
        <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Search and filters --}}
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.teacher-panels.create') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search student</label>
                <input type="text" name="q" class="form-control" placeholder="Student name or email" value="{{ request('q') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">University</label>
                <select name="university_id" class="form-select">
                    <option value="">All universities</option>
                    @foreach ($universities as $university)
                        <option value="{{ $university->id }}" {{ (string) request('university_id') === (string) $university->id ? 'selected' : '' }}>{{ $university->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Scholarship</label>
                <select name="scholarship_id" class="form-select">
                    <option value="">All scholarships</option>
                    @foreach ($scholarships as $scholarship)
                        <option value="{{ $scholarship->id }}" {{ (string) request('scholarship_id') === (string) $scholarship->id ? 'selected' : '' }}>{{ $scholarship->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-magnifying-glass me-1"></i> Filter</button>
                <a href="{{ route('admin.teacher-panels.create') }}" class="btn btn-outline-secondary w-100 mt-1">Clear</a>
            </div>
        </form>
    </div>
</div>

{{-- A. Students awaiting assignment --}}
<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Approved Students Awaiting Interview Assignment</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Student Email</th>
                    <th>University</th>
                    <th>Scholarship</th>
                    <th>Application Status</th>
                    <th>Assignment Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($awaiting as $application)
                    <tr @if ($selectedApplication && (int) $selectedApplication->id === (int) $application->id) class="table-active" @endif>
                        <td class="fw-semibold">{{ $application->student?->name }}</td>
                        <td>{{ $application->student?->email }}</td>
                        <td>{{ $application->student?->studentProfile?->university?->name ?? $application->scholarship?->university?->name ?? '—' }}</td>
                        <td>{{ $application->scholarship?->name }}</td>
                        <td><span class="badge bg-success">{{ $application->status }}</span></td>
                        <td><span class="badge bg-secondary">Awaiting Assignment</span></td>
                        <td>
                            <a class="btn btn-sm btn-primary" href="{{ route('admin.teacher-panels.create', array_merge(request()->only(['q', 'university_id', 'scholarship_id']), ['application_id' => $application->id])) }}#assign-form">
                                <i class="fa-solid fa-user-plus me-1"></i> Select / Assign for Interview
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            No approved students are awaiting interview assignment.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Assignment form --}}
<div class="card mb-4" id="assign-form">
    <div class="card-header"><h5 class="mb-0">Select Panel and Panelist</h5></div>
    <div class="card-body">
        @if ($panels->isEmpty())
            <div class="alert alert-warning">
                No interview panel exists yet. <a href="{{ route('admin.panels.create') }}">Create a panel first</a>, then return here to assign students.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.interview-assignments.store') }}" id="interview-assign-form">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="assign-application">Approved Student <span class="text-danger">*</span></label>
                    <select name="application_id" id="assign-application" class="form-select js-confirm-source @error('application_id') is-invalid @enderror" required>
                        <option value="">Choose an approved student...</option>
                        @foreach ($awaiting as $application)
                            <option value="{{ $application->id }}"
                                data-student="{{ $application->student?->name }}"
                                data-scholarship="{{ $application->scholarship?->name }}"
                                data-university="{{ $application->student?->studentProfile?->university?->name ?? $application->scholarship?->university?->name }}"
                                {{ (string) old('application_id', $selectedApplication?->id) === (string) $application->id ? 'selected' : '' }}>
                                {{ $application->student?->name }} — {{ $application->scholarship?->name }}
                            </option>
                        @endforeach
                        @if ($selectedApplication && !$awaiting->contains('id', $selectedApplication->id))
                            <option value="{{ $selectedApplication->id }}" selected
                                data-student="{{ $selectedApplication->student?->name }}"
                                data-scholarship="{{ $selectedApplication->scholarship?->name }}"
                                data-university="{{ $selectedApplication->student?->studentProfile?->university?->name ?? $selectedApplication->scholarship?->university?->name }}">
                                {{ $selectedApplication->student?->name }} — {{ $selectedApplication->scholarship?->name }}
                            </option>
                        @endif
                    </select>
                    @error('application_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="assign-panel">Interview Panel <span class="text-danger">*</span></label>
                    <select name="panel_id" id="assign-panel" class="form-select js-panel-select js-confirm-source @error('panel_id') is-invalid @enderror" required>
                        <option value="">Choose a panel...</option>
                        @foreach ($panels as $panel)
                            <option value="{{ $panel->id }}" {{ (string) old('panel_id', request('panel_id')) === (string) $panel->id ? 'selected' : '' }}>
                                {{ $panel->panel_name }}
                                @if ($panel->panel_date) · {{ $panel->panel_date->format('d M Y') }} @endif
                                @if ($panel->interview_location) · {{ $panel->interview_location }} @endif
                                @if ($panel->university) · {{ $panel->university->name }} @endif
                                ({{ $panel->panel_start ? \Carbon\Carbon::parse($panel->panel_start)->format('h:i A') : '—' }} - {{ $panel->panel_end ? \Carbon\Carbon::parse($panel->panel_end)->format('h:i A') : '—' }})
                                — {{ $panel->teacherPanels->count() }} panelist(s)
                            </option>
                        @endforeach
                    </select>
                    @error('panel_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div class="form-text" id="assign-panel-teachers-help">Only panelists of the selected panel can be assigned. Add panelists on the <a href="{{ route('admin.panels.index') }}#assign-panelist">Panels</a> page.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="assign-teacher">Panelist <span class="text-danger">*</span></label>
                    <select name="teacher_id" id="assign-teacher" class="form-select js-confirm-source @error('teacher_id') is-invalid @enderror" required>
                        <option value="">Select a panel first...</option>
                    </select>
                    @error('teacher_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Interview Schedule (panel level)</label>
                    <div class="row g-2">
                        <div class="col-4">
                            <input type="date" name="panel_date" id="assign-panel-date" class="form-select js-confirm-source @error('panel_date') is-invalid @enderror" value="{{ old('panel_date') }}" aria-label="Interview date">
                        </div>
                        <div class="col-4">
                            <input type="time" name="panel_start" id="assign-panel-start" class="form-select js-confirm-source @error('panel_start') is-invalid @enderror" value="{{ old('panel_start') }}" aria-label="Interview start time">
                        </div>
                        <div class="col-4">
                            <input type="time" name="panel_end" id="assign-panel-end" class="form-select js-confirm-source @error('panel_end') is-invalid @enderror" value="{{ old('panel_end') }}" aria-label="Interview end time">
                        </div>
                    </div>
                    @error('panel_end')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div class="form-text">Prefilled from the selected panel. The end time must be later than the start time.</div>
                </div>
            </div>

            <div class="alert alert-info mt-3 mb-3" id="assign-confirmation">
                <strong>Confirm assignment:</strong>
                <span id="conf-student">—</span> ·
                Scholarship: <span id="conf-scholarship">—</span> ·
                University: <span id="conf-university">—</span> ·
                Panel: <span id="conf-panel">—</span> ·
                Panelist: <span id="conf-teacher">—</span> ·
                Date: <span id="conf-date">—</span> ·
                Time: <span id="conf-time">—</span>
            </div>

            <button type="submit" class="btn btn-success" {{ $panels->isEmpty() ? 'disabled' : '' }}>
                <i class="fa-solid fa-circle-check me-1"></i> Confirm Assignment
            </button>
        </form>
    </div>
</div>

{{-- B. Assigned students --}}
<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Assigned Students</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Scholarship</th>
                    <th>Panel</th>
                    <th>Assigned Panelist</th>
                    <th>Interview Date</th>
                    <th>Interview Time</th>
                    <th>Assignment Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($assigned as $assignment)
                    @php
                        $panel = $assignment->resolvedPanel();
                        $scholarshipName = $assignment->student?->applications?->firstWhere('status', 'Approved')?->scholarship?->name ?? '—';
                        $scheduled = $panel && $panel->panel_date && $panel->panel_start && $panel->panel_end;
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $assignment->student?->name }}</td>
                        <td>{{ $scholarshipName }}</td>
                        <td>{{ $panel?->panel_name ?? '—' }}@include('partials.panel-place', ['panel' => $panel])</td>
                        <td>{{ $assignment->teacher?->name ?? '—' }}</td>
                        <td>{{ $panel?->panel_date ? $panel->panel_date->format('d M Y') : '—' }}</td>
                        <td>{{ $panel && $panel->panel_start && $panel->panel_end ? \Carbon\Carbon::parse($panel->panel_start)->format('h:i A') . ' - ' . \Carbon\Carbon::parse($panel->panel_end)->format('h:i A') : '—' }}</td>
                        <td>
                            @if ($scheduled)
                                <span class="badge bg-success">Scheduled</span>
                            @else
                                <span class="badge bg-warning text-dark">Awaiting Schedule</span>
                            @endif
                        </td>
                        <td>
                            <details>
                                <summary class="btn btn-sm btn-outline-primary">View / Manage</summary>
                                <div class="mt-2 small">
                                    <div class="mb-2">
                                        <strong>Details:</strong> {{ $assignment->student?->name }} ({{ $assignment->student?->email }}) ·
                                        {{ $assignment->student?->studentProfile?->university?->name ?? '—' }} ·
                                        {{ $scholarshipName }} ·
                                        Panel: {{ $panel?->panel_name ?? '—' }} ·
                                        Panelist: {{ $assignment->teacher?->name ?? '—' }}
                                    </div>

                                    <form method="POST" action="{{ route('admin.interview-assignments.update', $assignment) }}" class="row g-1 align-items-end mb-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-auto">
                                            <label class="form-label mb-0">Panel</label>
                                            <select name="panel_id" class="form-select form-select-sm js-panel-select">
                                                @foreach ($panels as $optionPanel)
                                                    <option value="{{ $optionPanel->id }}" {{ $panel && (int) $panel->id === (int) $optionPanel->id ? 'selected' : '' }}>{{ $optionPanel->panel_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-auto">
                                            <label class="form-label mb-0">Panelist</label>
                                            <select name="teacher_id" class="form-select form-select-sm js-teacher-select">
                                                @foreach ($teachers as $teacher)
                                                    <option value="{{ $teacher->id }}" {{ (int) $assignment->teacher_id === (int) $teacher->id ? 'selected' : '' }}>{{ $teacher->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-auto">
                                            <button type="submit" class="btn btn-sm btn-primary">Reassign</button>
                                        </div>
                                    </form>

                                    <form method="POST" action="{{ route('admin.interview-assignments.update', $assignment) }}" class="row g-1 align-items-end mb-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-auto">
                                            <label class="form-label mb-0">Date</label>
                                            <input type="date" name="panel_date" class="form-control form-control-sm" value="{{ $panel?->panel_date?->format('Y-m-d') }}">
                                        </div>
                                        <div class="col-auto">
                                            <label class="form-label mb-0">Start</label>
                                            <input type="time" name="panel_start" class="form-control form-control-sm" value="{{ $panel?->panel_start ? \Carbon\Carbon::parse($panel->panel_start)->format('H:i') : '' }}">
                                        </div>
                                        <div class="col-auto">
                                            <label class="form-label mb-0">End</label>
                                            <input type="time" name="panel_end" class="form-control form-control-sm" value="{{ $panel?->panel_end ? \Carbon\Carbon::parse($panel->panel_end)->format('H:i') : '' }}">
                                        </div>
                                        <div class="col-auto">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Update Schedule</button>
                                        </div>
                                    </form>

                                    <form method="POST" action="{{ route('admin.interview-assignments.destroy', $assignment) }}" onsubmit="return confirm('Cancel this interview assignment? Completed interview marks are preserved as history.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel Assignment</button>
                                    </form>
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No students have been assigned to an interview yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var panelsData = @json($panelsData);

    function fillTeacherSelect(panelSelect, teacherSelect) {
        var panel = panelsData[panelSelect.value];
        var current = teacherSelect.value;
        teacherSelect.innerHTML = '';
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = panel ? 'Choose a panelist...' : 'Select a panel first...';
        teacherSelect.appendChild(placeholder);
        if (panel) {
            panel.teachers.forEach(function (teacher) {
                var option = document.createElement('option');
                option.value = teacher.id;
                option.textContent = teacher.name;
                if (String(teacher.id) === String(current)) {
                    option.selected = true;
                }
                teacherSelect.appendChild(option);
            });
            if (panel.teachers.length === 0) {
                placeholder.textContent = 'No panelists assigned to this panel yet';
            }
        }
    }

    function formatTime(value) {
        if (!value) return '';
        var parts = value.split(':');
        var hour = parseInt(parts[0], 10);
        var suffix = hour >= 12 ? 'PM' : 'AM';
        hour = hour % 12 || 12;
        return hour + ':' + parts[1] + ' ' + suffix;
    }

    function updateConfirmation() {
        var studentSelect = document.getElementById('assign-application');
        var panelSelect = document.getElementById('assign-panel');
        var teacherSelect = document.getElementById('assign-teacher');
        var studentOption = studentSelect.options[studentSelect.selectedIndex];
        var teacherOption = teacherSelect.options[teacherSelect.selectedIndex];
        var panel = panelsData[panelSelect.value];
        var dateValue = document.getElementById('assign-panel-date').value;
        var startValue = document.getElementById('assign-panel-start').value;
        var endValue = document.getElementById('assign-panel-end').value;

        document.getElementById('conf-student').textContent = studentOption && studentSelect.value ? (studentOption.dataset.student || studentOption.textContent) : '—';
        document.getElementById('conf-scholarship').textContent = studentOption && studentSelect.value ? (studentOption.dataset.scholarship || '—') : '—';
        document.getElementById('conf-university').textContent = studentOption && studentSelect.value ? (studentOption.dataset.university || '—') : '—';
        document.getElementById('conf-panel').textContent = panel ? panel.name : '—';
        document.getElementById('conf-teacher').textContent = teacherOption && teacherSelect.value ? teacherOption.textContent : '—';
        document.getElementById('conf-date').textContent = dateValue || (panel ? panel.dateLabel : '') || '—';
        document.getElementById('conf-time').textContent = (formatTime(startValue) && formatTime(endValue))
            ? formatTime(startValue) + ' - ' + formatTime(endValue)
            : ((panel && panel.start) ? formatTime(panel.start) + ' - ' + formatTime(panel.end) : '—');
    }

    var assignPanel = document.getElementById('assign-panel');
    var assignTeacher = document.getElementById('assign-teacher');
    if (assignPanel && assignTeacher) {
        var oldTeacher = @json((string) old('teacher_id', ''));
        fillTeacherSelect(assignPanel, assignTeacher);
        if (oldTeacher) {
            assignTeacher.value = oldTeacher;
        }
        assignPanel.addEventListener('change', function () {
            fillTeacherSelect(assignPanel, assignTeacher);
            var panel = panelsData[assignPanel.value];
            if (panel) {
                document.getElementById('assign-panel-date').value = panel.date;
                document.getElementById('assign-panel-start').value = panel.start;
                document.getElementById('assign-panel-end').value = panel.end;
            }
            updateConfirmation();
        });
        document.querySelectorAll('.js-confirm-source').forEach(function (element) {
            element.addEventListener('change', updateConfirmation);
            element.addEventListener('input', updateConfirmation);
        });
        updateConfirmation();
    }

    document.querySelectorAll('form').forEach(function (form) {
        var panelSelect = form.querySelector('.js-panel-select:not(#assign-panel)');
        var teacherSelect = form.querySelector('.js-teacher-select');
        if (panelSelect && teacherSelect) {
            fillTeacherSelect(panelSelect, teacherSelect);
            panelSelect.addEventListener('change', function () {
                fillTeacherSelect(panelSelect, teacherSelect);
            });
        }
    });
})();
</script>

@endsection
