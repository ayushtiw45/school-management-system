@extends('layouts.site')
@section('title', __('Refund & Cancellation Policy'))
@section('content')
@php($trialDays = \App\Models\PlatformSetting::get('trial_days'))
<div class="container py-5" style="max-width:820px">
    <h1 class="fw-bold mb-4">{{ __('Refund & Cancellation Policy') }}</h1>
    <h2 class="h5 mt-4">{{ __('Free trial') }}</h2>
    <p>{{ __('Every new school can use all modules free for :days days. No payment or card is needed, so there is nothing to cancel.', ['days' => $trialDays]) }}</p>
    <h2 class="h5 mt-4">{{ __('Packages') }}</h2>
    <p>{{ __('After the free days, a package (Basic, Standard or Premium) is bought with a one-time payment for 1, 3, 6 or 12 months. Nothing is charged automatically; you decide when to renew.') }}</p>
    <h2 class="h5 mt-4">{{ __('Cancellation') }}</h2>
    <p>{{ __('Simply do not renew. When the package period ends, your account becomes read-only and your data stays safe. Schools still on the old Autopay can click "Cancel Autopay" on Plan & Billing.') }}</p>
    <h2 class="h5 mt-4">{{ __('Refunds') }}</h2>
    <p>{{ __('Package payments are not refunded, except when you were charged by mistake (for example, charged twice). Write to us within 7 days of such a charge and we refund it to the original payment method within 5–7 working days.') }}</p>
    <h2 class="h5 mt-4">{{ __('Delivery') }}</h2>
    <p>{{ __('This is online software. Your account is unlocked immediately after payment; nothing is shipped.') }}</p>
    <p class="mt-4"><a href="{{ route('contact') }}">{{ __('Contact us') }}</a></p>
</div>
@endsection
