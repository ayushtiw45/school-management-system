@extends('layouts.site')
@section('title', 'Pricing')
@section('meta_title', 'School ERP Software Price in India: Plans from ₹'.$fromPrice.'/month | TDS School')
@section('description', 'School management software price in India: Basic, Standard and Premium plans from ₹'.$fromPrice.' a month, yearly discount, free trial and no Autopay. See what each plan includes.')

@php
    $faqs = [
        ['How much does school management software cost?', 'TDS School packages start from ₹'.$fromPrice.' a month. You can pay for 1, 3, 6 or 12 months at a time, and the yearly price is lower than paying month by month.'],
        ['Is there a free trial?', 'Yes. Every module is free for the first '.$trialDays.' days. No card is needed.'],
        ['Is GST extra?', $gstRate > 0 ? 'Yes. Prices are plus '.($gstRate + 0).'% GST.' : 'The prices shown are the full prices.'],
        ['Is there Autopay?', 'No. You pay once for the period you choose. When it ends, your data stays safe and you can renew any time.'],
        ['Are SMS charges included?', 'SMS to parents works with SMS packs, which are bought separately with any package. The one-click WhatsApp reminder is free in every package.'],
        ['Can I change my plan later?', 'Yes. You can upgrade or downgrade any time, and the days already paid are carried over to the new package.'],
    ];
@endphp

