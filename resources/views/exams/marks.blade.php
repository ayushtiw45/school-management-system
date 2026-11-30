@extends('layouts.app')
@section('title', 'Marks · '.$exam->name.' · '.$section->schoolClass->name.' - '.$section->name)
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
    <a href="{{ route('exams.show', $exam) }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i> {{ $exam->name }}</a>
    <span class="small text-muted">Type the marks. Use <strong>A</strong> for absent. Leave empty if not taken yet. The cursor moves down with Enter.</span>
    <a href="{{ route('exams.results', [$exam, $section]) }}" class="btn btn-sm btn-outline-secondary ms-auto">Result</a>
</div>
<form method="POST" action="{{ route('exams.marks.save', [$exam, $section]) }}" class="card">
    @csrf
    <div class="table-responsive" style="max-height:70vh">
        <table class="table table-sm table-bordered mb-0 align-middle marks-grid">
            <thead class="table-light" style="position:sticky;top:0;z-index:2"><tr><th style="min-width:180px">Student</th>
                @foreach($subjects as $sub)<th class="text-center" style="min-width:90px">{{ $sub->subject?->name }}<div class="small fw-normal text-muted">/ {{ $sub->max_marks + 0 }}</div></th>@endforeach</tr></thead>
            <tbody>
            @foreach($students as $r => $s)
                <tr><td class="text-nowrap"><span class="text-muted small">{{ $s->roll_no ?: '—' }}</span> {{ $s->full_name }}</td>
                    @foreach($subjects as $c => $sub)
                        @php($m = $marks[$s->id][$sub->id] ?? null)
                        <td class="p-1"><input name="m[{{ $s->id }}][{{ $sub->id }}]" value="{{ $m ? ($m->absent ? 'A' : $m->marks + 0) : '' }}" class="form-control form-control-sm text-center mk" inputmode="decimal" autocomplete="off" data-max="{{ $sub->max_marks + 0 }}" data-r="{{ $r }}" data-c="{{ $c }}" aria-label="{{ $s->full_name }} {{ $sub->subject?->name }}"></td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white text-end position-sticky bottom-0"><button class="btn btn-primary px-4"><i class="bi bi-check2"></i> Save marks</button></div>
</form>
@push('scripts')
<script>
(function () {
    const cells = [...document.querySelectorAll('.mk')];
    const at = (r, c) => cells.find(i => +i.dataset.r === r && +i.dataset.c === c);
    const check = i => { const v = i.value.trim().toUpperCase(); const bad = v !== '' && !['A', 'AB', 'ABS'].includes(v) && (isNaN(v) || +v < 0 || +v > +i.dataset.max); i.classList.toggle('is-invalid', bad); };
    cells.forEach(i => {
        i.addEventListener('input', () => check(i)); check(i);
        i.addEventListener('keydown', e => {
            const r = +i.dataset.r, c = +i.dataset.c;
            const go = (rr, cc) => { const n = at(rr, cc); if (n) { e.preventDefault(); n.focus(); n.select(); } };
            if (e.key === 'Enter' || e.key === 'ArrowDown') go(r + 1, c);
            else if (e.key === 'ArrowUp') go(r - 1, c);
        });
    });
})();
</script>
@endpush
@endsection
