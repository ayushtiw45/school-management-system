@extends('layouts.app')
@section('title', 'Plan & Billing')
@section('content')
@php($isAdmin = auth()->user()->isAdmin())
@php($P = \App\Models\Plan::class)
@php($current = $school->currentPlan())
@php($gstRate = \App\Services\Plans::gstRate())

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body d-flex flex-wrap gap-4 align-items-center">
            <div>
                <div class="small text-muted">Your package</div>
                <div class="fs-4 fw-bold" style="font-family:'Bricolage Grotesque',sans-serif">{{ $school->planLabel() }}</div>
                @if($state === 'active')
                    <div class="small">{{ $school->onTrial() && ! $school->plan_id ? 'Free till' : 'Active till' }} <strong>{{ $school->paid_until->format('d M Y') }}</strong> · {{ $school->daysLeft() }} day(s) left
                        @if($school->onTrial() && $school->plan_id)<br><span class="text-muted">Free trial till {{ $school->trial_ends_at->format('d M Y') }}, then {{ $school->plan->name }}</span>@endif</div>
                @elseif($state === 'expired')
                    <div class="small text-danger fw-semibold">Ended on {{ $school->paid_until->format('d M Y') }} — read-only until you choose a package.</div>
                @else
                    <div class="small text-danger fw-semibold">Choose a package to unlock the software.</div>
                @endif
            </div>
            <div class="ms-auto small">
                <div>Students: <strong>{{ number_format($students) }}</strong> / {{ $current?->max_students ? number_format($current->max_students) : 'unlimited' }}</div>
                <div>Logins: <strong>{{ $users }}</strong> / {{ $current?->max_users ?? 'unlimited' }}</div>
            </div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body small">
            <div class="fw-semibold mb-1">How it works</div>
            New schools get <strong>every module free for the first {{ \App\Services\Plans::trialDays() }} days</strong>. Then pick a package and pay once for 1, 3, 6 or 12 months by UPI, card or net banking — no Autopay.
            Time you buy is added after your free trial / current package, so you never lose days. If the package ends, your data stays safe in read-only mode.
            @if($whatsapp)<div class="mt-2"><a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Hello, I need help with my package. School: '.$school->name) }}" target="_blank" rel="noopener" class="btn btn-success btn-sm"><i class="bi bi-whatsapp"></i> Help on WhatsApp</a></div>@endif
        </div></div>
    </div>
</div>

@if($live)
    <div class="alert alert-light border d-flex flex-wrap align-items-center gap-2">
        <i class="bi bi-arrow-repeat"></i> Your old Autopay ({{ $live->label() }}, ₹{{ number_format($live->monthly_amount / 100) }}/month) is still running and keeps renewing your access. You can keep it, or buy a package below — Autopay is then stopped automatically.
        @if($isAdmin)<form method="POST" action="{{ route('billing.cancel', $live) }}" class="ms-auto" data-confirm="Cancel Autopay? The software keeps working until the paid period ends.">@csrf<button class="btn btn-sm btn-outline-danger">Cancel Autopay</button></form>@endif
    </div>
@endif

@if($school->onTrial() && ! $school->plan_id)
    <div class="alert alert-light border small"><i class="bi bi-info-circle"></i> You are on the free trial with every module open. When you buy a package, <strong>that package's modules and login limit apply from the same day</strong>; your remaining free days are still added to the package time.</div>
