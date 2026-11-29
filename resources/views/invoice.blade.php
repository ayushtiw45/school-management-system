<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $p->invoice_no ?? $p->id }}</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        body { background:#eef0f4; font-size:.88rem; color:#111827; font-family:Inter, system-ui, sans-serif; }
        .sheet { background:#fff; max-width:800px; margin:1.5rem auto; padding:2rem; box-shadow:0 2px 10px rgba(0,0,0,.08); }
        .table td, .table th { padding:.4rem .5rem; }
        @media print { body { background:#fff; } .sheet { box-shadow:none; margin:0; max-width:none; padding:0; } .no-print { display:none !important; } }
        @page { margin:12mm; }
    </style>
</head>
<body>
@php($S = \App\Models\PlatformSetting::class)
@php($s = $p->school)
@php($intra = $p->intraState())
@php($half = round($p->gst_amount / 2) / 100)
<div class="text-center my-3 no-print"><button class="btn btn-dark btn-sm" onclick="window.print()">Print / Save PDF</button></div>
<div class="sheet">
    <div class="d-flex align-items-start gap-3 border-bottom pb-3 mb-3" style="border-color:#17191C !important;border-width:3px !important">
        <img src="{{ asset('assets/tds-mark.png') }}" alt="" style="width:56px;height:56px;border-radius:12px">
        <div>
            <div class="fw-bold fs-5">{{ $S::get('company_name') }}</div>
            <div class="small">{{ $S::get('company_address') }}{{ $S::get('company_state') ? ', '.$S::get('company_state') : '' }}</div>
            <div class="small">{{ $S::get('contact_phone') }} · {{ $S::get('contact_email') }}</div>
            @if($S::get('company_gstin'))<div class="small"><strong>GSTIN:</strong> {{ $S::get('company_gstin') }}</div>@endif
        </div>
        <div class="ms-auto text-end">
            <div class="fw-bold fs-5" style="letter-spacing:.05em">{{ $p->gst_amount > 0 ? 'TAX INVOICE' : 'INVOICE' }}</div>
            <div class="small"><strong>No:</strong> {{ $p->invoice_no }}</div>
            <div class="small"><strong>Date:</strong> {{ $p->paid_at?->format('d M Y') }}</div>
        </div>
    </div>
    <div class="row small mb-3">
        <div class="col-7">
            <div class="text-muted">Bill to</div>
            <div class="fw-semibold">{{ $s->setting('school_legal_name') ?: $s->name }}</div>
            <div>{{ $s->setting('school_address') ?: $s->city }}</div>
            <div>State: {{ $p->buyer_state ?: '—' }}</div>
            @if($p->buyer_gstin)<div><strong>GSTIN:</strong> {{ $p->buyer_gstin }}</div>@endif
        </div>
        <div class="col-5 text-end">
            <div>Place of supply: {{ $p->buyer_state ?: '—' }}</div>
            <div>Payment: Razorpay {{ $p->razorpay_payment_id }}</div>
        </div>
    </div>
    <table class="table table-bordered table-sm">
        <thead class="table-light"><tr><th>Description</th><th>SAC</th><th class="text-end">Amount (₹)</th></tr></thead>
        <tbody>
            @if($p->isSmsPack())
            <tr><td><strong>SMS pack</strong> — {{ number_format($p->sms_qty) }} SMS credits for parent messages<br><span class="small text-muted">1 credit = 1 SMS of up to 160 characters · credits do not expire</span></td>
            @else
            <tr><td><strong>{{ $p->plan->name }} package</strong> — school management software subscription<br><span class="small text-muted">{{ $p->durationLabel() }} · {{ $p->period_from?->format('d M Y') }} to {{ $p->period_to?->format('d M Y') }}</span></td>
            @endif
                <td>{{ $S::get('sac_code') }}</td><td class="text-end">{{ number_format($p->list_amount / 100, 2) }}</td></tr>
            @if($p->list_amount > $p->base_amount)<tr><td>Discount{{ $p->coupon ? ' (coupon '.$p->coupon->code.')' : '' }}</td><td></td><td class="text-end">- {{ number_format(($p->list_amount - $p->base_amount) / 100, 2) }}</td></tr>@endif
            <tr><th colspan="2" class="text-end">Taxable value</th><th class="text-end">{{ number_format($p->base_amount / 100, 2) }}</th></tr>
            @if($p->gst_amount > 0)
                @if($intra)
                    <tr><td colspan="2" class="text-end">CGST @ {{ ($p->gst_rate / 2) + 0 }}%</td><td class="text-end">{{ number_format($half, 2) }}</td></tr>
                    <tr><td colspan="2" class="text-end">SGST @ {{ ($p->gst_rate / 2) + 0 }}%</td><td class="text-end">{{ number_format($p->gst_amount / 100 - $half, 2) }}</td></tr>
                @else
                    <tr><td colspan="2" class="text-end">IGST @ {{ $p->gst_rate + 0 }}%</td><td class="text-end">{{ number_format($p->gst_amount / 100, 2) }}</td></tr>
                @endif
            @endif
            <tr class="table-light"><th colspan="2" class="text-end">Total paid</th><th class="text-end">₹{{ number_format($p->amount / 100, 2) }}</th></tr>
        </tbody>
    </table>
    <p class="small"><strong>In words:</strong> {{ amount_in_words($p->amount / 100) }}</p>
    <p class="small text-muted mb-0">This is a computer-generated invoice and does not need a signature.</p>
</div>
</body>
</html>
