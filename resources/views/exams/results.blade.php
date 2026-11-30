@extends('layouts.app')
@section('title', 'Result · '.$exam->name.' · '.$section->schoolClass->name.' - '.$section->name)
@section('content')
@php($pass = $rows->where('result', 'Pass')->count())
@php($fail = $rows->where('result', 'Fail')->count())
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('exams.show', $exam) }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i> {{ $exam->name }}</a>
    <a href="{{ route('exams.marks', [$exam, $section]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Marks</a>
    <span class="small"><span class="badge text-bg-success">{{ $pass }}</span> pass · <span class="badge text-bg-danger">{{ $fail }}</span> fail</span>
    <div class="ms-auto d-flex gap-2">
        <a href="{{ route('exams.report-cards', [$exam, $section]) }}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-printer"></i> All report cards</a>
        <a href="{{ route('exams.admit-cards', [$exam, $section]) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-person-badge"></i> Admit cards</a>
        <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print list</button>
    </div>
</div>
<div class="card">
    <div class="table-responsive"><table class="table table-sm table-bordered mb-0 align-middle text-center small">
        <thead class="table-light"><tr><th class="text-start">Student</th>@foreach($subjects as $sub)<th>{{ $sub->subject?->name }}<div class="fw-normal text-muted">/{{ $sub->max_marks + 0 }}</div></th>@endforeach<th>Total</th><th>%</th><th>Grade</th><th>Rank</th><th>Result</th><th></th></tr></thead>
        <tbody>
        @foreach($rows->sortBy(fn ($r) => $r['rank'] ?? 9999) as $r)
            <tr>
                <td class="text-start text-nowrap">{{ $r['student']->roll_no ? $r['student']->roll_no.'. ' : '' }}{{ $r['student']->full_name }}</td>
                @foreach($subjects as $sub)
                    @php($c = $r['cells'][$sub->id])
                    <td class="{{ $c['absent'] || ($c['marks'] !== null && $c['marks'] < (float) $sub->pass_marks) ? 'text-danger fw-semibold' : '' }}">{{ $c['absent'] ? 'AB' : ($c['marks'] !== null ? $c['marks'] + 0 : '—') }}</td>
                @endforeach
                <td class="fw-semibold">{{ $r['total'] + 0 }}/{{ $r['max'] + 0 }}</td><td>{{ $r['percent'] ?? '—' }}</td><td class="fw-semibold">{{ $r['grade'] }}</td><td>{{ $r['rank'] ?? '—' }}</td>
                <td><span class="badge {{ $r['result'] === 'Pass' ? 'text-bg-success' : ($r['result'] === 'Fail' ? 'text-bg-danger' : 'text-bg-light border') }}">{{ $r['result'] }}</span></td>
                <td><a href="{{ route('exams.report-cards', [$exam, $section, 'student' => $r['student']->id]) }}" target="_blank" title="Report card"><i class="bi bi-file-earmark-text"></i></a></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-footer small text-muted">Rank is given only when all marks of a student are entered. Equal totals share a rank.</div>
</div>
@endsection