@endif
<div class="row g-3 mb-3">
    @foreach($plans as $plan)
        @php($isCurrent = $school->plan_id === $plan->id && ! ($school->onTrial() && ! $school->plan_id))
        <div class="col-md-4" id="plan-{{ $plan->code }}">
            <div class="card h-100 plan-card {{ $plan->is_popular ? 'border-2' : '' }}" style="{{ $plan->is_popular ? 'border-color:#FF4B32' : '' }}">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center gap-2">
                        <h3 class="h5 fw-bold mb-0">{{ $plan->name }}</h3>
                        @if($plan->is_popular)<span class="badge rounded-pill" style="background:#FF4B32">Most popular</span>@endif
                        @if($isCurrent)<span class="badge text-bg-success ms-auto">Your package</span>@endif
                    </div>
                    <div class="small text-muted">{{ $plan->tagline }}</div>
                    <div class="mt-2"><span class="fs-3 fw-bold">₹{{ number_format((float) $plan->price_monthly) }}</span><span class="text-muted">/month</span>@if($gstRate > 0) <span class="small text-muted">+ {{ $gstRate + 0 }}% GST</span>@endif</div>
                    <div class="small text-muted">or ₹{{ number_format((float) $plan->price_yearly) }}/year @if($plan->yearlySaving() > 0)<span class="text-success fw-semibold">· save ₹{{ number_format($plan->yearlySaving()) }}</span>@endif</div>
                    <ul class="list-unstyled small mt-3 mb-3">
                        <li><i class="bi bi-people text-muted"></i> {{ $plan->limitLabel($plan->max_students, 'students') }}</li>
                        <li><i class="bi bi-person-badge text-muted"></i> {{ $plan->limitLabel($plan->max_users, 'logins') }}</li>
                        @foreach($P::CORE as $c)<li><i class="bi bi-check2 text-success"></i> {{ $c }}</li>@endforeach
                        @foreach($P::FEATURES as $k => $label)
                            <li class="{{ $plan->has($k) ? '' : 'text-muted text-decoration-line-through' }}"><i class="bi {{ $plan->has($k) ? 'bi-check2 text-success' : 'bi-x' }}"></i> {{ $label }}</li>
                        @endforeach
                    </ul>
                    @if($isAdmin && $ready)
                        <button type="button" class="btn mt-auto fw-semibold choose-plan {{ $plan->is_popular ? 'text-white' : 'btn-outline-dark' }}" style="{{ $plan->is_popular ? 'background:#FF4B32' : '' }}"
                            data-plan="{{ $plan->id }}" data-code="{{ $plan->code }}" data-name="{{ $plan->name }}" data-monthly="{{ (float) $plan->price_monthly }}" data-yearly="{{ (float) $plan->price_yearly }}">
                            {{ $isCurrent ? 'Renew '.$plan->name : 'Choose '.$plan->name }}</button>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

@if(! $ready)
    <div class="alert alert-warning">Online payment is being set up. @if($whatsapp)<a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">Contact us on WhatsApp</a> to buy a package.@endif</div>
@elseif(! $isAdmin)
    <div class="alert alert-light border">Only the school admin can buy or renew a package.</div>
@else
<div class="card mb-3 d-none" id="checkout">
    <div class="card-header bg-white fw-semibold">Buy <span id="coName"></span> package</div>
    <div class="card-body">
        <div class="btn-group flex-wrap mb-3" role="group" id="coMonths">
            @foreach($P::DURATIONS as $m => $label)
                <input type="radio" class="btn-check" name="co_months" id="m{{ $m }}" value="{{ $m }}" @checked($m === 12)>
                <label class="btn btn-outline-dark" for="m{{ $m }}">{{ $label }}<div class="small" data-price="{{ $m }}"></div></label>
            @endforeach
        </div>
        <div class="row g-2 align-items-start">
            <div class="col-md-5">
                <div class="input-group"><input id="coCoupon" class="form-control text-uppercase" placeholder="Coupon code (optional)" autocomplete="off"><button class="btn btn-outline-secondary" type="button" id="coApply">Apply</button></div>
                <div class="small mt-1" id="coCouponMsg"></div>
                @if($gstRate > 0)
                <label class="form-label small mt-3 mb-0">School GSTIN (optional, for GST invoice)</label>
                <input id="coGstin" class="form-control form-control-sm text-uppercase" value="{{ $school->gstin }}" placeholder="09ABCDE1234F1Z5" maxlength="15">
                @endif
            </div>
            <div class="col-md-7">
                <div class="border rounded-3 p-3">
                    <div class="d-flex small"><span>Package price</span><span class="ms-auto" id="coListAmt">—</span></div>
                    <div class="d-flex small text-success d-none" id="coDiscRow"><span>Coupon discount</span><span class="ms-auto" id="coDisc"></span></div>
                    <div class="d-flex small" id="coGstRow"><span>GST <span id="coGstRate"></span>%</span><span class="ms-auto" id="coGst">—</span></div>
                    <div class="d-flex border-top mt-1 pt-1"><span>Total</span><span class="ms-auto fs-4 fw-bold" id="coAmount">—</span></div>
                    <div class="small text-muted text-end" id="coList"></div>
                    <div class="small mt-1" id="coPeriod"></div>
                    <div class="alert alert-danger d-none mt-2 mb-0 py-2 small" id="coErr"></div>
                    <button type="button" class="btn btn-lg w-100 text-white fw-semibold mt-2" style="background:#FF4B32" id="coPay"><i class="bi bi-shield-lock"></i> Pay securely</button>
                    <div class="small text-muted text-center mt-1">Razorpay · UPI, card, net banking · one-time payment</div>
                </div>
            </div>
        </div>
    </div>
