@extends('layouts.site')
@section('title', __('Book a free demo'))
@section('meta_title', 'Book a Free School Management Software Demo | TDS School')
@section('description', 'Book a free demo of TDS School management software. We set up your classes and fees and show your staff admissions, fee receipts, attendance and reports. Lucknow and all of India.')
@section('content')
@php($wa = preg_replace('/\D/', '', (string) \App\Models\PlatformSetting::get('contact_whatsapp')))
<div class="bg-light py-5">
<div class="container" style="max-width:720px">
    <div class="card p-4 p-md-5 shadow-sm">
        @if($thanks ?? false)
            <div class="text-center py-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i>
                <h1 class="h3 fw-bold mt-3">{{ __('Thank you!') }}</h1>
                <p class="text-muted">{{ __('We will call you within one working day to fix a time for your free demo.') }}</p>
                @if($wa)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="btn btn-success"><i class="bi bi-whatsapp"></i> {{ __('Chat with us now') }}</a>@endif
                <a href="{{ route('home') }}" class="btn btn-outline-dark ms-2">{{ __('Back to home') }}</a>
            </div>
        @else
            <div class="text-center mb-4">
                <div class="eyebrow">{{ __('Free demo') }}</div>
                <h1 class="h3 fw-bold mt-1">{{ __('See the software working for your school') }}</h1>
                <p class="text-muted mb-0">{{ __('A 20-minute online or in-person demo. No charges, no obligation.') }}</p>
            </div>
            @include('site.flash')
            <form method="POST" action="{{ route('demo.store') }}" class="row g-3">
                @csrf
                <input type="hidden" name="source" value="{{ in_array(request('from'), ['catalog', 'demo-page'], true) ? request('from') : 'website' }}">
                <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="col-md-6"><label class="form-label">{{ __('Your name') }} *</label><input name="name" value="{{ old('name') }}" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">{{ __('Mobile') }} *</label><input name="phone" value="{{ old('phone') }}" class="form-control" inputmode="tel" required></div>
                <div class="col-12"><label class="form-label">{{ __('School name') }} *</label><input name="school_name" value="{{ old('school_name') }}" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">{{ __('City') }}</label><input name="city" value="{{ old('city') }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">{{ __('Number of students') }}</label><select name="students" class="form-select"><option value="">—</option>@foreach(['Up to 200', '200–500', '500–1000', 'More than 1000'] as $o)<option @selected(old('students') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-12"><label class="form-label">{{ __('Email') }}</label><input type="email" name="email" value="{{ old('email') }}" class="form-control"></div>
                <div class="col-12"><label class="form-label">{{ __('Anything you want to see?') }}</label><textarea name="message" rows="3" class="form-control">{{ old('message') }}</textarea></div>
                <div class="col-12"><button class="btn btn-amber btn-lg w-100">{{ __('Book my free demo') }}</button></div>
            </form>
        @endif
    </div>
</div>
</div>
@endsection
