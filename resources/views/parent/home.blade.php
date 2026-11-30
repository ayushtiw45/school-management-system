@extends('parent.layout')
@section('title', $student->full_name)
@section('content')
<div class="p-card mb-3 d-flex align-items-center gap-3">
    @if($student->photo)<img src="{{ route('parent.photo', [$school, $student->id]) }}" alt="" style="width:56px;height:56px;border-radius:50%;object-fit:cover">@else<span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light" style="width:56px;height:56px"><i class="bi bi-person fs-3 muted"></i></span>@endif
    <div><div class="fw-bold fs-5">{{ $student->full_name }}</div><div class="small muted">{{ $student->class_label }} · {{ __('Student ID') }} {{ $student->student_code ?: $student->admission_no }}</div></div>
</div>
<div class="row g-3 mb-3">
    <div class="col-6"><a href="{{ route('parent.fees', $school) }}" class="p-card d-block text-decoration-none text-reset h-100">
        <div class="small muted">{{ __('Fees due') }}</div><div class="fs-4 fw-bold {{ $overdue > 0 ? 'text-danger' : '' }}">₹{{ number_format($due, 0) }}</div>
        <div class="small {{ $overdue > 0 ? 'text-danger' : 'muted' }}">{{ $overdue > 0 ? __('₹:amount overdue', ['amount' => number_format($overdue, 0)]) : __('Nothing overdue') }}</div></a></div>
    <div class="col-6"><a href="{{ route('parent.attendance', $school) }}" class="p-card d-block text-decoration-none text-reset h-100">
        <div class="small muted">{{ __('Attendance this month') }}</div><div class="fs-4 fw-bold">{{ $attendance[1] ? round($attendance[0] / $attendance[1] * 100).'%' : '—' }}</div>
        <div class="small muted">{{ __(':a of :b days', ['a' => $attendance[0], 'b' => $attendance[1]]) }}</div></a></div>
</div>
@if($due > 0)<a href="{{ route('parent.fees', $school) }}" class="btn btn-brand btn-lg w-100 mb-3"><i class="bi bi-credit-card"></i> {{ \App\Services\SchoolPayments::ready() ? __('Pay fees') : __('See fees') }}</a>@endif
@if($exam)
    <a href="{{ route('parent.report-card', [$school, $exam]) }}" class="p-card d-flex align-items-center gap-3 mb-3 text-decoration-none text-reset">
        <i class="bi bi-journal-check fs-3" style="color:#FF4B32"></i><div class="me-auto"><div class="fw-semibold">{{ __(':exam result is out', ['exam' => $exam->name]) }}</div><div class="small muted">{{ __('Tap to see the report card') }}</div></div><i class="bi bi-chevron-right muted"></i>
    </a>
@endif
@if($messages->count())
<div class="p-card mb-3">
    <div class="fw-semibold mb-2">{{ __('Messages from school') }}</div>
    @foreach($messages as $m)<div class="small border-top pt-2 mt-2"><div class="muted">{{ $m->created_at->format('d M, h:i A') }}</div>{{ $m->message }}</div>@endforeach
</div>
@endif
@if($payments->count())
<div class="p-card">
    <div class="fw-semibold mb-2">{{ __('Recent payments') }}</div>
    @foreach($payments as $p)<a href="{{ route('parent.receipt', [$school, $p]) }}" class="d-flex small border-top pt-2 mt-2 text-decoration-none text-reset"><span>{{ $p->payment_date->format('d M Y') }} · {{ $p->receipt_no }}</span><span class="ms-auto fw-semibold">₹{{ number_format($p->amount, 0) }}</span></a>@endforeach
</div>
@endif
@endsection
