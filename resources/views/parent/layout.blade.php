<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#17191C">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Parent portal') · {{ $school->displayName() }}</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <style>
        :root { --b:#FF4B32; --k:#17191C; --sf:#F4F5F7; --ln:#E3E6EA; --mu:#6E7882; }
        body { background:var(--sf); color:var(--k); font-family:Inter, system-ui, -apple-system, 'Segoe UI', sans-serif; padding-bottom:84px; }
        .p-top { background:var(--k); color:#fff; padding:14px 16px 18px; padding-top:max(14px, env(safe-area-inset-top)); }
        .p-top img { width:40px; height:40px; border-radius:10px; background:#fff; object-fit:contain; }
        .p-wrap { max-width:640px; margin:0 auto; padding:0 14px; }
        .p-card { background:#fff; border:1px solid var(--ln); border-radius:16px; padding:16px; }
        .p-nav { position:fixed; left:0; right:0; bottom:0; background:#fff; border-top:1px solid var(--ln); display:flex; padding-bottom:env(safe-area-inset-bottom); z-index:10; }
        .p-nav a { flex:1; text-align:center; padding:9px 4px 8px; color:var(--mu); text-decoration:none; font-size:.74rem; font-weight:600; }
        .p-nav a i { display:block; font-size:1.3rem; }
        .p-nav a.on { color:var(--b); }
        .btn-brand { background:var(--b); color:#fff; border:0; border-radius:999px; font-weight:700; }
        .btn-brand:hover { background:#E23A22; color:#fff; }
        .kid { display:inline-flex; align-items:center; gap:.4rem; border:1px solid rgb(255 255 255 / .25); border-radius:999px; padding:.25rem .7rem; color:#fff; text-decoration:none; font-size:.82rem; }
        .kid.on { background:#fff; color:var(--k); }
        .muted { color:var(--mu); }
        .text-uppercase::placeholder { text-transform:none; }
    </style>
</head>
<body>
<div class="p-top">
    <div class="p-wrap px-0">
        <div class="d-flex align-items-center gap-2">
            @if($school->logoUrl())<img src="{{ $school->logoUrl() }}" alt="">@endif
            <div class="me-auto" style="min-width:0"><div class="small" style="opacity:.7">{{ __('Parent portal') }}</div><div class="fw-bold text-truncate">{{ $school->displayName() }}</div></div>
            <div class="d-flex gap-1 me-1">@foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<a href="{{ route('locale', $code) }}" class="btn btn-sm {{ app()->getLocale() === $code ? 'btn-light' : 'btn-outline-light' }} py-0 px-2" style="border-radius:999px;font-size:.75rem">{{ $code === 'hi' ? 'हि' : 'EN' }}</a>@endforeach</div>
            @isset($student)<form method="POST" action="{{ route('parent.logout', $school) }}">@csrf<button class="btn btn-sm btn-outline-light" style="border-radius:999px">{{ __('Logout') }}</button></form>@endisset
        </div>
        @if(isset($children) && $children->count() > 1)
            <div class="d-flex flex-wrap gap-2 mt-3">
                @foreach($children as $c)<a href="{{ route('parent.switch', [$school, $c->id]) }}" class="kid {{ $c->id === $student->id ? 'on' : '' }}"><i class="bi bi-person"></i>{{ $c->first_name }}</a>@endforeach
            </div>
        @endif
    </div>
</div>
<div class="p-wrap mt-3">
    @foreach(['success' => 'success', 'error' => 'danger'] as $k => $t)@if(session($k))<div class="alert alert-{{ $t }} small">{{ session($k) }}</div>@endif @endforeach
    @if($errors->any())<div class="alert alert-danger small">{{ $errors->first() }}</div>@endif
    @yield('content')
</div>
@isset($student)
<nav class="p-nav">
    @foreach(['parent.home' => ['bi-house', 'Home'], 'parent.fees' => ['bi-wallet2', 'Fees'], 'parent.attendance' => ['bi-calendar-check', 'Attendance'], 'parent.results' => ['bi-journal-check', 'Results']] as $r => [$ic, $lb])
        <a href="{{ route($r, $school) }}" class="{{ request()->routeIs($r.'*') ? 'on' : '' }}"><i class="bi {{ $ic }}"></i>{{ __($lb) }}</a>
    @endforeach
</nav>
@endisset
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@stack('scripts')
</body>
</html>
