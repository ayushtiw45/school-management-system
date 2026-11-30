@extends('parent.layout')
@section('title', 'Fees')
@section('content')
<div class="p-card mb-3">
    <div class="fw-semibold mb-2">{{ __('Fees due') }} · {{ $student->first_name }}</div>
    @if($dues->isEmpty())
        <div class="text-success"><i class="bi bi-check-circle-fill"></i> {{ __('No fees due. Thank you!') }}</div>
    @else
        <form id="payForm">
            @foreach($dues as $f)
                @php($late = $f->due_date && $f->due_date->lte(today()))
                <label class="d-flex align-items-center gap-2 border-top py-2">
                    @if($payOnline)<input type="checkbox" class="form-check-input mt-0 fee" value="{{ $f->id }}" data-amt="{{ $f->balance() }}" @checked($late)>@endif
                    <span class="me-auto"><span class="fw-semibold">{{ $f->title }}</span><span class="d-block small {{ $late ? 'text-danger' : 'muted' }}">{{ __('Due') }} {{ $f->due_date?->format('d M Y') ?? '—' }}{{ $late ? ' · '.__('overdue') : '' }}</span></span>
                    <span class="fw-semibold">₹{{ number_format($f->balance(), 0) }}</span>
                </label>
            @endforeach
            @if($payOnline)
                <div class="border-top pt-3 d-flex align-items-center"><span>{{ __('Selected') }}</span><span class="ms-auto fs-5 fw-bold" id="sum">₹0</span></div>
                <div class="alert alert-danger small mt-2 d-none" id="payErr"></div>
                <button type="button" class="btn btn-brand btn-lg w-100 mt-2" id="payBtn"><i class="bi bi-lock"></i> {{ __('Pay online') }}</button>
                <div class="small muted text-center mt-2">{{ __('UPI, card or net banking · secure payment by Razorpay · receipt comes at once') }}</div>
            @else
                <div class="small muted border-top pt-2">{{ __('Please pay these at the school office.') }}</div>
            @endif
        </form>
    @endif
</div>
<div class="p-card">
    <div class="fw-semibold mb-2">{{ __('Payments') }}</div>
    @forelse($payments as $p)
        <a href="{{ route('parent.receipt', [$school, $p]) }}" class="d-flex align-items-center small border-top py-2 text-decoration-none text-reset">
            <span><span class="fw-semibold">{{ $p->receipt_no }}</span><span class="d-block muted">{{ $p->payment_date->format('d M Y') }} · {{ $p->methodLabel() }}</span></span>
            <span class="ms-auto fw-semibold">₹{{ number_format($p->amount, 0) }}</span><i class="bi bi-receipt ms-2 muted"></i>
        </a>
    @empty
        <div class="small muted">{{ __('No payments yet.') }}</div>
    @endforelse
</div>
@if($payOnline && $dues->isNotEmpty())
<form method="POST" action="{{ route('parent.paid', $school) }}" id="paidForm" class="d-none">@csrf<input name="razorpay_payment_id"><input name="razorpay_order_id"><input name="razorpay_signature"></form>
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
    const boxes = [...document.querySelectorAll('.fee')], sum = document.getElementById('sum'), btn = document.getElementById('payBtn'), err = document.getElementById('payErr');
    const total = () => boxes.filter(b => b.checked).reduce((t, b) => t + parseFloat(b.dataset.amt), 0);
    const upd = () => { const t = total(); sum.textContent = '₹' + t.toLocaleString('en-IN', {maximumFractionDigits: 2}); btn.disabled = t <= 0; };
    boxes.forEach(b => b.addEventListener('change', upd)); upd();
    btn.addEventListener('click', async () => {
        btn.disabled = true; err.classList.add('d-none');
        const r = await fetch(@json(route('parent.pay', $school)), {method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content},
            body: JSON.stringify({fees: boxes.filter(b => b.checked).map(b => parseInt(b.value))})});
        const d = await r.json().catch(() => ({}));
        if (!r.ok) { err.textContent = d.message || 'Error'; err.classList.remove('d-none'); btn.disabled = false; return; }
        const f = document.getElementById('paidForm');
        const rzp = new Razorpay({key: d.key, order_id: d.order_id, amount: d.amount, currency: d.currency, name: d.name, description: d.description, prefill: d.prefill, theme: {color: '#17191C'},
            handler: res => { f.razorpay_payment_id.value = res.razorpay_payment_id; f.razorpay_order_id.value = res.razorpay_order_id; f.razorpay_signature.value = res.razorpay_signature; f.submit(); },
            modal: {ondismiss: () => { btn.disabled = false; }}});
        rzp.on('payment.failed', e => { err.textContent = e.error.description; err.classList.remove('d-none'); btn.disabled = false; });
        rzp.open();
    });
})();
</script>
@endpush
@endif
@endsection
