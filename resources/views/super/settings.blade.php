@extends('layouts.super')
@section('title', 'Settings')
@section('content')
<form method="POST" action="{{ route('super.settings.update') }}" class="row g-3" style="max-width:1000px">
    @csrf @method('PUT')
    <div class="col-lg-6"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold">Company & contact (shown on the website)</h2>
        <label class="form-label small fw-semibold mt-2">Company name</label><input name="company_name" value="{{ old('company_name', $settings['company_name']) }}" class="form-control" required>
        <label class="form-label small fw-semibold mt-2">Phone (as shown)</label><input name="contact_phone" value="{{ old('contact_phone', $settings['contact_phone']) }}" class="form-control" placeholder="+91 98765 43210">
        <label class="form-label small fw-semibold mt-2">WhatsApp number (digits with country code)</label><input name="contact_whatsapp" value="{{ old('contact_whatsapp', $settings['contact_whatsapp']) }}" class="form-control" placeholder="919876543210">
        <label class="form-label small fw-semibold mt-2">Email</label><input type="email" name="contact_email" value="{{ old('contact_email', $settings['contact_email']) }}" class="form-control">
    </div></div>
    <div class="col-lg-6"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold">Plan</h2>
        <div class="row g-2 mt-1">
            <div class="col-6"><label class="form-label small fw-semibold">Free days for new schools</label><input type="number" min="0" max="365" name="trial_days" value="{{ old('trial_days', $settings['trial_days']) }}" class="form-control" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">GST % on packages</label><input type="number" step="0.01" min="0" max="28" name="gst_rate" value="{{ old('gst_rate', $settings['gst_rate']) }}" class="form-control"><div class="form-text">0 = no GST</div></div>
            <div class="col-6"><label class="form-label small fw-semibold">Your GSTIN</label><input name="company_gstin" value="{{ old('company_gstin', $settings['company_gstin']) }}" class="form-control text-uppercase" placeholder="09ABCDE1234F1Z5"></div>
            <div class="col-6"><label class="form-label small fw-semibold">Your state (for CGST/SGST vs IGST)</label><input name="company_state" value="{{ old('company_state', $settings['company_state']) }}" class="form-control"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Address on invoices</label><input name="company_address" value="{{ old('company_address', $settings['company_address']) }}" class="form-control"></div>
            <div class="col-6"><label class="form-label small fw-semibold">SAC code</label><input name="sac_code" value="{{ old('sac_code', $settings['sac_code']) }}" class="form-control"><div class="form-text">Confirm with your CA</div></div>
            <div class="col-6"><label class="form-label small fw-semibold">Invoice prefix</label><input name="invoice_prefix" value="{{ old('invoice_prefix', $settings['invoice_prefix']) }}" class="form-control"><div class="form-text">e.g. TDS/2026-27/0001</div></div>
            <div class="col-12"><p class="small text-muted mt-2 mb-0">Every module is open during the free days. Package prices and modules are set in <a href="{{ route('super.plans') }}">Packages</a>.</p></div>
        </div>
    </div></div>
    <div class="col-12"><div class="card p-3">
        <h2 class="h6 fw-bold">Razorpay</h2>
        <ol class="small text-muted mb-3">
            <li>Razorpay Dashboard → Account & Settings → <b>API Keys</b> → Generate. Use <b>Test mode</b> keys first, then <b>Live mode</b> keys.</li>
            <li>Razorpay Dashboard → <b>Webhooks</b> → Add: URL <code>{{ route('razorpay.webhook') }}</code>, events <code>subscription.authenticated</code>, <code>subscription.charged</code>, <code>subscription.pending</code>, <code>subscription.halted</code>, <code>subscription.cancelled</code>, <code>subscription.completed</code>. Paste the secret you choose there below.</li>
            <li><b>Subscriptions</b> (UPI Autopay / card recurring) must be enabled on your Razorpay account — ask Razorpay support if the Subscriptions menu is missing.</li>
        </ol>
        <div class="row g-2">
            <div class="col-md-4"><label class="form-label small fw-semibold">Key ID</label><input name="razorpay_key_id" value="{{ old('razorpay_key_id', $settings['razorpay_key_id']) }}" class="form-control font-monospace" placeholder="rzp_test_… / rzp_live_…"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Key Secret {!! $hasSecret['razorpay_key_secret'] ? '<span class="text-success">(saved)</span>' : '' !!}</label><input type="password" name="razorpay_key_secret" class="form-control" placeholder="{{ $hasSecret['razorpay_key_secret'] ? 'leave empty to keep' : '' }}" autocomplete="new-password"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Webhook Secret {!! $hasSecret['razorpay_webhook_secret'] ? '<span class="text-success">(saved)</span>' : '' !!}</label><input type="password" name="razorpay_webhook_secret" class="form-control" placeholder="{{ $hasSecret['razorpay_webhook_secret'] ? 'leave empty to keep' : '' }}" autocomplete="new-password"></div>
        </div>
    </div></div>
    <div class="col-12"><button class="btn btn-navy px-4">Save settings</button></div>
</form>
@endsection
