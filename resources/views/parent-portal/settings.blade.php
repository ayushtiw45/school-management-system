@extends('layouts.app')
@section('title', 'Parent Portal')
@section('content')
@php($msg = "Dear Parent, see your child's fees, receipts, attendance and results, and pay fees online here: ".$link." Log in with the Student ID and your mobile number. - ".$school->displayName())
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <h2 class="h6 fw-bold">Link for parents</h2>
            <p class="small text-muted">Parents log in with the <strong>Student ID</strong> and the <strong>mobile number</strong> given at admission. Brothers and sisters with the same mobile are shown together. They see fees, receipts, attendance and published results, and can pay online.</p>
            <div class="input-group mb-2"><input class="form-control font-monospace small" id="ppLink" value="{{ $link }}" readonly><button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('ppLink').value).then(() => this.textContent = 'Copied')">Copy</button></div>
            <div class="d-flex flex-wrap gap-2">
                <a href="https://wa.me/?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i> Share on WhatsApp</a>
                <a href="{{ $link }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right"></i> Open portal</a>
            </div>
            <p class="small text-muted mt-2 mb-0">Tip: send it in your class WhatsApp groups, and print the link on the fee slip notice board.</p>
        </div>
    </div>
    <div class="col-lg-6">
        <form method="POST" action="{{ route('parent-portal.save') }}" class="card p-3 h-100">
            @csrf
            <h2 class="h6 fw-bold d-flex align-items-center">Online fee payment <span class="badge {{ $ready ? 'text-bg-success' : 'text-bg-secondary' }} ms-2">{{ $ready ? 'ON' : 'OFF' }}</span></h2>
            <p class="small text-muted">Money goes straight into <strong>your school's own Razorpay account</strong>. Create a free account at razorpay.com, finish KYC, then copy the keys from Razorpay Dashboard → Settings → API Keys.</p>
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="parent_pay_enabled" value="1" id="ppOn" @checked($enabled)><label class="form-check-label" for="ppOn">Let parents pay online</label></div>
            <label class="form-label small mb-0">Key ID</label><input name="rzp_key_id" value="{{ old('rzp_key_id', $keyId) }}" class="form-control form-control-sm font-monospace mb-2" placeholder="rzp_live_…">
            <label class="form-label small mb-0">Key Secret {!! $hasSecret ? '<span class="text-success">(saved)</span>' : '' !!}</label><input type="password" name="rzp_key_secret" class="form-control form-control-sm mb-2" autocomplete="new-password" placeholder="{{ $hasSecret ? 'leave empty to keep' : '' }}">
            <label class="form-label small mb-0">Webhook Secret (recommended) {!! $hasWebhook ? '<span class="text-success">(saved)</span>' : '' !!}</label><input type="password" name="rzp_webhook_secret" class="form-control form-control-sm mb-1" autocomplete="new-password" placeholder="{{ $hasWebhook ? 'leave empty to keep' : '' }}">
            <div class="small text-muted mb-2">Razorpay → Settings → Webhooks → URL <code class="user-select-all">{{ $webhook }}</code>, events order.paid and payment.captured. It confirms payments even if the parent closes the page.</div>
            <button class="btn btn-primary btn-sm align-self-start">Save</button>
        </form>
    </div>
</div>
<div class="card mt-3">
    <div class="card-header bg-white"><strong>Online payments by parents</strong></div>
    <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
        <thead><tr><th>Date</th><th>Student</th><th class="text-end">Amount</th><th>Status</th><th>Receipt</th><th>Note</th></tr></thead>
        <tbody>
        @forelse($online as $o)
            <tr><td class="small">{{ $o->created_at->format('d M Y, h:i A') }}</td><td class="small">{{ $o->student?->full_name }}</td><td class="text-end">₹{{ number_format($o->amount / 100, 2) }}</td>
                <td><span class="badge {{ $o->status === 'paid' ? 'text-bg-success' : 'text-bg-light border' }}">{{ $o->status === 'paid' ? 'Paid' : 'Not completed' }}</span></td>
                <td class="small">@if($o->payment)<a href="{{ route('payments.show', $o->payment) }}">{{ $o->payment->receipt_no }}</a>@endif</td><td class="small text-muted">{{ $o->note }}</td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No online payments yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
