@extends('layouts.site')
@section('title', $page['h1'])
@section('meta_title', $page['meta_title'])
@section('description', $page['description'])
@section('og_image', asset('assets/demo/'.$page['shots'][0][0].'.webp'))

@php
    $wa = preg_replace('/\D/', '', (string) \App\Models\PlatformSetting::get('contact_whatsapp'));
    $link = fn ($s) => $s === 'pricing' ? route('pricing') : route('page.'.$s);
    $label = fn ($s) => $s === 'pricing' ? 'Pricing' : $pages[$s]['nav'];
    $icon = fn ($s) => $s === 'pricing' ? 'bi-tag' : $pages[$s]['icon'];
    $watch = route('demo-tour').'#watch'.($page['watch'] ? '-'.$page['watch'] : '');
@endphp

@push('schema')
<script type="application/ld+json">{!! json_encode([
    "\u{40}context" => 'https://schema.org',
    '@graph' => [
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/').'/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $page['h1'], 'item' => url()->current()],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $page['faqs'])],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
<style>
    .fp .wrap { max-width:1180px; margin:auto; padding-inline:max(5vw,16px); }
    .fp section { padding-block:clamp(3rem,6vw,5rem); }
    .fp h2 { font-size:clamp(1.6rem,3vw,2.3rem); line-height:1.1; margin:0 0 .6rem; text-wrap:balance; }
    .fp-eye { color:var(--b); text-transform:uppercase; letter-spacing:.16em; font-size:.76rem; font-weight:700; margin-bottom:.6rem; }
    .fp-hero { background:var(--k); color:#fff; padding-block:clamp(2.5rem,6vw,4.5rem) 0 !important; overflow:hidden; }
    .fp-hero h1 { color:#fff; font-size:clamp(2.1rem,4.8vw,3.6rem); line-height:1.04; margin:0 0 1rem; text-wrap:balance; }
    .fp-hero .lead { color:#C4CAD0; max-width:62ch; font-size:1.12rem; }
    .fp-crumb { font-size:.85rem; color:#8C959F; margin-bottom:1rem; }
    .fp-crumb a { color:#C4CAD0; text-decoration:none; }
    .fp-btns { display:flex; flex-wrap:wrap; gap:.7rem; margin:1.6rem 0 0; }
    .fp-btns .btn-outline-light { border-radius:999px; }
    .fp-shots { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr)); gap:18px; margin-top:2.6rem; align-items:end; }
    .fp-shot { margin:0; }
    .fp-shot .fr { background:#2B2F35; border-radius:12px 12px 0 0; padding:8px 8px 0; }
    .fp-shot.ph .fr { max-width:300px; margin:auto; border-radius:22px 22px 0 0; padding:8px 8px 0; }
    .fp-shot img { width:100%; height:auto; display:block; border-radius:6px 6px 0 0; }
    .fp-shot.ph img { border-radius:16px 16px 0 0; max-height:460px; object-fit:cover; object-position:top; }
    .fp-shot figcaption { color:#AEB6BF; font-size:.85rem; text-align:center; padding:.6rem 0 1rem; }
    .fp-intro { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:2.5rem; }
    .fp-intro p { color:var(--k2); line-height:1.75; font-size:1.05rem; }
    .fp-groups { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr)); gap:14px; margin-top:1.6rem; }
    .fp-group { background:#fff; border:1px solid var(--ln); border-radius:16px; padding:18px; }
    .fp-group h3 { font-size:1.08rem; margin:0 0 .6rem; }
    .fp-group ul { list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:.45rem; }
    .fp-group li { display:flex; gap:.5rem; color:var(--k2); font-size:.95rem; line-height:1.45; }
    .fp-group li::before { content:"\2713"; color:var(--b); font-weight:800; }
    .fp-steps { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr)); gap:14px; margin-top:1.6rem; counter-reset:st; }
    .fp-step { background:var(--k); color:#fff; border-radius:16px; padding:20px; counter-increment:st; }
    .fp-step::before { content:counter(st); display:grid; place-items:center; width:34px; height:34px; border-radius:50%; background:var(--b); font-weight:800; margin-bottom:.8rem; }
    .fp-step h3 { color:#fff; font-size:1.05rem; margin:0 0 .3rem; }
    .fp-step p { color:#AEB6BF; margin:0; font-size:.93rem; }
    .fp-plan { display:flex; gap:.7rem; align-items:flex-start; background:var(--bs); border-radius:14px; padding:14px 16px; margin-top:1.4rem; color:var(--k2); }
    .fp-plan i { color:var(--bd); font-size:1.2rem; }
    .fp-faq details { background:#fff; border:1px solid var(--ln); border-radius:12px; padding:16px 20px; margin-bottom:10px; }
    .fp-faq summary { cursor:pointer; font-weight:600; color:var(--k); }
    .fp-faq details p { margin:10px 0 0; color:var(--mu); }
    .fp-rel { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr)); gap:12px; margin-top:1.4rem; }
    .fp-rel a { display:flex; align-items:center; gap:.7rem; background:#fff; border:1px solid var(--ln); border-radius:14px; padding:14px 16px; text-decoration:none; color:var(--k); font-weight:600; }
    .fp-rel a:hover { border-color:var(--b); }
    .fp-rel i { color:var(--b); font-size:1.3rem; }
    .fp-cta { background:var(--b); color:#fff; }
    .fp-cta h2 { color:#fff; }
    @media (max-width:767.98px) { .fp-intro { grid-template-columns:minmax(0,1fr); gap:0; } }
</style>
@endpush

@section('content')
<div class="fp">
    <section class="fp-hero">
        <div class="wrap">
            <nav class="fp-crumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> &rsaquo; {{ $page['h1'] }}</nav>
            <div class="fp-eye">{{ $page['eyebrow'] }}</div>
            <h1>{{ $page['h1'] }}</h1>
            <p class="lead mb-0">{{ $page['lead'] }}</p>
            <div class="fp-btns">
                <a href="{{ route('register') }}" class="btn btn-amber btn-lg px-4">Start free for {{ $trialDays }} days</a>
                <a href="{{ route('demo', ['from' => 'demo-page']) }}" class="btn btn-outline-light btn-lg px-4">Book a free demo</a>
                <a href="{{ $watch }}" class="btn btn-outline-light btn-lg px-4"><i class="bi bi-play-circle"></i> Watch the demo</a>
            </div>
            <div class="fp-shots">
                @foreach($page['shots'] as [$shot, $kind, $cap])
                    <figure class="fp-shot {{ $kind === 'phone' ? 'ph' : '' }}">
                        <div class="fr"><img src="{{ asset('assets/demo/'.$shot.'.webp') }}" alt="{{ $cap }} in TDS school management software" @if($kind === 'phone') width="720" height="1300" @else width="1920" height="1200" @endif @if(! $loop->first) loading="lazy" @endif></div>
                        <figcaption>{{ $cap }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    <section>
        <div class="wrap fp-intro">
            @foreach($page['intro'] as $p)<p>{{ $p }}</p>@endforeach
        </div>
    </section>

    <section style="background:var(--sf)">
        <div class="wrap">
            <div class="fp-eye">Features</div>
            <h2>What you get</h2>
            <div class="fp-groups">
                @foreach($page['groups'] as [$h, $items])
                    <div class="fp-group"><h3>{{ $h }}</h3><ul>@foreach($items as $it)<li>{{ $it }}</li>@endforeach</ul></div>
                @endforeach
            </div>
            @if($page['plan'])
                <div class="fp-plan"><i class="bi bi-box-seam"></i><div>{{ $page['plan'] }} <a href="{{ route('pricing') }}">See pricing</a></div></div>
            @endif
        </div>
    </section>

    <section>
        <div class="wrap">
            <div class="fp-eye">How it works</div>
            <h2>Simple steps for your staff</h2>
            <div class="fp-steps">
                @foreach($page['steps'] as [$h, $t])
                    <div class="fp-step"><h3>{{ $h }}</h3><p>{{ $t }}</p></div>
                @endforeach
            </div>
        </div>
    </section>

    <section style="background:var(--sf)" class="fp-faq">
        <div class="wrap" style="max-width:900px">
            <div class="fp-eye">FAQ</div>
            <h2>Common questions</h2>
            <div class="mt-3">
                @foreach($page['faqs'] as [$q, $a])
                    <details @if($loop->first) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
                @endforeach
            </div>
        </div>
    </section>

    <section>
        <div class="wrap">
            <div class="fp-eye">More from TDS School</div>
            <h2>Related modules</h2>
            <div class="fp-rel">
                @foreach($page['related'] as $r)
                    <a href="{{ $link($r) }}"><i class="bi {{ $icon($r) }}"></i>{{ $label($r) }}</a>
                @endforeach
                <a href="{{ route('demo-tour') }}"><i class="bi bi-play-circle"></i>See every module in the demo</a>
            </div>
        </div>
    </section>

    <section class="fp-cta">
        <div class="wrap d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <h2>Try it with your own school</h2>
                <p class="mb-0" style="max-width:52ch">Every module is free for the first {{ $trialDays }} days. No card needed.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <a class="btn btn-light btn-lg px-4" href="{{ route('register') }}">Start free</a>
                <a class="btn btn-outline-light btn-lg px-4" style="border-radius:999px" href="{{ route('demo', ['from' => 'demo-page']) }}">Book a free demo</a>
                @if($wa)<a class="text-white fw-semibold text-decoration-none" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp us</a>@endif
            </div>
        </div>
    </section>
</div>
@endsection
