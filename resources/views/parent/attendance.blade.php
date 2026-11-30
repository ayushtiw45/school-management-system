@extends('parent.layout')
@section('title', 'Attendance')
@section('content')
@php($colors = ['present' => 'bg-success', 'absent' => 'bg-danger', 'late' => 'bg-warning', 'leave' => 'bg-secondary'])
@php($att = $rows->filter(fn ($r) => \App\Models\StudentAttendance::attended($r->status))->count())
<div class="p-card mb-3">
    <form class="d-flex align-items-center gap-2 mb-3"><span class="fw-semibold me-auto">{{ $student->first_name }}</span><input type="month" name="month" value="{{ $month->format('Y-m') }}" max="{{ now()->format('Y-m') }}" class="form-control form-control-sm" style="max-width:170px" onchange="this.form.submit()"></form>
    <div class="d-flex gap-3 small mb-3"><span><strong>{{ $att }}</strong> {{ __('present') }}</span><span class="text-danger"><strong>{{ $rows->where('status', 'absent')->count() }}</strong> {{ __('absent') }}</span><span class="muted">{{ $rows->count() ? round($att / $rows->count() * 100).'%' : '—' }}</span></div>
    <div class="d-grid text-center small" style="grid-template-columns:repeat(7,1fr);gap:6px">
        @foreach(['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $d)<div class="muted fw-semibold">{{ $d }}</div>@endforeach
        @for($i = 1; $i < $month->dayOfWeekIso; $i++)<div></div>@endfor
        @for($d = 1; $d <= $month->daysInMonth; $d++)
            @php($r = $rows[$d] ?? null)
            <div class="rounded-3 py-2 {{ $r ? $colors[$r->status].' text-white' : 'bg-light' }}" title="{{ $r ? \App\Models\StudentAttendance::STATUSES[$r->status] : '' }}">{{ $d }}</div>
        @endfor
    </div>
    <div class="d-flex flex-wrap gap-3 small muted mt-3">@foreach(\App\Models\StudentAttendance::STATUSES as $k => $l)<span><span class="d-inline-block rounded-circle {{ $colors[$k] }}" style="width:10px;height:10px"></span> {{ __($l) }}</span>@endforeach</div>
</div>
@endsection
