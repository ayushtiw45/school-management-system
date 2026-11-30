@extends('layouts.app')
@section('title', 'Exams & Results')
@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white d-flex align-items-center"><strong>Exams</strong>@if($session)<span class="small text-muted ms-2">Session {{ $session->name }}</span>@endif</div>
            <div class="list-group list-group-flush">
                @forelse($exams as $e)
                    <a href="{{ route('exams.show', $e) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                        <i class="bi bi-journal-check fs-4 text-primary"></i>
                        <div class="me-auto"><div class="fw-semibold">{{ $e->name }}</div><div class="small text-muted">{{ $e->dateLabel() ?: 'No dates' }} · {{ $e->subjects_count }} subject entries</div></div>
                        @if($e->published)<span class="badge text-bg-success">Results published</span>@endif
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>
                @empty
                    <div class="list-group-item text-center text-muted py-4">No exams yet.@if($canManage) Create the first one on the right.@endif</div>
                @endforelse
            </div>
        </div>
        <div class="small text-muted mt-2">Steps: 1. create the exam · 2. choose the subjects of each class (max and pass marks, date) · 3. teachers enter marks · 4. print results, report cards and admit cards.</div>
    </div>
    @if($canManage)
    <div class="col-lg-4">
        <form method="POST" action="{{ route('exams.store') }}" class="card p-3 mb-3">
            @csrf
            <h2 class="h6 fw-bold">New exam</h2>
            <input name="name" class="form-control mb-2" placeholder="e.g. Half Yearly Exam" required value="{{ old('name') }}" list="examNames">
            <datalist id="examNames"><option>Unit Test 1</option><option>Half Yearly Exam</option><option>Unit Test 2</option><option>Annual Exam</option><option>Pre-Board</option></datalist>
            <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small mb-0">From</label><input type="date" name="start_date" class="form-control form-control-sm"></div><div class="col-6"><label class="form-label small mb-0">To</label><input type="date" name="end_date" class="form-control form-control-sm"></div></div>
            <button class="btn btn-primary"><i class="bi bi-plus"></i> Create exam</button>
        </form>
        <form method="POST" action="{{ route('exams.scale') }}" class="card p-3">
            @csrf
            <h2 class="h6 fw-bold">Grade scale</h2>
            <p class="small text-muted mb-2">Percentage from → grade. Used on results and report cards.</p>
            @php($rows = array_slice(array_pad(array_map(null, array_keys($scale), array_values($scale)), 10, [null, null]), 0, 10))
            <div class="row g-1">
                @foreach($rows as $i => [$min, $g])
                    <div class="col-6 d-flex gap-1 align-items-center"><input type="number" name="min[{{ $i }}]" value="{{ $min }}" min="0" max="100" class="form-control form-control-sm" placeholder="%"><span class="small">→</span><input name="grade[{{ $i }}]" value="{{ $g }}" maxlength="5" class="form-control form-control-sm" placeholder="Grade"></div>
                @endforeach
            </div>
            <label class="form-label small mt-2 mb-0">Note printed on report cards (optional)</label>
            <input name="report_card_note" value="{{ \App\Models\Setting::get('report_card_note') }}" maxlength="200" class="form-control form-control-sm" placeholder="e.g. School reopens on 1 April">
            <button class="btn btn-sm btn-outline-secondary mt-2">Save grade scale</button>
        </form>
    </div>
    @endif
</div>
@endsection
