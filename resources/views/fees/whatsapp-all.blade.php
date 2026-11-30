@extends('layouts.app')
@section('title', 'WhatsApp fee reminders')
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('fees.pending', request()->only('upto', 'class_id', 'section_id')) }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i> Pending fees</a>
    <span class="small text-muted">{{ $list->count() }} parent(s) with dues up to {{ $upto->format('d M Y') }}. Tap <strong>Send</strong>: WhatsApp opens with the message ready, press send there, come back and tap the next one. Free, from your own WhatsApp.</span>
</div>
<div class="card mb-2"><div class="card-body py-2 d-flex align-items-center gap-3">
    <div class="progress flex-grow-1" style="height:10px"><div class="progress-bar bg-success" id="waBar" style="width:0"></div></div>
    <span class="small"><strong id="waDone">0</strong> / {{ $list->count() }} sent</span>
    <button class="btn btn-sm btn-success" id="waNext" type="button"><i class="bi bi-whatsapp"></i> Send next</button>
    <button class="btn btn-sm btn-link text-muted" id="waReset" type="button">Start again</button>
</div></div>
<div class="card">
    <div class="list-group list-group-flush">
        @forelse($list as $i => $x)
            @php($s = $x['student'])
            <div class="list-group-item d-flex align-items-center gap-2 wa-row" data-i="{{ $i }}">
                <div class="me-auto" style="min-width:0"><span class="fw-semibold">{{ $s->full_name }}</span> <span class="small text-muted">{{ $s->class_label }} · +{{ \App\Services\MessageGateway::normalize($s->parent_phone, 'whatsapp') }}</span></div>
                <span class="fw-semibold text-danger">₹{{ number_format((float) $s->due_amount, 0) }}</span>
                <a href="{{ $x['link'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success wa-send" data-i="{{ $i }}"><i class="bi bi-whatsapp"></i> Send</a>
            </div>
        @empty
            <div class="list-group-item text-center text-muted py-4">No parents with a valid mobile number have dues.</div>
        @endforelse
    </div>
</div>
@push('scripts')
<script>
(function () {
    const key = @json($key), total = {{ $list->count() }};
    let sent = []; try { sent = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) {}
    const save = () => { try { localStorage.setItem(key, JSON.stringify(sent)); } catch (e) {} };
    const paint = () => {
        document.querySelectorAll('.wa-row').forEach(r => { const on = sent.includes(+r.dataset.i); r.classList.toggle('bg-success-subtle', on); const b = r.querySelector('.wa-send'); b.classList.toggle('btn-success', on); b.classList.toggle('btn-outline-success', !on); b.innerHTML = on ? '<i class="bi bi-check2"></i> Sent' : '<i class="bi bi-whatsapp"></i> Send'; });
        waDone.textContent = sent.length; waBar.style.width = (total ? sent.length / total * 100 : 0) + '%';
    };
    document.querySelectorAll('.wa-send').forEach(a => a.addEventListener('click', () => { const i = +a.dataset.i; if (!sent.includes(i)) sent.push(i); save(); setTimeout(paint, 300); }));
    waNext.addEventListener('click', () => { const next = [...document.querySelectorAll('.wa-send')].find(a => !sent.includes(+a.dataset.i)); if (next) next.click(); });
    waReset.addEventListener('click', () => { sent = []; save(); paint(); });
    paint();
})();
</script>
@endpush
@endsection
