@extends('layouts.super')
@section('title', 'SMS')
@section('content')
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <span class="badge {{ $ready ? 'text-bg-success' : 'text-bg-secondary' }} fs-6">{{ $ready ? 'SMS is ON' : 'SMS is OFF' }}</span>
    <span class="small text-muted">SMS is sold separately: schools buy SMS packs on their Plan & Billing page. 1 credit = 1 SMS. Credits come back when an SMS fails.</span>
    <form method="POST" action="{{ route('super.sms.balance') }}" class="ms-auto">@csrf<button class="btn btn-sm btn-outline-secondary" @disabled(! $hasKey)><i class="bi bi-wallet2"></i> Check Fast2SMS balance</button></form>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card p-3 h-100"><div class="small text-muted">SMS sent in {{ $month->format('M Y') }}</div><div class="fs-4 fw-bold">{{ number_format($totals['credits']) }}</div></div></div>
    <div class="col-md-3"><div class="card p-3 h-100"><div class="small text-muted">Your Fast2SMS cost (approx.)</div><div class="fs-4 fw-bold">₹{{ number_format($totals['cost'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="card p-3 h-100"><div class="small text-muted">SMS packs sold (before GST)</div><div class="fs-4 fw-bold">₹{{ number_format($totals['income'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="card p-3 h-100"><div class="small text-muted">Credits schools still hold</div><div class="fs-4 fw-bold">{{ number_format($totals['left']) }}</div><div class="small text-muted">keep this much in your Fast2SMS wallet</div></div></div>
</div>

<form method="POST" action="{{ route('super.sms.update') }}">
    @csrf @method('PUT')
    <div class="row g-3 mb-3">
        <div class="col-lg-5"><div class="card p-3 h-100">
            <h2 class="h6 fw-bold">Fast2SMS connection</h2>
            <label class="form-label small fw-semibold mt-2">SMS service</label>
            <select name="sms_provider" class="form-select"><option value="off" @selected(old('sms_provider', $settings['sms_provider']) === 'off')>Off</option><option value="fast2sms" @selected(old('sms_provider', $settings['sms_provider']) === 'fast2sms')>On — Fast2SMS (DLT route)</option></select>
            <label class="form-label small fw-semibold mt-2">API key {!! $hasKey ? '<span class="text-success">(saved)</span>' : '' !!}</label>
            <input type="password" name="fast2sms_api_key" class="form-control" autocomplete="new-password" placeholder="{{ $hasKey ? 'leave empty to keep' : 'Fast2SMS → Dev API → API key' }}">
            @error('fast2sms_api_key')<div class="text-danger small">{{ $message }}</div>@enderror
            <div class="row g-2 mt-1">
                <div class="col-6"><label class="form-label small fw-semibold">Sender ID (6 letters)</label><input name="sms_sender_id" value="{{ old('sms_sender_id', $settings['sms_sender_id']) }}" maxlength="6" class="form-control text-uppercase font-monospace" placeholder="TDSSCH">@error('sms_sender_id')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                <div class="col-6"><label class="form-label small fw-semibold">Your cost per SMS (paise)</label><input type="number" step="0.01" min="0" name="sms_cost_paise" value="{{ old('sms_cost_paise', $settings['sms_cost_paise']) }}" class="form-control"><div class="form-text">Only for the report</div></div>
            </div>
            <div class="small text-muted mt-3">The key is never shown again after saving. For extra safety, turn on IP whitelisting in Fast2SMS → API Security with this server's IP.</div>
        </div></div>
        <div class="col-lg-7"><div class="card p-3 h-100">
            <h2 class="h6 fw-bold">SMS packs on sale <span class="fw-normal small text-muted">— price before GST ({{ $gstRate + 0 }}% added at checkout)</span></h2>
            <table class="table table-sm align-middle mb-1">
                <thead><tr><th>SMS</th><th>Price ₹</th><th class="text-muted small fw-normal">per SMS</th></tr></thead>
                <tbody>
                @for($i = 0; $i < 4; $i++)
                    @php($pk = $packs[$i] ?? ['qty' => '', 'price' => ''])
                    <tr><td><input type="number" min="1" name="packs[{{ $i }}][qty]" value="{{ old("packs.$i.qty", $pk['qty']) }}" class="form-control form-control-sm"></td>
                        <td><input type="number" min="1" step="0.01" name="packs[{{ $i }}][price]" value="{{ old("packs.$i.price", $pk['price']) }}" class="form-control form-control-sm"></td>
                        <td class="small text-muted">{{ $pk['qty'] ? '₹'.number_format($pk['price'] / $pk['qty'], 3) : '' }}</td></tr>
                @endfor
                </tbody>
            </table>
            <div class="small text-muted">Leave a row empty to remove it. Credits never expire for the school.</div>
        </div></div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-white"><strong>Approved templates (DLT)</strong> <span class="small text-muted">— copy from Fast2SMS → DLT Manager after approval</span></div>
        <div class="card-body">
            <ol class="small text-muted mb-3">
                <li><b>Message ID</b>: the ID Fast2SMS shows for the template (not the long DLT Template ID).</li>
                <li><b>Approved text</b>: paste exactly as approved, with its {#numeric#} / {#alphanumeric#} slots.</li>
                <li><b>Values</b>: what goes into slot 1, 2, 3 — in the same order as in the text. Each value is cut to {{ \App\Services\Sms::MAX_VALUE }} characters.</li>
                <li>A message type without a Message ID is not sent by SMS (schools are told so).</li>
            </ol>
            @foreach($templates as $type => $t)
                <div class="row g-2 align-items-start py-2 border-top">
                    <div class="col-lg-2"><div class="fw-semibold">{{ \App\Services\Sms::TYPES[$type] }}</div>
                        <span class="badge {{ $t['message_id'] !== '' ? 'text-bg-success' : 'text-bg-light border' }}">{{ $t['message_id'] !== '' ? 'Ready' : 'No Message ID' }}</span></div>
                    <div class="col-lg-2"><label class="form-label small mb-0">Message ID</label><input name="tpl[{{ $type }}][message_id]" value="{{ old("tpl.$type.message_id", $t['message_id']) }}" class="form-control form-control-sm font-monospace" placeholder="e.g. 171234"></div>
                    <div class="col-lg-5"><label class="form-label small mb-0">Approved text</label><textarea name="tpl[{{ $type }}][text]" rows="2" class="form-control form-control-sm">{{ old("tpl.$type.text", $t['text']) }}</textarea></div>
                    <div class="col-lg-3"><label class="form-label small mb-0">Values in slot 1 · 2 · 3</label>
                        @for($v = 0; $v < 3; $v++)
                            <select name="tpl[{{ $type }}][vars][{{ $v }}]" class="form-select form-select-sm mb-1"><option value="">— none —</option>@foreach(\App\Services\Sms::VALUES as $k => $l)<option value="{{ $k }}" @selected(old("tpl.$type.vars.$v", $t['vars'][$v] ?? '') === $k)>{{ $v + 1 }}. {{ $l }}</option>@endforeach</select>
                        @endfor
                    </div>
                </div>
            @endforeach
        </div>
        <div class="card-footer text-end"><button class="btn btn-navy"><i class="bi bi-check2"></i> Save SMS settings</button></div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold">Send a test SMS</h2>
        <p class="small text-muted">Sends one SMS with sample values to your own mobile. Uses your Fast2SMS balance, not a school's credits.</p>
        <form method="POST" action="{{ route('super.sms.test') }}" class="row g-2">
            @csrf
            <div class="col-sm-5"><input name="mobile" value="{{ old('mobile') }}" class="form-control form-control-sm" placeholder="10-digit mobile" required></div>
            <div class="col-sm-4"><select name="type" class="form-select form-select-sm">@foreach(\App\Services\Sms::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <div class="col-sm-3"><button class="btn btn-sm btn-navy w-100" @disabled(! $ready)>Send test</button></div>
        </form>
    </div></div>
    <div class="col-lg-6"><div class="card p-3 h-100">
        <h2 class="h6 fw-bold">Give or remove SMS credits</h2>
        <p class="small text-muted">For credits paid by cash / bank transfer, or free credits. Use a minus number to remove.</p>
        <form method="POST" action="{{ route('super.sms.give') }}" class="row g-2">
            @csrf
            <div class="col-sm-5"><select name="school_id" class="form-select form-select-sm" required><option value="">School…</option>@foreach($allSchools as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div class="col-sm-3"><input type="number" name="qty" class="form-control form-control-sm" placeholder="e.g. 500" required></div>
            <div class="col-sm-4"><button class="btn btn-sm btn-navy w-100">Save</button></div>
            <div class="col-12"><input name="note" class="form-control form-control-sm" placeholder="Note, e.g. Paid cash ₹300"></div>
        </form>
    </div></div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap align-items-center gap-2">
        <strong>Usage by school</strong>
        <form class="ms-auto d-flex gap-2"><input type="month" name="month" value="{{ $month->format('Y-m') }}" class="form-control form-control-sm"><button class="btn btn-sm btn-outline-secondary">Show</button></form>
    </div>
    <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
        <thead><tr><th>School</th><th class="text-end">SMS sent</th><th class="text-end">Credits used</th><th class="text-end">Failed</th><th class="text-end">Bought</th><th class="text-end">Paid (before GST)</th><th class="text-end">Credits left</th></tr></thead>
        <tbody>
        @forelse($rows as $r)
            <tr><td><a href="{{ route('super.schools.show', $r['school']) }}">{{ $r['school']->name }}</a></td>
                <td class="text-end">{{ number_format($r['messages']) }}</td><td class="text-end">{{ number_format($r['credits']) }}</td>
                <td class="text-end {{ $r['failed'] ? 'text-danger' : 'text-muted' }}">{{ number_format($r['failed']) }}</td>
                <td class="text-end">{{ $r['bought'] ? number_format($r['bought']) : '—' }}</td><td class="text-end">{{ $r['income'] ? '₹'.number_format($r['income'], 2) : '—' }}</td>
                <td class="text-end fw-semibold {{ $r['school']->sms_credits <= 50 ? 'text-danger' : '' }}">{{ number_format($r['school']->sms_credits) }}</td></tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No SMS activity in {{ $month->format('M Y') }}.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
