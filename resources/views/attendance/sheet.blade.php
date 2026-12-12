@extends('layouts.app')
@section('title', 'Attendance · '.$section->schoolClass->name.' - '.$section->name)
@section('content')
@php($canEdit = auth()->user()->canMarkAttendance())
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('attendance.index', ['date' => $date->toDateString()]) }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i> Classes</a>
    <form class="d-flex gap-2"><input type="hidden" name="section_id" value="{{ $section->id }}"><input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control form-control-sm" onchange="this.form.submit()"></form>
    <a href="{{ route('attendance.register', ['section_id' => $section->id, 'month' => $date->format('Y-m')]) }}" class="btn btn-sm btn-outline-secondary ms-auto"><i class="bi bi-table"></i> Monthly register</a>
</div>
@if($existing->count())<div class="alert alert-light border small py-2"><i class="bi bi-check-circle text-success"></i> Already marked for {{ $date->format('d M Y') }}. You can change it and save again.</div>@endif
@php($absentNow = $existing->where('status', 'absent'))
@if($absentNow->count())
    <div class="card mb-3 border-danger-subtle"><div class="card-body py-2 small">
        <strong class="text-danger">{{ $absentNow->count() }} absent</strong> — free WhatsApp message to parents:
        @foreach($students->whereIn('id', $absentNow->pluck('student_id')) as $s)
            @php($wa = \App\Services\NotificationService::whatsappLink($s->parent_phone, 'Dear Parent, '.$s->full_name.' was absent from school today ('.$date->format('d-m-Y').'). - '.\App\Models\Setting::get('school_name')))
            @if($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0 ms-1 mb-1"><i class="bi bi-whatsapp"></i> {{ $s->first_name }}</a>@endif
        @endforeach
    </div></div>
@endif
<form method="POST" action="{{ route('attendance.save') }}" id="attForm">
    @csrf
    <input type="hidden" name="section_id" value="{{ $section->id }}"><input type="hidden" name="date" value="{{ $date->toDateString() }}">
    <div class="card">
        <div class="card-header bg-white d-flex flex-wrap align-items-center gap-2">
            <strong>{{ $section->schoolClass->name }} - {{ $section->name }}</strong><span class="text-muted small">{{ $date->format('D, d M Y') }}</span>
            <span class="ms-auto small"><span class="badge text-bg-success" id="cP">0</span> present · <span class="badge text-bg-danger" id="cA">0</span> absent · <span class="badge text-bg-warning" id="cL">0</span> late/leave</span>
            @if($canEdit)<button type="button" class="btn btn-sm btn-outline-success" id="allP" data-tour="att-all">All present</button>@endif
        </div>
        <div class="list-group list-group-flush">
            @forelse($students as $s)
                @php($st = $existing[$s->id]->status ?? 'present')
                <div class="list-group-item d-flex flex-wrap align-items-center gap-2 py-2 att-row">
                    <div class="me-auto" style="min-width:0"><span class="text-muted small me-1">{{ $s->roll_no ?: '—' }}</span><span class="fw-semibold">{{ $s->full_name }}</span></div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Attendance of {{ $s->full_name }}">
                        @foreach(['present' => ['P', 'success'], 'absent' => ['A', 'danger'], 'late' => ['Late', 'warning'], 'leave' => ['Leave', 'secondary']] as $k => [$lb, $c])
                            <input type="radio" class="btn-check att" name="status[{{ $s->id }}]" id="s{{ $s->id }}{{ $k }}" value="{{ $k }}" @checked($st === $k) @disabled(! $canEdit) autocomplete="off">
                            <label class="btn btn-outline-{{ $c }} px-3" for="s{{ $s->id }}{{ $k }}">{{ $lb }}</label>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="list-group-item text-center text-muted py-4">No active students in this section.</div>
            @endforelse
        </div>
        @if($canEdit && $students->count())
        <div class="card-footer bg-white d-flex flex-wrap align-items-center gap-3 position-sticky bottom-0">
            @if($smsReady)
                <div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="notify" value="1" id="notify" checked><label class="form-check-label small" for="notify">Send SMS to parents of absent students <span class="text-muted">(1 credit each · {{ number_format($credits) }} left)</span></label></div>
            @endif
            <button class="btn btn-primary ms-auto px-4" data-tour="att-save"><i class="bi bi-check2"></i> Save attendance</button>
        </div>
        @endif
    </div>
</form>
@push('scripts')
<script>
(function () {
    const f = document.getElementById('attForm');
    const count = () => {
        const v = [...f.querySelectorAll('.att:checked')].map(i => i.value);
        cP.textContent = v.filter(x => x === 'present').length; cA.textContent = v.filter(x => x === 'absent').length; cL.textContent = v.filter(x => x === 'late' || x === 'leave').length;
    };
    f.addEventListener('change', count); count();
    const all = document.getElementById('allP');
    if (all) all.addEventListener('click', () => { f.querySelectorAll('.att[value=present]').forEach(i => i.checked = true); count(); });
})();
</script>
@endpush
@endsection
