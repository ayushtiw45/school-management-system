@extends('layouts.app')
@section('title', 'Send Announcement')
@section('content')
@include('notifications.gateway-alert')
@php
    $kindLabels = ['holiday' => ['bi-calendar-x', 'Holiday'], 'ptm' => ['bi-people', 'Parent-Teacher Meeting'], 'exam' => ['bi-pencil-square', 'Exam'], 'custom' => ['bi-chat-dots', 'Own message']];
    $dlt = $gateway['fast2sms'];
    $kinds = $dlt ? array_merge($smsTypes, ['custom']) : ['custom', 'holiday', 'ptm', 'exam'];
    $kind = old('kind', $kinds[0]);
@endphp
<form method="POST" action="{{ route('notifications.announce.send') }}" class="card" style="max-width:760px">
    @csrf
    <div class="card-body row g-3">
        <div class="col-12">
            <label class="form-label required">What is it about?</label>
            <div class="d-flex flex-wrap gap-2">
                @foreach($kinds as $k)
                    <input type="radio" class="btn-check" name="kind" id="k-{{ $k }}" value="{{ $k }}" @checked($kind === $k)>
                    <label class="btn btn-outline-secondary" for="k-{{ $k }}"><i class="bi {{ $kindLabels[$k][0] }}"></i> {{ $kindLabels[$k][1] }}</label>
                @endforeach
            </div>
            @if($dlt)<div class="form-text">SMS can only go in the formats approved by the telecom operators. "Own message" goes by WhatsApp only.</div>@endif
            @error('kind')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label">Send to</label>
            <select name="class_id" id="aClass" class="form-select"><option value="">All parents (active students)</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(old('class_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Section</label>
            <select name="section_id" class="form-select" data-sections-for="#aClass" data-all-label="All sections"><option value="">All sections</option></select>
        </div>
        <div class="col-md-4">
            <label class="form-label required">Channel</label>
            <select name="channel" id="aChannel" class="form-select">@foreach(['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'both' => 'SMS + WhatsApp'] as $v => $l)<option value="{{ $v }}" @selected(old('channel', 'sms') === $v)>{{ $l }}</option>@endforeach</select>
        </div>

        <div class="col-md-4 f f-holiday f-ptm f-exam"><label class="form-label required">Date</label><input type="date" name="date" value="{{ old('date') }}" class="form-control"></div>
        <div class="col-md-8 f f-holiday"><label class="form-label required">Reason</label><input name="reason" value="{{ old('reason') }}" maxlength="30" class="form-control" placeholder="e.g. Diwali"></div>
        <div class="col-md-4 f f-ptm"><label class="form-label required">Time</label><input name="time" value="{{ old('time') }}" maxlength="20" class="form-control" placeholder="e.g. 10:00 AM"></div>
        <div class="col-md-8 f f-exam"><label class="form-label required">Exam name</label><input name="exam" value="{{ old('exam') }}" maxlength="30" class="form-control" placeholder="e.g. Half Yearly"></div>

        <div class="col-12 f f-custom">
            <label class="form-label required">Message</label>
            <textarea name="message" rows="5" maxlength="1000" class="form-control" id="msg" placeholder="Dear Parent, school will remain closed on ... - {school}">{{ old('message') }}</textarea>
            <div class="form-text d-flex"><span>You can use {student}, {class}, {school}.</span><span class="ms-auto" id="len">0</span></div>
        </div>
        <div class="col-12 f f-holiday f-ptm f-exam">
            <label class="form-label">Parents will get</label>
            <div class="border rounded-3 p-3 bg-light small" id="preview"></div>
            <div class="form-text" id="pvLen"></div>
        </div>
        <div class="col-12 small text-muted">One message per parent mobile (siblings get one).@if($dlt) Every SMS uses 1 credit.@endif</div>
    </div>
    <div class="card-footer text-end"><button class="btn btn-primary" onclick="return confirm('Send this announcement?')"><i class="bi bi-send"></i> Send Announcement</button></div>
</form>
@push('scripts')
<script>
(function () {
    const tpl = @json(collect($templates)->only(['holiday', 'ptm', 'exam'])), school = @json((string) \App\Models\Setting::get('school_name'));
    const f = n => document.querySelector('[name=' + n + ']');
    const m = document.getElementById('msg'), l = document.getElementById('len');
    const upd = () => l.textContent = m.value.length + ' characters' + (m.value.length > 160 ? ' (' + Math.ceil(m.value.length / 153) + ' SMS)' : '');
    m.addEventListener('input', upd); upd();
    function kind() { const c = document.querySelector('input[name=kind]:checked'); return c ? c.value : 'custom'; }
    function fmt(d) { if (!d) return '..'; const [y, mo, da] = d.split('-'); return da + '-' + mo + '-' + y; }
    function preview() {
        const k = kind();
        document.querySelectorAll('.f').forEach(el => el.hidden = !el.classList.contains('f-' + k));
        if (!tpl[k]) return;
        const vals = {school: school || 'School', date: fmt(f('date').value), reason: f('reason').value || '..', time: f('time').value || '..', exam: f('exam').value || '..', student: '(student)', class: '(class)'};
        let i = 0;
        const text = tpl[k].text.replace(/\{#\w+#\}/g, () => { const key = tpl[k].vars[i++]; return (vals[key] ?? '').toString().slice(0, 30); });
        document.getElementById('preview').textContent = text;
        document.getElementById('pvLen').textContent = text.length + ' characters · ' + (text.length <= 160 ? 1 : Math.ceil(text.length / 153)) + ' SMS credit per parent';
    }
    document.querySelectorAll('input[name=kind], [name=date], [name=reason], [name=time], [name=exam]').forEach(el => el.addEventListener('input', preview));
    document.querySelectorAll('input[name=kind]').forEach(el => el.addEventListener('change', () => {
        if (@json($dlt) && kind() === 'custom') document.getElementById('aChannel').value = 'whatsapp';
        preview();
    }));
    preview();
})();
</script>
@endpush
@endsection
