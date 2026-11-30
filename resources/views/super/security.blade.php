@extends('layouts.super')
@section('title', 'Security')
@section('content')
<div class="card p-4" style="max-width:720px">
    <h2 class="h5 fw-bold d-flex align-items-center gap-2"><i class="bi bi-shield-lock"></i> Two-step login <span class="badge {{ $enabled ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $enabled ? 'ON' : 'OFF' }}</span></h2>
    <p class="text-muted small">Your owner login controls every school. With two-step login, a stolen password alone is not enough: you also type a 6-digit code from the authenticator app on your phone.</p>
    @if($codes)
        <div class="alert alert-warning">
            <strong>Recovery codes — save them now (they are shown only once).</strong> Each works one time if you lose your phone.
            <div class="row g-1 mt-2 font-monospace">@foreach($codes as $c)<div class="col-6 col-md-3">{{ $c }}</div>@endforeach</div>
        </div>
    @endif
    @if($enabled)
        <form method="POST" action="{{ route('super.security.disable') }}" class="d-flex gap-2" style="max-width:420px">
            @csrf<input type="password" name="password" class="form-control form-control-sm" placeholder="Your password" required><button class="btn btn-sm btn-outline-danger text-nowrap">Turn off</button>
        </form>
    @elseif($secret)
        <ol class="small">
            <li>Install <strong>Google Authenticator</strong> (or Microsoft Authenticator) on your phone.</li>
            <li>In the app tap <strong>+</strong> → <strong>Enter a setup key</strong>. Account: <em>TDS School Owner</em>. Key:
                <div class="input-group input-group-sm my-2" style="max-width:460px"><input class="form-control font-monospace" id="tfKey" value="{{ trim(chunk_split($secret, 4, ' ')) }}" readonly><button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText('{{ $secret }}').then(() => this.textContent = 'Copied')">Copy</button></div>
                On the phone itself you can also tap: <a href="{{ $uri }}">add to authenticator app</a>.</li>
            <li>Type the 6-digit code the app shows:</li>
        </ol>
        <form method="POST" action="{{ route('super.security.confirm') }}" class="d-flex gap-2" style="max-width:320px">
            @csrf<input name="code" class="form-control" inputmode="numeric" maxlength="6" placeholder="123456" required autofocus><button class="btn btn-navy">Turn on</button>
        </form>
        @error('code')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    @else
        <form method="POST" action="{{ route('super.security.start') }}">@csrf<button class="btn btn-navy"><i class="bi bi-shield-check"></i> Set up two-step login</button></form>
    @endif
</div>
@endsection
