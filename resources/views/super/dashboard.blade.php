@extends('layouts.super')
@section('title', 'Dashboard')
@section('content')
@if(! \App\Models\PlatformSetting::get('razorpay_key_id') || ! \App\Models\PlatformSetting::get('razorpay_webhook_secret'))
    <div class="alert alert-warning">Payments are off: add your Razorpay keys and webhook secret in <a href="{{ route('super.settings') }}">Settings</a>.</div>
@endif
<div class="row g-3 mb-3">
    @foreach([
        ['Schools registered', $stats['schools'], '+'.$stats['new_month'].' this month'],
        ['On free month', $stats['on_trial'], 'all modules open'],
        ['Paying', $stats['paying'], $stats['by_plan']->map(fn ($p) => $p->name.' '.$p->schools_count)->implode(' · ').($stats['autopay'] ? ' · '.$stats['autopay'].' old Autopay' : '')],
        ['Ended', $stats['expired'], 'read-only, need a package'],
        ['Package income this month', '₹'.number_format($stats['income_month']), 'one-time payments'],
    ] as [$l, $v, $s])
        <div class="col-6 col-xl"><div class="card stat p-3 h-100"><div class="text-muted small">{{ $l }}</div><div class="v">{{ $v }}</div><div class="small text-muted">{{ $s }}</div></div></div>
    @endforeach
</div>
@php($maxRev = max(1, max($revenue)))
@php($G = \App\Services\Growth::class)
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card p-3 h-100">
            <div class="small text-muted">Monthly recurring revenue (MRR)</div>
            <div class="fs-3 fw-bold">₹{{ number_format($mrr) }}</div>
            <div class="small text-muted mb-2">≈ ₹{{ number_format($mrr * 12) }} a year · {{ $churned->count() }} left in 30 days · {{ $lostTrials->count() }} trials not converted</div>
            <div class="d-flex align-items-end gap-2" style="height:90px">
                @foreach($revenue as $m => $v)
                    <div class="flex-fill text-center" title="₹{{ number_format($v) }}"><div class="rounded-top mx-auto" style="background:#FF4B32;width:70%;height:{{ max(2, round($v / $maxRev * 70)) }}px"></div><div class="text-muted" style="font-size:.65rem">{{ substr($m, 0, 3) }}</div></div>
                @endforeach
            </div>
            <div class="small text-muted">Income by month (packages + SMS, before GST)</div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white small fw-semibold">Renew in the next 7 days ({{ $renewals->count() }})</div>
            <div class="list-group list-group-flush small" style="max-height:220px;overflow:auto">
                @forelse($renewals as $s)
                    <div class="list-group-item d-flex align-items-center gap-2"><a href="{{ route('super.schools.show', $s) }}" class="me-auto text-truncate">{{ $s->name }}</a><span class="text-muted">{{ $s->paid_until->format('d M') }}</span>
                        @if($wa = $G::whatsapp($s->phone, 'Hello '.$s->name.', your '.$s->plan?->name.' package of TDS School ends on '.$s->paid_until->format('d M Y').'. Renew from Plan & Billing in the software to keep it running. Thank you!'))<a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0"><i class="bi bi-whatsapp"></i></a>@endif</div>
                @empty
                    <div class="list-group-item text-muted">No package ends this week.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white small fw-semibold d-flex">To call <a href="{{ route('super.leads') }}" class="ms-auto">Leads: {{ $newLeads }} new{{ $leadsDue ? ', '.$leadsDue.' due' : '' }}</a></div>
            <div class="list-group list-group-flush small" style="max-height:220px;overflow:auto">
                @foreach($trialsEnding as $s)
                    <div class="list-group-item d-flex align-items-center gap-2"><span class="badge text-bg-warning">trial ends {{ $s->trial_ends_at->format('d M') }}</span><a href="{{ route('super.schools.show', $s) }}" class="me-auto text-truncate">{{ $s->name }}</a>
                        @if($wa = $G::whatsapp($s->phone, 'Hello '.$s->name.', your free month of TDS School ends on '.$s->trial_ends_at->format('d M Y').'. Can we help you choose a package?'))<a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0"><i class="bi bi-whatsapp"></i></a>@endif</div>
                @endforeach
                @foreach($churned->merge($lostTrials)->take(10) as $s)
                    <div class="list-group-item d-flex align-items-center gap-2"><span class="badge text-bg-danger">{{ $s->plan_id ? 'left' : 'trial ended' }}</span><a href="{{ route('super.schools.show', $s) }}" class="me-auto text-truncate">{{ $s->name }}</a>
                        @if($wa = $G::whatsapp($s->phone, 'Hello '.$s->name.', we miss you at TDS School. Is there anything we can improve? We can give a special offer to restart.'))<a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0"><i class="bi bi-whatsapp"></i></a>@endif</div>
                @endforeach
                @if($trialsEnding->isEmpty() && $churned->isEmpty() && $lostTrials->isEmpty())<div class="list-group-item text-muted">Nobody to call right now.</div>@endif
            </div>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-header bg-white d-flex">Newest schools <a href="{{ route('super.schools') }}" class="ms-auto small">All schools</a></div>
    <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
        <thead><tr><th>School</th><th>City</th><th>Phone</th><th>Joined</th><th>Users</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($recent as $s)
            <tr><td><a href="{{ route('super.schools.show', $s) }}">{{ $s->name }}</a></td><td>{{ $s->city }}</td><td>{{ $s->phone }}</td><td>{{ $s->created_at->format('d M Y') }}</td><td>{{ $s->users_count }}</td><td>@include('super.status', ['school' => $s])</td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No schools yet. Share your website link so schools can register.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
