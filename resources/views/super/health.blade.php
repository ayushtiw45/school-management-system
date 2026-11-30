@extends('layouts.super')
@section('title', 'Health & Backups')
@section('content')
@php
    $icons = ['ok' => ['bi-check-circle-fill', 'text-success'], 'warn' => ['bi-exclamation-triangle-fill', 'text-warning'], 'fail' => ['bi-x-circle-fill', 'text-danger']];
    $bad = collect($checks)->where('status', 'fail')->count();
    $warn = collect($checks)->where('status', 'warn')->count();
@endphp
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    @if($bad)<span class="badge text-bg-danger fs-6">{{ $bad }} must be fixed</span>@endif
    @if($warn)<span class="badge text-bg-warning fs-6">{{ $warn }} to check</span>@endif
    @if(! $bad && ! $warn)<span class="badge text-bg-success fs-6">Everything is set up</span>@endif
    <span class="small text-muted">Go through this list before giving the software to schools.</span>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white"><strong>Live setup checklist</strong></div>
            <div class="list-group list-group-flush">
                @foreach(collect($checks)->groupBy('group') as $group => $items)
                    <div class="list-group-item bg-light small fw-semibold text-uppercase text-muted" style="letter-spacing:.06em">{{ $group }}</div>
                    @foreach($items as $c)
                        <div class="list-group-item d-flex gap-3">
                            <i class="bi {{ $icons[$c['status']][0] }} {{ $icons[$c['status']][1] }} fs-5"></i>
                            <div><div class="fw-semibold">{{ $c['title'] }}</div><div class="small text-muted">{{ $c['detail'] }}</div>
                                @if($c['fix'])<div class="small mt-1"><i class="bi bi-wrench"></i> {{ $c['fix'] }}</div>@endif</div>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card p-3 mb-3">
            <h2 class="h6 fw-bold">Cron job (hPanel → Advanced → Cron Jobs)</h2>
            <p class="small text-muted mb-2">Choose "Custom", every minute (* * * * *), and paste this command:</p>
            <div class="input-group input-group-sm"><input class="form-control font-monospace" id="cronCmd" value="/usr/bin/php {{ $artisan }} schedule:run" readonly><button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('cronCmd').value).then(() => this.textContent = 'Copied')">Copy</button></div>
            <p class="small text-muted mt-2 mb-0">It sends SMS, daily fee reminders and makes the nightly backup.</p>
        </div>
        <div class="card p-3 mb-3">
            <h2 class="h6 fw-bold">Razorpay webhook URL</h2>
            <div class="input-group input-group-sm"><input class="form-control font-monospace" id="whUrl" value="{{ $webhook }}" readonly><button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('whUrl').value).then(() => this.textContent = 'Copied')">Copy</button></div>
            <p class="small text-muted mt-2 mb-0">Events: order.paid, payment.captured.</p>
        </div>
        <div class="card p-3">
            <h2 class="h6 fw-bold">Backups</h2>
            <p class="small text-muted mb-2">Every night: the whole database (last 15 days kept). Every Sunday: school uploads (last 4 kept). Download one now and then and keep it on your computer or Google Drive.</p>
            <div class="small mb-2">Last daily backup: <strong>{{ $lastBackup ? $lastBackup->format('d M Y, h:i A').' ('.$lastBackup->diffForHumans().')' : 'none yet' }}</strong></div>
            <form method="POST" action="{{ route('super.health.backup') }}" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Making backup…';">@csrf<button class="btn btn-sm btn-navy"><i class="bi bi-cloud-arrow-down"></i> Backup now</button></form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white"><strong>Backup files</strong> <span class="small text-muted">· storage/app/backups</span></div>
    <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
        <thead><tr><th>Made</th><th>Type</th><th>File</th><th class="text-end">Size</th><th></th></tr></thead>
        <tbody>
        @forelse($backups as $b)
            <tr><td class="small text-nowrap">{{ \Carbon\Carbon::createFromTimestamp($b['time'])->format('d M Y, h:i A') }}</td><td class="small">{{ $b['kind'] }}</td><td class="small font-monospace">{{ $b['name'] }}</td>
                <td class="text-end small">{{ number_format($b['size'] / 1048576, 2) }} MB</td>
                <td class="text-end"><a href="{{ route('super.backups.download', $b['name']) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i></a></td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No backups yet. Click "Backup now".</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="card-footer small text-muted">To restore a database backup: hPanel → Databases → phpMyAdmin → choose the database → Import → choose the .sql.gz file. Ask us if you are not sure.</div>
</div>
@endsection
