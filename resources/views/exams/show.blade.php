@extends('layouts.app')
@section('title', $exam->name)
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('exams.index') }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i> Exams</a>
    <span class="text-muted small">{{ $exam->dateLabel() }}</span>
    @if($canManage)
        <form method="POST" action="{{ route('exams.publish', $exam) }}" class="ms-auto">@csrf<button class="btn btn-sm {{ $exam->published ? 'btn-success' : 'btn-outline-success' }}"><i class="bi {{ $exam->published ? 'bi-eye' : 'bi-eye-slash' }}"></i> {{ $exam->published ? 'Results published' : 'Publish results' }}</button></form>
        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editExam"><i class="bi bi-pencil"></i> Edit</button>
    @endif
</div>
@if($canManage)
<div class="collapse mb-3" id="editExam"><div class="card card-body">
    <form method="POST" action="{{ route('exams.update', $exam) }}" class="row g-2 align-items-end">@csrf @method('PUT')
        <div class="col-md-4"><label class="form-label small">Name</label><input name="name" value="{{ $exam->name }}" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><label class="form-label small">From</label><input type="date" name="start_date" value="{{ $exam->start_date?->toDateString() }}" class="form-control form-control-sm"></div>
        <div class="col-md-3"><label class="form-label small">To</label><input type="date" name="end_date" value="{{ $exam->end_date?->toDateString() }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Save</button></div>
    </form>
    <form method="POST" action="{{ route('exams.destroy', $exam) }}" class="mt-2" data-confirm="Delete {{ $exam->name }} with all its marks?">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">Delete this exam</button></form>
</div></div>
@endif
@foreach($classes as $class)
    @php($n = (int) ($subjectCount[$class->id] ?? 0))
    <div class="card mb-2">
        <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
            <div class="fw-semibold" style="min-width:110px">{{ $class->name }}</div>
            <span class="badge {{ $n ? 'text-bg-light border' : 'text-bg-warning' }}">{{ $n ? $n.' subjects' : 'No subjects yet' }}</span>
            @if($canManage)<a href="{{ route('exams.setup', [$exam, $class]) }}" class="btn btn-sm btn-link">{{ $n ? 'Change subjects' : 'Choose subjects' }}</a>@endif
            <div class="ms-auto d-flex flex-wrap gap-2">
                @foreach($class->sections as $sec)
                    @php($total = (int) ($students[$sec->id] ?? 0) * $n)
                    @php($done = (int) ($marksCount[$sec->id] ?? 0))
                    <div class="btn-group btn-group-sm">
                        <a href="{{ $n ? route('exams.marks', [$exam, $sec]) : '#' }}" class="btn btn-outline-primary {{ $n ? '' : 'disabled' }}" title="Enter marks">{{ $sec->name }} · Marks <span class="badge {{ $total && $done >= $total ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $done }}/{{ $total }}</span></a>
                        <a href="{{ $n ? route('exams.results', [$exam, $sec]) : '#' }}" class="btn btn-outline-secondary {{ $n ? '' : 'disabled' }}" title="Results">Result</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endforeach
@endsection
