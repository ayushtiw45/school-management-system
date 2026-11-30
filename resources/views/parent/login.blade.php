@extends('parent.layout')
@section('title', 'Login')
@section('content')
<div class="p-card mt-2">
    <h1 class="h5 fw-bold mb-1">{{ __('Parent login') }}</h1>
    <p class="small muted">{{ __('See fees, receipts, attendance and results of your child, and pay fees online.') }}</p>
    <form method="POST" action="{{ route('parent.login.post', $school) }}" class="d-grid gap-3">
        @csrf
        <div><label class="form-label small fw-semibold">{{ __('Student ID') }}</label><input name="student_id" value="{{ old('student_id') }}" class="form-control form-control-lg text-uppercase" placeholder="e.g. STU26-0001" required autocomplete="username"></div>
        <div><label class="form-label small fw-semibold">{{ __('Mobile number') }}</label><input name="mobile" value="{{ old('mobile') }}" class="form-control form-control-lg" inputmode="numeric" placeholder="{{ __('Mobile given at admission') }}" required></div>
        <button class="btn btn-brand btn-lg">{{ __('Log in') }}</button>
    </form>
    <p class="small muted mt-3 mb-0">{{ __('The Student ID is on the fee receipt and ID card. Brothers and sisters with the same mobile number are shown together.') }}</p>
</div>
@endsection
