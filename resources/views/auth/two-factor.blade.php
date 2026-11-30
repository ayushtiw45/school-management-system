@extends('layouts.site')
@section('title', __('Two-step login'))
@section('content')
<div class="bg-light py-5">
<div class="container" style="max-width:460px">
    <div class="card p-4 shadow-sm text-center">
        <i class="bi bi-shield-lock fs-1" style="color:#FF4B32"></i>
        <h1 class="h4 fw-bold mt-2">{{ __('Enter the 6-digit code') }}</h1>
        <p class="small text-muted">{{ __('Open Google Authenticator (or Microsoft Authenticator) on your phone and type the code shown for TDS School Owner.') }}</p>
        <form method="POST" action="{{ route('two-factor.verify') }}" class="d-grid gap-3">
            @csrf
            <input name="code" class="form-control form-control-lg text-center fs-3" style="letter-spacing:.3em" inputmode="numeric" autocomplete="one-time-code" maxlength="9" autofocus required>
            @error('code')<div class="text-danger small">{{ $message }}</div>@enderror
            <button class="btn btn-navy btn-lg">{{ __('Verify') }}</button>
        </form>
        <p class="small text-muted mt-3 mb-0">{{ __('Lost your phone? Type one of your recovery codes instead.') }}</p>
    </div>
</div>
</div>
@endsection
