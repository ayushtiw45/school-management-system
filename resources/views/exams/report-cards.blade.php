@extends('layouts.print')
@section('title', 'Report cards · '.$exam->name)
@push('styles')
<style>.rc-grid td, .rc-grid th { text-align:center; } .rc-grid td:first-child, .rc-grid th:first-child { text-align:left; } .rc-photo { width:80px; height:96px; object-fit:cover; border:1px solid #ccc; }</style>
@endpush
@section('content')
@foreach($rows as $r)
    @php($s = $r['student'])
    @php([$present, $marked] = \App\Services\Results::attendance($s, $exam))
    <div class="sheet" style="page-break-after:always">
        @include('partials.school-head', ['docTitle' => 'Report Card · '.$exam->name.($exam->session ? ' · '.$exam->session->name : '')])
        <div class="d-flex gap-3 mb-3">
            <table class="table table-sm table-bordered mb-0 flex-grow-1">
                <tr><th style="width:22%">Student</th><td>{{ $s->full_name }}</td><th style="width:18%">Student ID</th><td>{{ $s->student_code ?: $s->admission_no }}</td></tr>
                <tr><th>Class</th><td>{{ $s->class_label }}</td><th>Roll no</th><td>{{ $s->roll_no ?: '—' }}</td></tr>
                <tr><th>Father</th><td>{{ $s->father_name }}</td><th>Mother</th><td>{{ $s->mother_name }}</td></tr>
                <tr><th>Date of birth</th><td>{{ $s->dob?->format('d-m-Y') }}</td><th>Attendance</th><td>{{ $marked ? $present.' / '.$marked.' days ('.round($present / $marked * 100).'%)' : '—' }}</td></tr>
            </table>
            @if($s->photo)<img src="{{ isset($parentSchool) ? route('parent.photo', [$parentSchool, $s->id]) : route('students.photo', $s) }}" class="rc-photo" alt="">@endif
        </div>
        <table class="table table-sm table-bordered rc-grid">
            <thead class="table-light"><tr><th>Subject</th><th>Max marks</th><th>Pass marks</th><th>Marks obtained</th><th>Grade</th></tr></thead>
            <tbody>
            @foreach($subjects as $sub)
                @php($c = $r['cells'][$sub->id])
                <tr><td>{{ $sub->subject?->name }}</td><td>{{ $sub->max_marks + 0 }}</td><td>{{ $sub->pass_marks + 0 }}</td>
                    <td class="{{ $c['absent'] || ($c['marks'] !== null && $c['marks'] < (float) $sub->pass_marks) ? 'text-danger fw-bold' : '' }}">{{ $c['absent'] ? 'Absent' : ($c['marks'] !== null ? $c['marks'] + 0 : '—') }}</td><td>{{ $c['grade'] }}</td></tr>
            @endforeach
            <tr class="fw-bold"><td>Total</td><td>{{ $r['max'] + 0 }}</td><td></td><td>{{ $r['total'] + 0 }}</td><td>{{ $r['grade'] }}</td></tr>
            </tbody>
        </table>
        <div class="row g-2 text-center mb-3">
            <div class="col"><div class="border p-2"><div class="small text-muted">Percentage</div><div class="fs-5 fw-bold">{{ $r['percent'] !== null ? $r['percent'].'%' : '—' }}</div></div></div>
            <div class="col"><div class="border p-2"><div class="small text-muted">Grade</div><div class="fs-5 fw-bold">{{ $r['grade'] }}</div></div></div>
            <div class="col"><div class="border p-2"><div class="small text-muted">Rank</div><div class="fs-5 fw-bold">{{ $r['rank'] ? $r['rank'].' of '.$count : '—' }}</div></div></div>
            <div class="col"><div class="border p-2"><div class="small text-muted">Result</div><div class="fs-5 fw-bold {{ $r['result'] === 'Fail' ? 'text-danger' : 'text-success' }}">{{ $r['result'] }}</div></div></div>
        </div>
        @if($r['failed'])<p class="small"><strong>Needs improvement in:</strong> {{ implode(', ', $r['failed']) }}</p>@endif
        <p class="small mb-1"><strong>Remarks:</strong> ____________________________________________________________</p>
        @if($remarks)<p class="small text-muted">{{ $remarks }}</p>@endif
        <p class="small text-muted mb-0">Grades: @foreach(\App\Services\Results::scale() as $min => $g){{ $g }} {{ $min }}%+@if(! $loop->last), @endif @endforeach</p>
        <div class="d-flex justify-content-between align-items-end mt-4">
            <div class="text-center border-top pt-1" style="width:160px">Class teacher</div>
            <div class="text-center border-top pt-1" style="width:160px">Parent</div>
            @include('partials.signatory', ['signatoryTitle' => 'Principal'])
        </div>
    </div>
@endforeach
@endsection
