@extends('layouts.app')
@section('title', 'Student Attendance')
@section('content')
<form class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control" style="max-width:190px" onchange="this.form.submit()" data-tour="att-date" aria-label="Date">
    <span class="text-muted small">{{ $date->format('l') }}@if($date->isSunday()) · <span class="text-warning">Sunday</span>@endif</span>
    <span class="ms-auto small text-muted">Tap a class to mark attendance. Everyone starts as present: just tap the absent ones.</span>
</form>
@forelse($classes as $class)
    @if($class->sections->count())
    <div class="mb-3">
        <div class="small fw-semibold text-muted text-uppercase mb-1" style="letter-spacing:.06em">{{ $class->name }}</div>
        <div class="row g-2">
            @foreach($class->sections as $sec)
                @php($total = (int) ($students[$sec->id] ?? 0))
                @php($m = $marked[$sec->id] ?? null)
                <div class="col-6 col-md-4 col-xl-3">
                    <a href="{{ route('attendance.sheet', ['section_id' => $sec->id, 'date' => $date->toDateString()]) }}" class="card h-100 text-decoration-none text-body {{ $m ? 'border-success' : '' }}">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex align-items-center"><span class="fw-semibold">{{ $class->name }} - {{ $sec->name }}</span>
                                @if($m)<i class="bi bi-check-circle-fill text-success ms-auto"></i>@elseif($total)<span class="badge text-bg-warning ms-auto">Not marked</span>@endif</div>
                            <div class="small text-muted">{{ $total }} student(s)@if($m) · <span class="text-danger">{{ (int) $m->absent }} absent</span>@endif</div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
    @endif
@empty
    <div class="alert alert-light border">Add classes and sections first.</div>
@endforelse
@endsection