</div>
<form method="POST" action="{{ route('billing.paid') }}" id="paidForm" class="d-none">@csrf<input name="razorpay_payment_id"><input name="razorpay_order_id"><input name="razorpay_signature"></form>
@pushOnce('scripts', 'razorpay-checkout')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
@endPushOnce
@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name=csrf-token]').content, box = document.getElementById('checkout');
    let plan = null, coupon = '';
    const inr = n => '₹' + Number(n).toLocaleString('en-IN', {maximumFractionDigits: 2});
    const months = () => parseInt(document.querySelector('input[name=co_months]:checked').value);
    const post = (url, body) => fetch(url, {method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf}, body: JSON.stringify(body)}).then(async r => ({ok: r.ok, data: await r.json()}));

    async function refresh() {
        const r = await post(@json(route('billing.quote')), {plan_id: plan.plan, months: months(), coupon: coupon});
        coErr.classList.add('d-none');
        if (!r.ok) { coErr.textContent = r.data.message; coErr.classList.remove('d-none'); if (coupon) { coupon = ''; coCouponMsg.className = 'small mt-1 text-danger'; coCouponMsg.textContent = r.data.message; refresh(); } return; }
        coAmount.textContent = inr(r.data.amount);
        coListAmt.textContent = inr(r.data.list);
        coDiscRow.classList.toggle('d-none', !(r.data.list > r.data.base)); coDisc.textContent = '- ' + inr(r.data.list - r.data.base);
        coGstRow.classList.toggle('d-none', !r.data.gst); coGst.textContent = inr(r.data.gst); coGstRate.textContent = r.data.gst_rate;
        coList.textContent = r.data.gst ? 'incl. GST' : '';
        coPeriod.innerHTML = 'Package runs <strong>' + r.data.from + '</strong> to <strong>' + r.data.to + '</strong>';
        if (r.data.message) { coCouponMsg.className = 'small mt-1 text-success fw-semibold'; coCouponMsg.textContent = r.data.message; }
    }
    document.querySelectorAll('.choose-plan').forEach(b => b.addEventListener('click', () => {
        plan = b.dataset; coName.textContent = plan.name; box.classList.remove('d-none');
        document.querySelectorAll('[data-price]').forEach(el => { const m = parseInt(el.dataset.price); el.textContent = inr(m === 12 ? plan.yearly : plan.monthly * m); });
        refresh(); box.scrollIntoView({behavior: 'smooth'});
    }));
    document.querySelectorAll('input[name=co_months]').forEach(r => r.addEventListener('change', refresh));
    // coming from an "Upgrade" button: open that package straight away
    const wanted = new URLSearchParams(location.search).get('plan');
    const pre = wanted && document.querySelector('.choose-plan[data-code="' + CSS.escape(wanted) + '"]');
    if (pre) pre.click();
    coApply.addEventListener('click', () => { coupon = coCoupon.value.trim(); coCouponMsg.textContent = ''; refresh(); });
    coCoupon.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); coApply.click(); } });
    coPay.addEventListener('click', async () => {
        coPay.disabled = true; coErr.classList.add('d-none');
        const g = document.getElementById('coGstin');
        const r = await post(@json(route('billing.order')), {plan_id: plan.plan, months: months(), coupon: coupon, gstin: g ? g.value : ''});
        if (!r.ok) { coErr.textContent = r.data.message || 'Error'; coErr.classList.remove('d-none'); coPay.disabled = false; return; }
        const d = r.data;
        const rzp = new Razorpay({key: d.key, order_id: d.order_id, amount: d.amount, currency: d.currency, name: d.name, description: d.description, prefill: d.prefill, theme: {color: '#17191C'},
            handler: function (res) { paidForm.razorpay_payment_id.value = res.razorpay_payment_id; paidForm.razorpay_order_id.value = res.razorpay_order_id; paidForm.razorpay_signature.value = res.razorpay_signature; paidForm.submit(); },
            modal: {ondismiss: () => { coPay.disabled = false; }}});
        rzp.on('payment.failed', e => { coErr.textContent = e.error.description; coErr.classList.remove('d-none'); coPay.disabled = false; });
        rzp.open();
    });
})();
</script>
@endpush
@endif

