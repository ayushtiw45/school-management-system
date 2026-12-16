@extends('layouts.super')
@section('title', 'Packages')
@section('content')
<div class="d-flex flex-wrap gap-3 align-items-center mb-3">
    <div class="small text-muted">Prices are without GST; {{ \App\Services\Plans::gstRate() + 0 }}% GST is added at checkout. Every new school gets all modules free for <strong>{{ \App\Services\Plans::trialDays() }} days</strong> (change in Settings). Then it buys one of these packages for 1, 3, 6 or 12 months.</div>
    <div class="ms-auto">This month: <strong>₹{{ number_format($revenueMonth) }}</strong> <span class="small text-muted">(incl. GST ₹{{ number_format($gstMonth) }})</span></div>
</div>
<div class="row g-3 mb-3">
    @foreach($plans as $plan)
        <div class="col-lg-4">
            <form method="POST" action="{{ route('super.plans.update', $plan) }}" class="card h-100">
                @csrf @method('PUT')
                <div class="card-header bg-white d-flex align-items-center"><strong>{{ $plan->name }}</strong><span class="badge text-bg-light border ms-2">{{ $plan->schools_count }} school(s)</span></div>
                <div class="card-body row g-2">
                    <div class="col-6"><label class="form-label small mb-0">Name</label><input name="name" value="{{ $plan->name }}" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small mb-0">Tagline</label><input name="tagline" value="{{ $plan->tagline }}" class="form-control form-control-sm"></div>
                    <div class="col-6"><label class="form-label small mb-0">Price / month (₹)</label><input type="number" step="1" min="1" name="price_monthly" value="{{ (float) $plan->price_monthly }}" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small mb-0">Price / year (₹)</label><input type="number" step="1" min="1" name="price_yearly" value="{{ (float) $plan->price_yearly }}" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small mb-0">Max students</label><input type="number" min="1" name="max_students" value="{{ $plan->max_students }}" class="form-control form-control-sm" placeholder="Unlimited"></div>
                    <div class="col-6"><label class="form-label small mb-0">Max logins</label><input type="number" min="1" name="max_users" value="{{ $plan->max_users }}" class="form-control form-control-sm" placeholder="Unlimited"></div>
                    <div class="col-12"><div class="small fw-semibold mt-2">Always included</div><div class="small text-muted">{{ implode(' · ', \App\Models\Plan::CORE) }}</div></div>
                    <div class="col-12"><div class="small fw-semibold mt-2">Modules in this package</div>
                        @foreach(\App\Models\Plan::FEATURES as $k => $l)
                            <div class="form-check small"><input type="checkbox" class="form-check-input" name="features[]" value="{{ $k }}" id="f{{ $plan->id }}{{ $k }}" @checked($plan->has($k))><label class="form-check-label" for="f{{ $plan->id }}{{ $k }}">{{ $l }}</label></div>
                        @endforeach
                    </div>
                    <div class="col-6"><div class="form-check small"><input type="checkbox" class="form-check-input" name="is_popular" value="1" id="pop{{ $plan->id }}" @checked($plan->is_popular)><label class="form-check-label" for="pop{{ $plan->id }}">"Most popular" badge</label></div></div>
                    <div class="col-6"><div class="form-check small"><input type="checkbox" class="form-check-input" name="is_active" value="1" id="act{{ $plan->id }}" @checked($plan->is_active)><label class="form-check-label" for="act{{ $plan->id }}">Shown to schools</label></div></div>
                </div>
                <div class="card-footer bg-white text-end"><button class="btn btn-sm text-white" style="background:#FF4B32;border-radius:999px">Save {{ $plan->name }}</button></div>
            </form>
        </div>
    @endforeach
</div>
<div class="card">
    <div class="card-header bg-white fw-semibold">Recent package payments</div>
    <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
        <thead><tr><th>Date</th><th>Invoice</th><th>School</th><th>Package</th><th>Period</th><th class="text-end">Price</th><th class="text-end">GST</th><th class="text-end">Total</th><th>Details</th></tr></thead>
        <tbody>
        @forelse($payments as $p)
            <tr><td>{{ $p->paid_at?->format('d M Y') }}</td><td class="small">@if($p->invoice_no)<a href="{{ route('super.invoice', $p) }}" target="_blank">{{ $p->invoice_no }}</a>@endif</td><td><a href="{{ route('super.schools.show', $p->school) }}">{{ $p->school->name }}</a></td><td>{{ $p->itemLabel() }}</td>
                <td class="small">@if($p->period_from){{ $p->period_from->format('d M Y') }} – {{ $p->period_to?->format('d M Y') }}@else<span class="text-muted">—</span>@endif</td><td class="text-end">{{ number_format($p->base_amount / 100, 2) }}@if($p->coupon)<div class="small text-success">{{ $p->coupon->code }}</div>@endif</td>
                <td class="text-end">{{ $p->gst_amount ? number_format($p->gst_amount / 100, 2) : '—' }}</td><td class="text-end">₹{{ number_format($p->amount / 100, 2) }}</td>
                <td class="small text-muted">{{ $p->note ?: $p->razorpay_payment_id }}</td></tr>
        @empty<tr><td colspan="9" class="text-center text-muted py-4">No package payments yet.</td></tr>@endforelse
        </tbody>
    </table></div>
</div>
@endsection
