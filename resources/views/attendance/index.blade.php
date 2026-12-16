@extends('layouts.app')
@section('title', 'Student Attendance')
@section('content')
<form class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control" style="max-width:190px" onchange="this.form.submit()" data-tour="att-date" aria-label="Date">
    <span class="text-muted small">{{ $date->format('l') }}@if($date->isSunday()) · <span class="text-warning">Sunday</span>@endif</span>
    <span class="ms-auto small text-muted">Tap a class to mark attendance. Everyone starts as present: just tap the absent ones.</span>
</form>
@if($mine->count())
    <div class="mb-3">
        <div class="small fw-semibold text-uppercase mb-1" style="letter-spacing:.06em;color:#FF4B32"><i class="bi bi-star-fill"></i> Your class</div>
        <div class="row g-2">
            @foreach($mine as $sec)
                @include('attendance.partials.card', ['class' => $sec->schoolClass ?? $classes->firstWhere('id', $sec->school_class_id)])
            @endforeach
        </div>
    </div>
@endif
@forelse($classes as $class)
    @if($class->sections->count())
    <div class="mb-3">
        <div class="small fw-semibold text-muted text-uppercase mb-1" style="letter-spacing:.06em">{{ $class->name }}</div>
        <div class="row g-2">
            @foreach($class->sections as $sec)
                @include('attendance.partials.card')
            @endforeach
        </div>
    </div>
    @endif
@empty
    <div class="alert alert-light border">Add classes and sections first.</div>
@endforelse
@endsection