@php($refCount = \App\Models\School::where('referred_by_school_id', $school->id)->count())
@php($refWon = \App\Models\School::where('referred_by_school_id', $school->id)->whereNotNull('referral_rewarded_at')->count())
<div class="card mb-4 border-success-subtle" id="refer">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <i class="bi bi-gift fs-2 text-success"></i>
        <div class="me-auto" style="min-width:0;max-width:560px"><div class="fw-semibold">Refer a school, get 1 month free</div>
            <div class="small text-muted">Share your link with another school. When it buys its first package, <strong>both schools get 1 month free</strong>. Invited: {{ $refCount }} · joined: {{ $refWon }}.</div>
            <div class="input-group input-group-sm mt-2"><input class="form-control font-monospace" id="refLink" value="{{ $school->referralLink() }}" readonly><button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value).then(() => this.textContent = 'Copied')">Copy</button></div></div>
        <a class="btn btn-success" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode('We use TDS School software for admissions, fees, attendance and results. Try it free for a month: '.$school->referralLink()) }}"><i class="bi bi-whatsapp"></i> Share</a>
    </div>
</div>
@if($smsReady)
<div class="card mb-4" id="sms">
    <div class="card-header bg-white d-flex align-items-center gap-2"><i class="bi bi-chat-text"></i> SMS credits <span class="text-muted small">— bought separately, not part of any package</span></div>
    <div class="card-body">
        <div class="d-flex flex-wrap gap-4 align-items-end mb-3">
            <div><div class="small text-muted">Credits left</div><div class="fs-3 fw-bold {{ $smsCredits <= 50 ? 'text-danger' : '' }}">{{ number_format($smsCredits) }}</div></div>
            <div><div class="small text-muted">Used this month</div><div class="fs-5 fw-semibold">{{ number_format($smsUsedMonth) }}</div></div>
            <div class="small text-muted ms-md-auto" style="max-width:420px">1 credit = 1 SMS (up to 160 characters). Credits never expire. Fee reminders, fee receipts, admission messages and announcements to parents use credits. The WhatsApp button stays free.</div>
        </div>
        @if(count($smsPacks))
        <div class="row g-3">
            @foreach($smsPacks as $i => $pk)
                @php($gst = round($pk['price'] * $gstRate / 100, 2))
                <div class="col-sm-6 col-lg-4">
                    <div class="border rounded-3 p-3 h-100 d-flex flex-column gap-1">
                        <div class="fw-bold fs-5">{{ number_format($pk['qty']) }} SMS</div>
                        <div>₹{{ number_format($pk['price'], 2) }} <span class="small text-muted">+ {{ $gstRate + 0 }}% GST = ₹{{ number_format($pk['price'] + $gst, 2) }}</span></div>
                        <div class="small text-muted">₹{{ number_format($pk['price'] / $pk['qty'], 2) }} per SMS</div>
                        @if(auth()->user()->isAdmin() && $ready)
                            <button type="button" class="btn btn-primary btn-sm mt-auto buy-sms" data-pack="{{ $i }}"><i class="bi bi-cart-plus"></i> Buy</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="alert alert-danger small mt-3 d-none" id="smsErr"></div>
        @if(! auth()->user()->isAdmin())<div class="small text-muted mt-2">Only the school admin can buy SMS packs.</div>@elseif(! $ready)<div class="small text-muted mt-2">Online payment is not available right now. Please contact us to buy SMS credits.</div>@endif
        @endif
    </div>