@push('schema')
<script type="application/ld+json">{!! json_encode([
    "\u{40}context" => 'https://schema.org',
    '@graph' => [
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/').'/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Pricing', 'item' => route('pricing')],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
<style>
    .pp .wrap { max-width:1180px; margin:auto; padding-inline:max(5vw,16px); }
    .pp section { padding-block:clamp(3rem,6vw,5rem); }
    .pp h2 { font-size:clamp(1.6rem,3vw,2.3rem); margin:0 0 .6rem; }
    .pp-eye { color:var(--b); text-transform:uppercase; letter-spacing:.16em; font-size:.76rem; font-weight:700; margin-bottom:.6rem; }
    .pp-hero { background:var(--k); color:#fff; }
    .pp-hero h1 { color:#fff; font-size:clamp(2rem,4.6vw,3.3rem); line-height:1.05; margin:0 0 1rem; }
    .pp-hero p { color:#C4CAD0; max-width:62ch; font-size:1.1rem; margin:0; }
    .pp-plans { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr)); gap:16px; }
    .pp-plan { border:1px solid var(--ln); border-radius:18px; padding:26px; display:flex; flex-direction:column; background:#fff; }
    .pp-plan.best { border:2px solid var(--b); box-shadow:0 20px 40px rgba(255,75,50,.15); }
    .pp-plan h3 { font-size:1.3rem; margin:0; }
    .pp-price { font-family:var(--hf); font-size:2.2rem; font-weight:800; color:var(--k); margin-top:.6rem; }
    .pp-price small { font-size:.95rem; color:var(--mu); font-weight:500; font-family:var(--bf); }
    .pp-plan ul { list-style:none; padding:0; margin:1rem 0 1.4rem; display:flex; flex-direction:column; gap:.4rem; }
    .pp-plan li { display:flex; gap:.5rem; font-size:.95rem; }
    .pp-plan li i { color:#16a34a; }
    .pp-plan li.no { color:var(--gl); } .pp-plan li.no i { color:var(--gl); }
    .pp-plan .btn { margin-top:auto; }
    .pp-core { columns:2 260px; gap:2rem; list-style:none; padding:0; margin:1rem 0 0; }
    .pp-core li { break-inside:avoid; display:flex; gap:.5rem; padding:.3rem 0; }
    .pp-core li::before { content:"\2713"; color:var(--b); font-weight:800; }
    .pp-faq details { background:#fff; border:1px solid var(--ln); border-radius:12px; padding:16px 20px; margin-bottom:10px; }
    .pp-faq summary { cursor:pointer; font-weight:600; color:var(--k); }
    .pp-faq details p { margin:10px 0 0; color:var(--mu); }
    .pp-mods { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:1rem; }
    .pp-mods a { border:1px solid var(--ln); border-radius:999px; padding:.4rem .9rem; text-decoration:none; color:var(--k); font-weight:600; font-size:.92rem; background:#fff; }
    .pp-mods a:hover { border-color:var(--b); color:var(--b); }
</style>
@endpush

@section('content')
<div class="pp">
    <section class="pp-hero">
        <div class="wrap">
            <div class="pp-eye">Pricing</div>
            <h1>School ERP software price</h1>
            <p>Simple packages for every school size, from ₹{{ $fromPrice }} a month. Every module is free for the first {{ $trialDays }} days — no card and no Autopay.@if($gstRate > 0) Prices are plus {{ $gstRate + 0 }}% GST.@endif</p>
        </div>
    </section>

    <section>
        <div class="wrap">
            <div class="pp-plans">
                @foreach($plans as $plan)
                    <div class="pp-plan {{ $plan->is_popular ? 'best' : '' }}">
                        @if($plan->is_popular)<div class="mb-2"><span class="badge rounded-pill" style="background:#FF4B32">Most popular</span></div>@endif
                        <h3>{{ $plan->name }}</h3>
                        <div class="small text-muted">{{ $plan->tagline }}</div>
                        <div class="pp-price">₹{{ number_format((float) $plan->price_monthly) }} <small>per month</small></div>
                        <div class="small text-muted">or ₹{{ number_format((float) $plan->price_yearly) }} per year @if($plan->yearlySaving() > 0)· <span class="text-success fw-semibold">save ₹{{ number_format($plan->yearlySaving()) }}</span>@endif</div>
                        <ul>
                            <li><i class="bi bi-check-circle-fill"></i>{{ $plan->max_students ? 'Up to '.number_format($plan->max_students).' students' : 'Unlimited students' }}</li>
                            <li><i class="bi bi-check-circle-fill"></i>{{ $plan->max_users ? $plan->max_users.' logins' : 'Unlimited logins' }}</li>
                            <li><i class="bi bi-check-circle-fill"></i>Admissions, students, fees & receipts</li>
                            @foreach(\App\Models\Plan::FEATURES as $k => $text)
                                <li class="{{ $plan->has($k) ? '' : 'no' }}"><i class="bi {{ $plan->has($k) ? 'bi-check-circle-fill' : 'bi-x-circle' }}"></i>{{ $text }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('register') }}" class="btn {{ $plan->is_popular ? 'btn-amber' : 'btn-outline-dark' }} btn-lg w-100" style="border-radius:999px">Start free</a>
                    </div>
                @endforeach
            </div>
            <p class="text-muted small mt-3 mb-0"><i class="bi bi-chat-text"></i> SMS to parents: buy SMS packs separately, with any package. The WhatsApp reminder button is free in every package.</p>
        </div>
    </section>

    <section style="background:var(--sf)">
        <div class="wrap">
            <div class="pp-eye">In every package</div>
            <h2>Included in all plans</h2>
            <ul class="pp-core">
                @foreach(\App\Models\Plan::CORE as $c)<li>{{ $c }}</li>@endforeach
                <li>Student attendance</li>
                <li>Built-in help assistant</li>
                <li>Daily backup of your data</li>
            </ul>
            <h3 class="h5 fw-bold mt-4 mb-0">See each module</h3>
            <div class="pp-mods">
                @foreach($pages as $s => $p)<a href="{{ route('page.'.$s) }}">{{ $p['nav'] }}</a>@endforeach
                <a href="{{ route('demo-tour') }}">Watch the demo</a>
            </div>
        </div>
    </section>

    <section class="pp-faq">
        <div class="wrap" style="max-width:900px">
            <div class="pp-eye">FAQ</div>
            <h2>Questions about price</h2>
            <div class="mt-3">
                @foreach($faqs as [$q, $a])
                    <details @if($loop->first) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
                @endforeach
            </div>
            <div class="d-flex flex-wrap gap-3 mt-4">
                <a href="{{ route('register') }}" class="btn btn-amber btn-lg px-4">Start free for {{ $trialDays }} days</a>
                <a href="{{ route('demo', ['from' => 'demo-page']) }}" class="btn btn-outline-dark btn-lg px-4" style="border-radius:999px">Book a free demo</a>
            </div>
        </div>
    </section>
</div>
@endsection
