@extends('layouts.print')
@section('title', 'Admit cards · '.$exam->name)
@section('content')
@foreach($students->chunk(2) as $pair)
    <div class="sheet" style="page-break-after:always">
        @foreach($pair as $s)
            <div class="border border-2 p-3 mb-3" style="border-color:#17191C !important">
                @include('partials.school-head', ['docTitle' => 'Admit Card · '.$exam->name])
                <div class="d-flex gap-3">
                    <table class="table table-sm table-bordered mb-2 flex-grow-1">
                        <tr><th style="width:25%">Student</th><td>{{ $s->full_name }}</td></tr>
                        <tr><th>Class</th><td>{{ $s->class_label }} · Roll no {{ $s->roll_no ?: '—' }}</td></tr>
                        <tr><th>Student ID</th><td>{{ $s->student_code ?: $s->admission_no }}</td></tr>
                        <tr><th>Father</th><td>{{ $s->father_name }}</td></tr>
                    </table>
                    @if($s->photo)<img src="{{ route('students.photo', $s) }}" style="width:80px;height:96px;object-fit:cover;border:1px solid #ccc" alt="">@else<div style="width:80px;height:96px;border:1px dashed #999" class="d-flex align-items-center justify-content-center small text-muted text-center">Photo</div>@endif
                </div>
                <table class="table table-sm table-bordered small mb-2">
                    <thead class="table-light"><tr><th>Subject</th><th>Date</th><th>Time</th><th>Invigilator</th></tr></thead>
                    <tbody>@foreach($subjects as $sub)<tr><td>{{ $sub->subject?->name }}</td><td>{{ $sub->exam_date?->format('D, d M Y') ?? '—' }}</td><td>{{ $sub->exam_time ?: '—' }}</td><td style="width:22%"></td></tr>@endforeach</tbody>
                </table>
                <div class="d-flex justify-content-between align-items-end small"><span class="text-muted">Bring this card to every exam.</span>@include('partials.signatory', ['signatoryTitle' => 'Principal'])</div>
            </div>
        @endforeach
    </div>
@endforeach
@endsection