</div>
<form method="POST" action="{{ route('billing.paid') }}" id="smsPaidForm" class="d-none">@csrf<input name="razorpay_payment_id"><input name="razorpay_order_id"><input name="razorpay_signature"></form>
@pushOnce('scripts', 'razorpay-checkout')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
@endPushOnce
@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name=csrf-token]').content, err = document.getElementById('smsErr'), form = document.getElementById('smsPaidForm');
    document.querySelectorAll('.buy-sms').forEach(b => b.addEventListener('click', async () => {
        b.disabled = true; err.classList.add('d-none');
        const r = await fetch(@json(route('billing.sms-order')), {method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf}, body: JSON.stringify({pack: parseInt(b.dataset.pack)})});
        const d = await r.json();
        if (!r.ok) { err.textContent = d.message || 'Error'; err.classList.remove('d-none'); b.disabled = false; return; }
        const rzp = new Razorpay({key: d.key, order_id: d.order_id, amount: d.amount, currency: d.currency, name: d.name, description: d.description, prefill: d.prefill, theme: {color: '#17191C'},
            handler: function (res) { form.razorpay_payment_id.value = res.razorpay_payment_id; form.razorpay_order_id.value = res.razorpay_order_id; form.razorpay_signature.value = res.razorpay_signature; form.submit(); },
            modal: {ondismiss: () => { b.disabled = false; }}});
        rzp.on('payment.failed', e => { err.textContent = e.error.description; err.classList.remove('d-none'); b.disabled = false; });
        rzp.open();
    }));
})();
</script>
@endpush
@endif

@if($payments->count() || $subscriptions->count())
<div class="card">
    <div class="card-header bg-white">Payment history</div>
    <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
        <thead><tr><th>Date</th><th>Package</th><th>Period</th><th>Amount</th><th>Details</th><th></th></tr></thead>
        <tbody>
        @foreach($payments as $p)
            <tr><td>{{ $p->paid_at->format('d M Y') }}</td><td>{{ $p->itemLabel() }}</td><td class="small">@if($p->period_from){{ $p->period_from->format('d M Y') }} – {{ $p->period_to->format('d M Y') }}@endif</td>
                <td>₹{{ number_format($p->amount / 100, 2) }}@if($p->gst_amount)<div class="small text-muted">incl. GST ₹{{ number_format($p->gst_amount / 100, 2) }}</div>@endif @if($p->coupon)<div class="small text-success">coupon {{ $p->coupon->code }}</div>@endif</td><td class="small text-muted">{{ $p->note ?: $p->razorpay_payment_id }}</td>
                <td>@if($p->invoice_no)<a href="{{ route('billing.invoice', $p) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-receipt"></i> Invoice</a>@endif</td></tr>
        @endforeach
        @foreach($subscriptions as $sub)
            <tr><td>{{ $sub->created_at->format('d M Y') }}</td><td>Autopay · {{ $sub->label() }}</td><td class="small">{{ $sub->current_end ? 'paid till '.$sub->current_end->format('d M Y') : '' }}</td>
                <td>₹{{ number_format($sub->monthly_amount / 100) }}/month @if($sub->coupon)<div class="small text-success">coupon {{ $sub->coupon->code }}</div>@endif</td><td class="small text-muted">{{ $sub->paid_count }} payment(s)</td><td></td></tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endif
@endsection
