@extends('layouts.app')
@section('title', 'Attendance Register · '.$section->schoolClass->name.' - '.$section->name)
@section('content')
@php($colors = ['present' => 'text-success', 'absent' => 'text-danger fw-bold', 'late' => 'text-warning', 'leave' => 'text-secondary'])
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('attendance.sheet', ['section_id' => $section->id]) }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i> Mark attendance</a>
    <form class="d-flex gap-2"><input type="hidden" name="section_id" value="{{ $section->id }}"><input type="month" name="month" value="{{ $month->format('Y-m') }}" class="form-control form-control-sm" onchange="this.form.submit()"></form>
    <button class="btn btn-sm btn-outline-secondary ms-auto" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<div class="card">
    <div class="card-header bg-white"><strong>{{ $section->schoolClass->name }} - {{ $section->name }}</strong> · {{ $month->format('F Y') }} <span class="small text-muted">· P present, A absent, L late, LV leave</span></div>
    <div class="table-responsive"><table class="table table-sm table-bordered mb-0 small text-center align-middle" style="font-size:.78rem">
        <thead class="table-light"><tr><th class="text-start">Student</th>@foreach($days as $d)<th class="{{ $d->isSunday() ? 'table-secondary' : '' }}" style="min-width:26px">{{ $d->day }}<div class="fw-normal text-muted">{{ substr($d->format('D'), 0, 2) }}</div></th>@endforeach<th>Present</th><th>Absent</th><th>%</th></tr></thead>
        <tbody>
        @foreach($students as $s)
            @php($r = $rows[$s->id] ?? collect())
            @php($att = $r->filter(fn ($x) => \App\Models\StudentAttendance::attended($x->status))->count())
            @php($abs = $r->where('status', 'absent')->count())
            <tr><td class="text-start text-nowrap">{{ $s->roll_no ? $s->roll_no.'. ' : '' }}{{ $s->full_name }}</td>
                @foreach($days as $d)@php($x = $r[$d->day] ?? null)<td class="{{ $d->isSunday() ? 'table-secondary' : '' }} {{ $x ? $colors[$x->status] : '' }}">{{ $x ? \App\Models\StudentAttendance::SHORT[$x->status] : '' }}</td>@endforeach
                <td>{{ $att }}</td><td class="text-danger">{{ $abs }}</td><td class="fw-semibold">{{ $r->count() ? round($att / $r->count() * 100) : '—' }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endsection
