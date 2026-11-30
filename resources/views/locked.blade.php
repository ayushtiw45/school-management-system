@extends('layouts.app')
@section('title', $info['title'])
@section('content')
<div class="card border-0 shadow-sm mx-auto overflow-hidden" style="max-width:640px;border-radius:18px">
    <div class="p-4 text-white" style="background:linear-gradient(135deg,#17191C,#2B2F35)">
        <div class="d-flex align-items-center gap-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:56px;height:56px;background:#FF4B32"><i class="bi bi-lock-fill fs-3"></i></span>
            <div><div class="small text-uppercase" style="letter-spacing:.12em;color:#FF8A78">Locked in your {{ $info['current'] }} package</div>
                <h1 class="h4 mb-0 text-white"><i class="bi {{ $info['icon'] }}"></i> {{ $info['title'] }}</h1></div>
        </div>
    </div>
    <div class="card-body p-4">
        <p>{{ $info['plan'] ? 'Upgrade to unlock:' : 'This is not available in your package.' }}</p>
        <ul class="list-unstyled">
            @foreach($info['points'] as $pt)<li class="mb-2"><i class="bi bi-check-circle-fill me-2" style="color:#FF4B32"></i>{{ $pt }}</li>@endforeach
        </ul>
        @if($info['plan'])
            <div class="border rounded-3 p-3 d-flex flex-wrap align-items-center gap-3 bg-light mb-3">
                <div><div class="small text-muted">Unlock with</div><div class="fw-bold fs-5">{{ $info['plan'] }}</div><div class="small text-muted">{{ $info['users'] }}</div></div>
                <div class="ms-auto text-end"><div class="fw-bold fs-4">₹{{ $info['price'] }}</div><div class="small text-muted">per month + GST</div></div>
            </div>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('billing', ['plan' => $info['plan_code']]) }}" class="btn btn-primary btn-lg w-100"><i class="bi bi-unlock"></i> Upgrade to {{ $info['plan'] }}</a>
            @else
                <div class="alert alert-light border mb-0">Ask your school admin to upgrade the package.</div>
            @endif
        @endif
        <div class="text-center mt-3"><a href="{{ route('dashboard') }}" class="small">Back to dashboard</a></div>
    </div>
</div>
@endsection
