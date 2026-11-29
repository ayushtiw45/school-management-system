@extends('layouts.site')
@section('title', __('Catalog'))
@section('description', '13 powerful modules in one simple program: admissions, students, fees, receipts, reports, expenses, transport, staff & payroll, enquiries and WhatsApp reminders.')

@php
    $cat = require resource_path('data/catalog.php');
    $steps = $cat['steps'];
    $pages = $cat['pages'];
    $drawn = ['modules', 'mosaic', 'company'];
    $wa = preg_replace('/\D/', '', (string) \App\Models\PlatformSetting::get('contact_whatsapp'));
    $phone = \App\Models\PlatformSetting::get('contact_phone');
    $email = \App\Models\PlatformSetting::get('contact_email');
    $demoUrl = $wa ? 'https://wa.me/'.$wa.'?text='.rawurlencode('Hello, I would like a free demo of the TDS School Management Software.') : route('contact');
    $shot = fn ($k) => asset('assets/catalog/'.$k.'.webp');
    $two = fn ($n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    $moduleIcons = ['bi-person-plus', 'bi-people', 'bi-diagram-3', 'bi-cash-coin', 'bi-receipt', 'bi-bar-chart-line', 'bi-speedometer2', 'bi-wallet2', 'bi-shield-lock', 'bi-bus-front', 'bi-person-badge', 'bi-telephone-inbound', 'bi-whatsapp'];
    $moduleNames = $steps[array_search(9, array_column($steps, 'page'))]['lists'][0][1];
    $seenPage = [];
@endphp

@push('styles')
<style>
    /* Catalog: text steps scroll on the left, a laptop stays fixed on the right and changes its screen per step. On phones the laptop sits on top. */
    .cat { --navh:72px; overflow-x:clip; background:linear-gradient(180deg,#fff 0,var(--sf) 100%); }
    .cat-bar { position:fixed; left:0; top:0; height:3px; width:100%; transform-origin:0 50%; transform:scaleX(0); background:var(--b); z-index:1040; }
    .cat-grid { display:grid; grid-template-columns:minmax(0,.92fr) minmax(0,1.08fr); gap:0 4.5rem; }
    .cat-steps { min-width:0; }

    /* steps */
    .cat-step { min-height:72vh; padding-block:13vh; display:flex; flex-direction:column; justify-content:center; gap:1.1rem; transition:opacity .5s ease; scroll-margin-top:var(--navh); }
    .cat-step.cover { min-height:calc(100vh - var(--navh)); padding-block:6vh 10vh; }
    .cat-step p { margin:0; color:var(--k2); line-height:1.7; max-width:62ch; }
    .cat-eyebrow { color:var(--b); text-transform:uppercase; letter-spacing:.16em; font-size:.76rem; font-weight:700; }
    .cat-h1 { font-size:clamp(2.4rem,5.2vw,4.1rem); line-height:1.02; margin:0; text-wrap:balance; }
    .cat-h1 span { color:var(--b); display:block; }
    .cat-lead { font-size:1.15rem; }
    .cat-lead b { font-family:var(--hf); color:var(--k); font-size:1.3rem; letter-spacing:-.01em; }
    .cat-tri { font-family:var(--hf); font-weight:800; letter-spacing:.32em; font-size:.82rem; color:var(--k); display:flex; gap:.9rem; flex-wrap:wrap; }
    .cat-tri i { color:var(--b); font-style:normal; }
    .cat-strong { font-family:var(--hf); font-weight:700; color:var(--k) !important; font-size:1.15rem; }
    .cat-btns { display:flex; flex-wrap:wrap; gap:.6rem; margin-top:.3rem; }
    .cat-powered { font-size:.86rem; color:var(--mu); display:flex; flex-wrap:wrap; gap:.3rem 1rem; }
    .cat-powered b { color:var(--k); }
    .cat-cue { font-size:.8rem; color:var(--mu); font-weight:600; display:flex; align-items:center; gap:.4rem; margin-top:1.2rem; }
    .cat-cue i { display:inline-block; animation:catBob 1.8s ease-in-out infinite; color:var(--b); }
    @keyframes catBob { 50% { transform:translateY(5px); } }

    .cat-pagehead { display:flex; align-items:center; gap:.85rem; }
    .cat-pno { font-family:var(--hf); font-weight:800; font-size:2.6rem; line-height:1; color:transparent; -webkit-text-stroke:1.5px var(--b); letter-spacing:-.02em; }
    .cat-plabel { font-size:.74rem; font-weight:700; letter-spacing:.14em; text-transform:uppercase; color:var(--mu); line-height:1.35; }
    .cat-plabel b { display:block; color:var(--b); }
    .cat-h2 { font-size:clamp(1.8rem,3.3vw,2.65rem); line-height:1.08; margin:0; text-wrap:balance; }
    .cat-module { display:flex; align-items:center; gap:.6rem; margin-top:.4rem; }
    .cat-module span { font-size:.72rem; font-weight:700; letter-spacing:.12em; text-transform:uppercase; background:var(--k); color:#fff; border-radius:999px; padding:.28rem .75rem; }
    .cat-module::after { content:""; flex:1; height:1px; background:var(--ln); }
    .cat-h3 { font-size:1.55rem; margin:0; }
    .cat-lt { font-family:var(--hf); font-size:1.08rem; font-weight:700; color:var(--k); margin:.5rem 0 .1rem; letter-spacing:-.01em; }
    .cat-intro { font-size:1.08rem; color:var(--mu) !important; }

    .cat-list { list-style:none; margin:0; padding:0; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.55rem 1.4rem; }
    .cat-list li { display:flex; gap:.55rem; align-items:flex-start; line-height:1.45; font-size:.96rem; min-width:0; }
    .cat-list li::before { content:""; flex:none; width:18px; height:18px; margin-top:1px; border-radius:50%; background:var(--bs) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%23FF4B32' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round' d='m4.5 8.2 2.3 2.3 4.7-4.9'/%3E%3C/svg%3E") center/12px no-repeat; }
    .cat-num { list-style:none; margin:0; padding:0; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.5rem 1.4rem; counter-reset:m; }
    .cat-num li { counter-increment:m; display:flex; gap:.7rem; align-items:baseline; font-weight:600; color:var(--k); border-bottom:1px dashed var(--ln); padding-bottom:.45rem; }
    .cat-num li::before { content:counter(m, decimal-leading-zero); font-family:var(--hf); font-weight:800; color:var(--b); font-size:.9rem; font-variant-numeric:tabular-nums; }
    .cat-chips { display:flex; flex-wrap:wrap; gap:.45rem; }
    .cat-chips span { border:1px solid var(--ln); background:#fff; border-radius:999px; padding:.38rem .85rem; font-size:.9rem; font-weight:600; color:var(--k); }
    .cat-benefits { background:var(--k); color:#fff; border-radius:20px; padding:1.3rem 1.4rem; display:flex; flex-direction:column; gap:.7rem; margin-top:.4rem; }
    .cat-benefits .cat-lt { color:#fff; margin:0; }
    .cat-benefits .cat-list li { color:#E9ECEF; }
    .cat-benefits .cat-list li::before { background-color:rgb(255 75 50 / .22); }
    .cat-flow { display:flex; flex-wrap:wrap; align-items:center; gap:.45rem; }
    .cat-flow span { background:var(--bs); color:var(--bd); font-weight:700; font-size:.88rem; border-radius:10px; padding:.45rem .75rem; }
    .cat-flow span:last-child { background:var(--b); color:#fff; }
    .cat-flow i { color:var(--gl); }
    .cat-cards { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.8rem; }
    .cat-card { background:#fff; border:1px solid var(--ln); border-radius:16px; padding:1rem 1.05rem; display:flex; flex-direction:column; gap:.35rem; min-width:0; }
    .cat-card i { font-size:1.3rem; color:var(--b); }
    .cat-card b { font-family:var(--hf); color:var(--k); }
    .cat-card p { font-size:.9rem; color:var(--mu) !important; line-height:1.55 !important; }
    .cat-note { font-size:.85rem !important; color:var(--mu) !important; display:flex; gap:.45rem; }
    .cat-closing { font-family:var(--hf); font-weight:800; font-size:clamp(1.25rem,2.2vw,1.6rem); color:var(--k) !important; line-height:1.25 !important; letter-spacing:-.02em; margin-top:.8rem !important; padding-top:1rem; border-top:3px solid var(--b); max-width:28ch !important; text-wrap:balance; }
    .cat-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:.7rem; }
    .cat-stats div { border:1px solid var(--ln); background:#fff; border-radius:16px; padding:.9rem 1rem; min-width:0; }
    .cat-stats b { display:block; font-family:var(--hf); font-size:1.65rem; color:var(--b); line-height:1.1; letter-spacing:-.02em; }
    .cat-stats span { font-size:.84rem; color:var(--mu); line-height:1.3; display:block; margin-top:.25rem; }
    .cat-cta { background:var(--b); color:#fff; border-radius:22px; padding:1.6rem; display:flex; flex-direction:column; gap:.8rem; margin-top:.6rem; }
    .cat-cta h3 { color:#fff; margin:0; font-size:1.6rem; }
    .cat-cta p { color:#fff !important; opacity:.92; }
    .cat-cta .btn { align-self:flex-start; background:#fff; color:var(--b); font-family:var(--hf); font-weight:800; border-radius:999px; letter-spacing:.04em; }
    .cat-cta .btn:hover { background:var(--k); color:#fff; }
    .cat-contact { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.8rem 1.4rem; margin:0; }
    .cat-contact div { min-width:0; }
    .cat-contact dt { font-size:.72rem; letter-spacing:.12em; text-transform:uppercase; color:var(--mu); font-weight:700; }
    .cat-contact dd { margin:0; font-weight:600; color:var(--k); overflow-wrap:anywhere; }
    .cat-contact a { color:var(--k); text-decoration:none; } .cat-contact a:hover { color:var(--b); }
    .cat-sign { font-family:var(--hf); font-weight:800; letter-spacing:.2em; color:var(--k); margin-top:1rem; }
    .cat-sign span { display:block; letter-spacing:0; font-weight:600; color:var(--b); font-size:1.05rem; margin-top:.2rem; }

    /* the laptop */
    .cat-media { position:sticky; top:var(--navh); height:calc(100vh - var(--navh)); display:flex; flex-direction:column; justify-content:center; gap:1.1rem; align-self:start; z-index:5; }
    .cat-media::before { content:""; position:absolute; inset:18% -8% 22% 4%; background:radial-gradient(closest-side, rgb(255 75 50 / .16), transparent); filter:blur(10px); z-index:-1; transition:opacity .6s; }
    .cat-device { width:100%; margin-inline:auto; transition:transform .7s cubic-bezier(.2,.7,.2,1); }
    .cat-device.pop { transform:translateY(-6px) scale(1.012); }
    .lap { background:#17191C; border-radius:18px 18px 6px 6px; padding:1.6% 1.6% 2.4%; box-shadow:0 40px 70px -40px rgb(23 25 28 / .55), inset 0 0 0 1px #2B2F35; position:relative; }
    .lap::before { content:""; position:absolute; top:.65%; left:50%; width:6px; height:6px; margin-left:-3px; border-radius:50%; background:#34383F; }
    .lap-screen { position:relative; aspect-ratio:16/10; border-radius:6px; overflow:hidden; background:#fff; container-type:inline-size; }
    .lap-base { height:clamp(10px,1.6vw,18px); margin:0 -6%; background:linear-gradient(180deg,#D7DBE0 0,#B9BFC6 60%,#9CA3AB 100%); border-radius:0 0 18px 18px; position:relative; }
    .lap-base::before { content:""; position:absolute; left:50%; top:0; width:16%; margin-left:-8%; height:45%; background:#AEB4BB; border-radius:0 0 10px 10px; }
    .scr { position:absolute; inset:0; opacity:0; transform:translateY(3%) scale(1.03); transition:opacity .6s cubic-bezier(.2,.7,.2,1), transform .8s cubic-bezier(.2,.7,.2,1); }
    .scr.on { opacity:1; transform:none; }
    .scr img { width:100%; height:100%; object-fit:cover; object-position:top left; display:block; }
    .cat-cap { display:flex; align-items:center; gap:.8rem; font-size:.9rem; min-width:0; }
    .cat-cap span { flex:none; font-weight:700; color:var(--b); font-variant-numeric:tabular-nums; letter-spacing:.04em; font-size:.8rem; text-transform:uppercase; }
    .cat-cap b { color:var(--k); font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; min-width:0; }
    .cat-dots { display:flex; gap:6px; }
    .cat-dots a { flex:1; height:4px; border-radius:2px; background:var(--ln); transition:background .4s; position:relative; }
    .cat-dots a::after { content:""; position:absolute; inset:-8px 0; }
    .cat-dots a.done { background:var(--gl); }
    .cat-dots a.on { background:var(--b); }
    .cat-dots a:focus-visible { outline:2px solid var(--b); outline-offset:3px; }

    /* drawn screens (sizes follow the screen width) */
    .draw { position:absolute; inset:0; display:flex; flex-direction:column; }
    .dm { background:#fff; padding:4cqw 4.5cqw; gap:3cqw; }
    .dm-head { display:flex; align-items:center; gap:1.6cqw; font-family:var(--hf); font-weight:800; color:var(--k); font-size:3.2cqw; }
    .dm-head img { width:5.5cqw; height:5.5cqw; border-radius:1.4cqw; }
    .dm-head span { margin-left:auto; font-family:var(--bf); font-size:1.9cqw; font-weight:700; color:#fff; background:var(--b); border-radius:9cqw; padding:.6cqw 1.8cqw; }
    .dm-grid { flex:1; display:flex; flex-wrap:wrap; justify-content:center; align-content:center; gap:1.6cqw; }
    .dm-grid div { width:calc((100% - 6.4cqw) / 5); background:var(--sf); border:1px solid var(--ln); border-radius:1.8cqw; padding:1.8cqw 1.2cqw; display:flex; flex-direction:column; align-items:center; gap:1cqw; text-align:center; font-size:1.65cqw; font-weight:600; color:var(--k); line-height:1.2; }
    .dm-grid i { font-size:3.6cqw; color:var(--b); line-height:1; }
    .dmo { background:linear-gradient(135deg,var(--bs),#fff 60%); padding:4cqw; display:grid; grid-template-columns:1fr 1fr; grid-template-rows:1fr 1fr; gap:2.4cqw; }
    .dmo div { border-radius:1.6cqw; overflow:hidden; box-shadow:0 2cqw 4cqw -2cqw rgb(23 25 28 / .35); background:var(--sf); }
    .dmo img { width:100%; height:100%; object-fit:cover; object-position:top left; display:block; }
    .dco { background:#17191C; color:#fff; padding:6cqw; justify-content:center; gap:3.6cqw; }
    .dco-top { display:flex; align-items:center; gap:2.6cqw; }
    .dco-top img { width:11cqw; height:11cqw; border-radius:2.6cqw; background:#fff; }
    .dco-top b { font-family:var(--hf); font-size:5cqw; letter-spacing:-.02em; line-height:1; display:block; }
    .dco-top small { color:var(--b); font-weight:700; font-size:2.2cqw; letter-spacing:.16em; text-transform:uppercase; }
    .dco-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:2cqw; }
    .dco-stats div { border:1px solid #2B2F35; border-radius:2cqw; padding:2.4cqw; }
    .dco-stats b { display:block; font-family:var(--hf); font-size:4.4cqw; color:var(--b); line-height:1.1; }
    .dco-stats span { font-size:1.9cqw; color:var(--gl); }
    .dco-line { font-size:2.3cqw; color:var(--gl); display:flex; justify-content:space-between; gap:2cqw; border-top:1px solid #2B2F35; padding-top:2.6cqw; }

    /* entrance animation, only when the script runs and the viewer allows motion */
    .cat-anim .cat-step > * { opacity:0; transform:translateY(22px); transition:opacity .7s ease, transform .8s cubic-bezier(.2,.7,.2,1); }
    .cat-anim .cat-step.seen > * { opacity:1; transform:none; }
    @for ($d = 2; $d <= 12; $d++)
    .cat-anim .cat-step.seen > :nth-child({{ $d }}) { transition-delay:{{ ($d - 1) * 60 }}ms; }
    @endfor
    @media (min-width:992px) { .cat-anim .cat-step:not(.on) { opacity:.38; } }

    @media (max-width:991.98px) {
        .cat-grid { grid-template-columns:minmax(0,1fr); }
        .cat-media { grid-row:1; height:auto; gap:.45rem; padding:.7rem 0 .55rem; background:#fff; margin-inline:calc(-1 * var(--bs-gutter-x, 1.5rem) * .5); padding-inline:calc(var(--bs-gutter-x, 1.5rem) * .5); box-shadow:0 14px 18px -16px rgb(23 25 28 / .35); }
        .cat-media::before { display:none; }
        .cat-device { width:min(100%, calc(30vh * 1.55)); }
        .lap { border-radius:12px 12px 4px 4px; }
        .lap-base { margin:0 -4%; border-radius:0 0 12px 12px; }
        .cat-cap { font-size:.82rem; justify-content:center; }
        .cat-step, .cat-step.cover { min-height:0; padding-block:2.6rem; }
        .cat-step.cover { padding-top:1.6rem; }
        .cat-step + .cat-step { border-top:1px solid var(--ln); }
        .cat-device.pop { transform:none; }
    }
    @media (max-width:575.98px) {
        .cat-list, .cat-cards, .cat-contact { grid-template-columns:minmax(0,1fr); }
        .cat-stats b { font-size:1.25rem; }
        .cat-pno { font-size:2.1rem; }
    }
    @media (prefers-reduced-motion:reduce) {
        .scr, .cat-device, .cat-step, .cat-media::before { transition:none !important; }
        .cat-cue i { animation:none; }
    }
</style>
@endpush

@section('content')
<div class="cat" id="catalog">
    <div class="cat-bar" id="catBar"></div>
    <div class="container-xl">
        <div class="cat-grid">
            <div class="cat-steps">
                @foreach($steps as $i => $s)
                    @php($first = ! isset($seenPage[$s['page']]))
                    @php($seenPage[$s['page']] = true)
                    <section class="cat-step {{ $s['type'] ?? '' }} {{ $i === 0 ? 'on' : '' }}" data-screen="{{ $s['screen'] }}" data-page="{{ $s['page'] }}" data-caption="{{ $s['caption'] }}" @if($first) id="page-{{ $s['page'] }}" @endif>
                        @if(($s['type'] ?? '') === 'cover')
                            <div class="cat-eyebrow">The Digital Strokes · School Management Software</div>
                            <h1 class="cat-h1">Smarter School Management <span>Starts Here.</span></h1>
                            <p class="cat-lead"><b>13 Powerful Modules. One Simple Program.</b><br>From the admission form to the year-end fee summary.</p>
                            <p>A comprehensive digital solution designed to simplify school administration, financial management, student records, staff management and transport operations.</p>
                            <div class="cat-tri">SMART <i>•</i> SIMPLE <i>•</i> CONNECTED</div>
                            <p class="cat-strong">One Software. Complete School Management.</p>
                            <div class="cat-btns">
                                <a class="btn btn-amber btn-lg" href="{{ $demoUrl }}" @if($wa) target="_blank" rel="noopener" @endif><i class="bi bi-calendar-check"></i> Book a free demo</a>
                                <a class="btn btn-outline-dark btn-lg" href="{{ route('register') }}">Start free</a>
                            </div>
                            <div class="cat-powered"><span>Powered by <b>The Digital Strokes</b></span><span>schoolapp.thedigitalstrokes.in</span></div>
                            <div class="cat-cue"><i class="bi bi-arrow-down"></i> Scroll to explore all 10 pages</div>
                        @else
                            @if(! empty($s['page_title']))
                                <div class="cat-pagehead"><span class="cat-pno">{{ $two($s['page']) }}</span><span class="cat-plabel">Page {{ $two($s['page']) }} / {{ $two(count($pages)) }}<b>{{ $s['page_label'] }}</b></span></div>
                                <h2 class="cat-h2">{{ $s['page_title'] }}</h2>
                            @endif
                            @if(! empty($s['page_intro']))<p class="cat-intro">{{ $s['page_intro'] }}</p>@endif
                            @foreach($s['paras'] ?? [] as $para)<p>{{ $para }}</p>@endforeach
                            @if(! empty($s['stats']))
                                <div class="cat-stats">@foreach($s['stats'] as [$big, $label])<div><b>{{ $big }}</b><span>{{ $label }}</span></div>@endforeach</div>
                            @endif
                            @if(! empty($s['module']))
                                <div class="cat-module"><span>Module {{ $two($s['module']) }}</span></div>
                                <h3 class="cat-h3">{{ $s['title'] }}</h3>
                            @endif
                            @if(! empty($s['desc']))<p>{{ $s['desc'] }}</p>@endif
                            @foreach(array_merge($s['lists'] ?? [], ['cards'], $s['lists_after'] ?? []) as $list)
                                @if($list === 'cards')
                                    @if(! empty($s['cards']))
                                        <h4 class="cat-lt">{{ $s['cards'][0] }}</h4>
                                        <div class="cat-cards">@foreach($s['cards'][1] as [$icon, $t, $d])<div class="cat-card"><i class="bi {{ $icon }}"></i><b>{{ $t }}</b><p>{{ $d }}</p></div>@endforeach</div>
                                    @endif
                                    @continue
                                @endif
                                @php([$lt, $items] = $list)
                                @php($style = $list[2] ?? 'check')
                                @if($style === 'benefits')
                                    <div class="cat-benefits"><h4 class="cat-lt">{{ $lt }}</h4><ul class="cat-list">@foreach($items as $it)<li>{{ $it }}</li>@endforeach</ul></div>
                                @else
                                    @if($lt)<h4 class="cat-lt">{{ $lt }}</h4>@endif
                                    @if($style === 'roles')
                                        <div class="cat-chips">@foreach($items as $it)<span>{{ $it }}</span>@endforeach</div>
                                    @elseif($style === 'numbered')
                                        <ol class="cat-num">@foreach($items as $it)<li>{{ $it }}</li>@endforeach</ol>
                                    @else
                                        <ul class="cat-list">@foreach($items as $it)<li>{{ $it }}</li>@endforeach</ul>
                                    @endif
                                @endif
                            @endforeach
                            @if(! empty($s['flow']))
                                <h4 class="cat-lt">{{ $s['flow'][0] }}</h4>
                                <div class="cat-flow">@foreach($s['flow'][1] as $k => $f)@if($k)<i class="bi bi-arrow-right"></i>@endif<span>{{ $f }}</span>@endforeach</div>
                            @endif
                            @if(! empty($s['note']))<p class="cat-note"><i class="bi bi-info-circle"></i> {{ $s['note'] }}</p>@endif
                            @if(($s['type'] ?? '') === 'about')
                                <div class="cat-cta">
                                    <h3>Ready to Digitise Your School?</h3>
                                    <p>Discover how our School Management Software can simplify your institution's daily operations and administrative responsibilities.</p>
                                    <a class="btn btn-lg" href="{{ $demoUrl }}" @if($wa) target="_blank" rel="noopener" @endif>BOOK YOUR FREE DEMO TODAY</a>
                                </div>
                                <dl class="cat-contact">
                                    <div><dt>Company Website</dt><dd><a href="https://www.thedigitalstrokes.in" target="_blank" rel="noopener">www.thedigitalstrokes.in</a></dd></div>
                                    <div><dt>School ERP Website</dt><dd><a href="{{ route('home') }}">schoolapp.thedigitalstrokes.in</a></dd></div>
                                    @if($phone)<div><dt>Contact Number</dt><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">{{ $phone }}</a></dd></div>@endif
                                    @if($wa)<div><dt>WhatsApp</dt><dd><a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">+{{ $wa }}</a></dd></div>@endif
                                    @if($email)<div><dt>Email Address</dt><dd><a href="mailto:{{ $email }}">{{ $email }}</a></dd></div>@endif
                                    <div><dt>Location</dt><dd>Lucknow, Uttar Pradesh, India</dd></div>
                                </dl>
                                <div class="cat-sign">THE DIGITAL STROKES<span>Your School. Your Growth. Our Technology.</span></div>
                            @endif
                            @if(! empty($s['closing']))<p class="cat-closing">{{ $s['closing'] }}</p>@endif
                        @endif
                    </section>
                @endforeach
            </div>

            <aside class="cat-media" aria-label="Software screens">
                <div class="cat-device" id="catDevice">
                    <div class="lap">
                        <div class="lap-screen">
                            <div class="scr on" data-layer="0"><img src="{{ $shot($steps[0]['screen']) }}" alt="{{ $steps[0]['caption'] }}" width="1280" height="800" fetchpriority="high"></div>
                            <div class="scr" data-layer="1"><img alt="" width="1280" height="800" decoding="async"></div>
                            <div class="scr draw dm" data-drawn="modules" aria-hidden="true">
                                <div class="dm-head"><img src="{{ asset('assets/tds-mark.png') }}" alt="">TDS School ERP<span>13 modules</span></div>
                                <div class="dm-grid">@foreach($moduleNames as $k => $m)<div><i class="bi {{ $moduleIcons[$k] }}"></i>{{ $m }}</div>@endforeach</div>
                            </div>
                            <div class="scr draw dmo" data-drawn="mosaic" aria-hidden="true">
                                @foreach(['dashboard', 'collect', 'transport', 'staff'] as $m)<div><img data-src="{{ $shot($m) }}" alt="" width="1280" height="800"></div>@endforeach
                            </div>
                            <div class="scr draw dco" data-drawn="company" aria-hidden="true">
                                <div class="dco-top"><img src="{{ asset('assets/tds-mark.png') }}" alt=""><div><small>Lucknow · India</small><b>The Digital Strokes</b></div></div>
                                <div class="dco-stats"><div><b>60+</b><span>Clients served</span></div><div><b>₹1 Cr+</b><span>Meta Ads managed</span></div><div><b>13</b><span>ERP modules</span></div></div>
                                <div class="dco-line"><span>Your School. Your Growth. Our Technology.</span><span>thedigitalstrokes.in</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="lap-base"></div>
                </div>
                <div class="cat-cap"><span id="catPageNo">Page 01 / {{ $two(count($pages)) }}</span><b id="catCaption">{{ $steps[0]['caption'] }}</b></div>
                <nav class="cat-dots" aria-label="Catalog pages">
                    @foreach($pages as $n => $label)<a href="#page-{{ $n }}" class="{{ $n === 1 ? 'on' : '' }}" title="Page {{ $n }}: {{ $label }}" aria-label="Page {{ $n }}: {{ $label }}"></a>@endforeach
                </nav>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var root = document.getElementById('catalog');
    if (!root) return;
    var steps = [].slice.call(root.querySelectorAll('.cat-step'));
    var media = root.querySelector('.cat-media');
    var device = document.getElementById('catDevice');
    var bar = document.getElementById('catBar');
    var pageNo = document.getElementById('catPageNo');
    var caption = document.getElementById('catCaption');
    var dots = [].slice.call(root.querySelectorAll('.cat-dots a'));
    var layers = [].slice.call(root.querySelectorAll('[data-layer]'));
    var drawn = {};
    [].forEach.call(root.querySelectorAll('[data-drawn]'), function (el) { drawn[el.dataset.drawn] = el; });
    var base = @json(asset('assets/catalog')) + '/';
    var total = {{ count($pages) }};
    var nav = document.querySelector('.site-nav');
    var motion = !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var desktop = window.matchMedia('(min-width: 992px)');
    var cur = 0, shown = steps[0].dataset.screen, token = 0, active = 0, prefetched = {};

    function two(n) { return (n < 10 ? '0' : '') + n; }
    function measure() { root.style.setProperty('--navh', (nav ? nav.offsetHeight : 0) + 'px'); }

    function prefetch(i) {
        for (var k = i + 1; k <= i + 2 && k < steps.length; k++) {
            var key = steps[k].dataset.screen;
            if (drawn[key] || prefetched[key]) continue;
            prefetched[key] = true;
            (new Image()).src = base + key + '.webp';
        }
    }

    function show(key, alt) {
        if (key === shown) return;
        shown = key;
        var t = ++token;
        if (drawn[key]) {
            if (key === 'mosaic') [].forEach.call(drawn.mosaic.querySelectorAll('img[data-src]'), function (im) { im.src = im.dataset.src; im.removeAttribute('data-src'); });
            layers.forEach(function (l) { l.classList.remove('on'); });
            Object.keys(drawn).forEach(function (k) { drawn[k].classList.toggle('on', k === key); });
            return;
        }
        var next = layers[1 - cur], img = next.querySelector('img');
        img.src = base + key + '.webp';
        img.alt = alt;
        var ready = img.decode ? img.decode() : Promise.resolve();
        ready.catch(function () {}).then(function () {
            if (t !== token) return;
            Object.keys(drawn).forEach(function (k) { drawn[k].classList.remove('on'); });
            layers[cur].classList.remove('on');
            next.classList.add('on');
            cur = 1 - cur;
        });
    }

    function activate(i) {
        if (i === active) return;
        var prevPage = steps[active].dataset.page;
        active = i;
        var s = steps[i], page = +s.dataset.page;
        steps.forEach(function (el, k) { el.classList.toggle('on', k === i); });
        show(s.dataset.screen, s.dataset.caption);
        caption.textContent = s.dataset.caption;
        pageNo.textContent = 'Page ' + two(page) + ' / ' + two(total);
        dots.forEach(function (d, k) { d.classList.toggle('on', k + 1 === page); d.classList.toggle('done', k + 1 < page); });
        if (motion && prevPage !== s.dataset.page) {
            device.classList.add('pop');
            setTimeout(function () { device.classList.remove('pop'); }, 450);
        }
        prefetch(i);
    }

    var ticking = false;
    function update() {
        ticking = false;
        var vh = window.innerHeight;
        var line = desktop.matches ? vh * 0.5 : media.getBoundingClientRect().bottom + Math.min(90, vh * 0.12);
        var idx = 0;
        for (var k = 0; k < steps.length; k++) { if (steps[k].getBoundingClientRect().top <= line) idx = k; else break; }
        var max = document.documentElement.scrollHeight - vh;
        if (max > 0 && window.scrollY >= max - 2) idx = steps.length - 1;
        activate(idx);
        bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, window.scrollY / max) : 0) + ')';
    }
    function onScroll() { if (!ticking) { ticking = true; requestAnimationFrame(update); } }

    if (motion && 'IntersectionObserver' in window) {
        root.classList.add('cat-anim');
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('seen'); io.unobserve(e.target); } });
        }, { rootMargin: '0px 0px -12% 0px', threshold: 0.05 });
        steps.forEach(function (s) { io.observe(s); });
        steps[0].classList.add('seen');
    }

    dots.forEach(function (d) {
        d.addEventListener('click', function (e) {
            var target = document.querySelector(d.getAttribute('href'));
            if (!target) return;
            e.preventDefault();
            var y = target.getBoundingClientRect().top + window.scrollY - (desktop.matches ? (nav ? nav.offsetHeight : 0) : media.getBoundingClientRect().bottom - 10);
            window.scrollTo({ top: y, behavior: motion ? 'smooth' : 'auto' });
        });
    });

    measure();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', function () { measure(); onScroll(); });
    prefetch(0);
    update();
})();
</script>
@endpush
