{{-- Interview location + university of a panel, shown under its name.
     Pass either $panel (a Panel model) or $location / $university strings. --}}
@php
    $placeLocation = isset($panel) && $panel ? $panel->interview_location : ($location ?? null);
    $placeUniversity = isset($panel) && $panel ? $panel->university?->name : ($university ?? null);
@endphp
@if($placeLocation || $placeUniversity)
    <div class="small text-muted mt-1">
        @if($placeLocation)<span class="me-2"><i class="fa-solid fa-location-dot me-1 text-danger"></i>{{ $placeLocation }}</span>@endif
        @if($placeUniversity)<span><i class="fa-solid fa-building-columns me-1"></i>{{ $placeUniversity }}</span>@endif
    </div>
@endif
