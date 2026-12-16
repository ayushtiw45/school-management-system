<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ school('name') }}</title>
    <link rel="icon" href="{{ (\App\Support\Tenant::school()?->isWhiteLabel() && \App\Support\Tenant::school()->logoUrl()) ? \App\Support\Tenant::school()->logoUrl() : asset('favicon.png') }}">
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#17191C; --amber:#FF4B32; }
        body { font-family: 'Inter', system-ui, sans-serif; background:#f4f6fa; font-size:.92rem; }
        .sidebar { width:250px; background:var(--navy); height:100vh; height:100dvh; position:fixed; top:0; bottom:0; left:0; overscroll-behavior:contain; z-index:1030; overflow-y:auto; transition:transform .2s; }
        .sidebar .brand { color:#fff; font-weight:700; padding:1.1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.08); }
        .sidebar .brand small { color:var(--amber); display:block; font-weight:500; font-size:.7rem; letter-spacing:.08em; text-transform:uppercase; }
        .sidebar .nav-head { color:rgba(255,255,255,.4); font-size:.68rem; text-transform:uppercase; letter-spacing:.1em; padding:1rem 1.25rem .35rem; }
        .sidebar a.nav-link { color:rgba(255,255,255,.75); padding:.5rem 1.25rem; border-left:3px solid transparent; }
        .sidebar a.nav-link:hover { color:#fff; background:rgba(255,255,255,.05); }
        .sidebar a.nav-link.active { color:#fff; background:rgba(255,75,50,.12); border-left-color:var(--amber); }
        .sidebar a.nav-link i { width:1.5rem; display:inline-block; }
        .sidebar.locked a.nav-link:not(.billing-link) { opacity:.55; }
        .sidebar a.plan-lock { opacity:.62; } .sidebar a.plan-lock:hover { opacity:1; } .sidebar a.plan-lock .bi-lock-fill { float:right; color:#FF4B32; font-size:.8rem; margin-top:.2rem; width:auto; }
        .sidebar .lock-tag { float:right; font-size:.62rem; background:#FF4B32; color:#fff; border-radius:999px; padding:.1rem .45rem; margin-top:.15rem; }
        .sidebar.locked a.nav-link:not(.billing-link)::after { content:'\F47B'; font-family:'bootstrap-icons'; float:right; color:var(--amber); }
        .main { margin-left:250px; }
        .topbar { background:#fff; border-bottom:1px solid #e5e7eb; }
        .card { border:1px solid #e7eaf0; border-radius:.75rem; box-shadow:0 1px 2px rgba(16,24,40,.04); }
        .card-header { background:#fff; border-bottom:1px solid #eef0f4; font-weight:600; }
        .stat .icon { width:44px; height:44px; border-radius:.6rem; display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
        .stat .value { font-size:1.4rem; font-weight:700; color:var(--navy); }
        .table > :not(caption) > * > * { padding:.55rem .65rem; }
        .table thead th { font-size:.75rem; text-transform:uppercase; letter-spacing:.04em; color:#6b7280; font-weight:600; background:#f9fafb; }
        .avatar { width:36px; height:36px; border-radius:50%; object-fit:cover; background:#e5e7eb; display:inline-flex; align-items:center; justify-content:center; font-weight:600; color:var(--navy); }
        .form-label { font-weight:500; font-size:.83rem; margin-bottom:.25rem; }
        .required::after { content:' *'; color:#dc3545; }
        @media (max-width: 991.98px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.show { transform:none; }
            .main { margin-left:0; }
        }
        @media print { .sidebar, .topbar, .no-print { display:none !important; } .main { margin:0; } }
        /* The Digital Strokes brand */
        h1, h2, h3, h4, h5, .h1, .h2, .h3, .h4, .h5, .brand, .navbar-brand, .stat .value, .stat .v { font-family:'Bricolage Grotesque','Inter',system-ui,sans-serif; letter-spacing:-.02em; }
        a { color:#FF4B32; } a:hover { color:#E23A22; }
        .btn-primary { --bs-btn-bg:#FF4B32; --bs-btn-border-color:#FF4B32; --bs-btn-hover-bg:#E23A22; --bs-btn-hover-border-color:#E23A22; --bs-btn-active-bg:#E23A22; --bs-btn-active-border-color:#E23A22; --bs-btn-disabled-bg:#FF4B32; --bs-btn-disabled-border-color:#FF4B32; --bs-btn-color:#fff; --bs-btn-hover-color:#fff; }
        .btn-outline-primary { --bs-btn-color:#FF4B32; --bs-btn-border-color:#FF4B32; --bs-btn-hover-bg:#FF4B32; --bs-btn-hover-border-color:#FF4B32; --bs-btn-active-bg:#E23A22; --bs-btn-active-border-color:#E23A22; --bs-btn-hover-color:#fff; }
        .btn-check:checked + .btn-outline-primary { background:#FF4B32; border-color:#FF4B32; color:#fff; }
        .form-control:focus, .form-select:focus { border-color:#FF4B32; box-shadow:0 0 0 .2rem rgb(255 75 50 / .15); }
        .form-check-input:checked { background-color:#FF4B32; border-color:#FF4B32; }
        .nav-tabs .nav-link.active { color:#FF4B32; }
        .page-link { color:#FF4B32; } .active > .page-link { background:#FF4B32; border-color:#FF4B32; }
    </style>
    @stack('styles')
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#17191C">
    <link rel="apple-touch-icon" href="{{ asset('assets/icon-192.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
</head>
<body>
@php($u = auth()->user())
<nav class="sidebar {{ ($access['state'] ?? null) === 'locked' ? 'locked' : '' }}" id="sidebar">
    <div class="brand d-flex align-items-center gap-2">
        @if($brandSchool && $brandSchool->isWhiteLabel())
            @if($brandSchool->logoUrl())<img src="{{ $brandSchool->logoUrl() }}" alt="" style="width:38px;height:38px;border-radius:10px;background:#fff;object-fit:contain">@endif
            <span><small>School Management</small>{{ school('name') }}</span>
        @else
            <img src="{{ asset('assets/tds-mark.png') }}" alt="" style="width:34px;height:34px;border-radius:10px;background:#fff"><span><small>TDS School Management</small>{{ school('name') }}</span>
        @endif
    </div>
    <div class="nav flex-column py-2">
        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i>{{ __('Dashboard') }}</a>

        @if($u->canAdmit())
            <div class="nav-head">{{ __('Reception') }}</div>
            @if($brandSchool->hasFeature('reception'))
            <a class="nav-link {{ request()->routeIs('enquiries.create') ? 'active' : '' }}" href="{{ route('enquiries.create') }}"><i class="bi bi-chat-square-text"></i>{{ __('New Enquiry') }}</a>
            <a class="nav-link {{ request()->routeIs('enquiries.index', 'enquiries.show') ? 'active' : '' }}" href="{{ route('enquiries.index') }}"><i class="bi bi-telephone-forward"></i>{{ __('Enquiries & Follow-ups') }}</a>
            @else
            <a class="nav-link plan-lock" href="{{ route('billing') }}" data-upgrade="reception"><i class="bi bi-chat-square-text"></i>{{ __('New Enquiry') }}<i class="bi bi-lock-fill"></i></a>
            <a class="nav-link plan-lock" href="{{ route('billing') }}" data-upgrade="reception"><i class="bi bi-telephone-forward"></i>{{ __('Enquiries & Follow-ups') }}<i class="bi bi-lock-fill"></i></a>
            @endif
            <a class="nav-link {{ request()->routeIs('admissions.create') ? 'active' : '' }}" href="{{ route('admissions.create') }}"><i class="bi bi-person-plus"></i>{{ __('New Admission') }}</a>
            <a class="nav-link {{ request()->routeIs('admissions.index') ? 'active' : '' }}" href="{{ route('admissions.index') }}"><i class="bi bi-inboxes"></i>{{ __('Admission List') }}</a>
            @if($brandSchool->hasFeature('reception'))<a class="nav-link {{ request()->routeIs('enquiries.report') ? 'active' : '' }}" href="{{ route('enquiries.report') }}"><i class="bi bi-calendar-day"></i>{{ __('Daily Report') }}</a>@else<a class="nav-link plan-lock" href="{{ route('billing') }}" data-upgrade="reception"><i class="bi bi-calendar-day"></i>{{ __('Daily Report') }}<i class="bi bi-lock-fill"></i></a>@endif
        @endif

        <div class="nav-head">{{ __('Students') }}</div>
        <a class="nav-link {{ request()->routeIs('students.index', 'students.show', 'students.edit', 'students.leave') ? 'active' : '' }}" href="{{ route('students.index') }}"><i class="bi bi-people"></i>{{ __('All Students') }}</a>
        @if($u->canMarkAttendance())
            <a class="nav-link {{ request()->routeIs('attendance.*') ? 'active' : '' }}" href="{{ route('attendance.index') }}"><i class="bi bi-calendar-check"></i>{{ __('Student Attendance') }}</a>
        @endif
        @if($u->hasRole('admin', 'principal', 'teacher'))
            @if($brandSchool->hasFeature('exams'))
                <a class="nav-link {{ request()->routeIs('exams.*') ? 'active' : '' }}" href="{{ route('exams.index') }}"><i class="bi bi-journal-check"></i>{{ __('Exams & Results') }}</a>
            @else
                <a class="nav-link plan-lock" href="{{ route('billing') }}" data-upgrade="exams"><i class="bi bi-journal-check"></i>{{ __('Exams & Results') }}<i class="bi bi-lock-fill"></i></a>
            @endif
        @endif
        @if($u->hasRole('admin', 'principal'))
            <a class="nav-link {{ request()->routeIs('students.promote') ? 'active' : '' }}" href="{{ route('students.promote') }}"><i class="bi bi-arrow-up-circle"></i>{{ __('Promote Students') }}</a>
        @endif

        @if($u->canSeeStaff() && ! $brandSchool->hasFeature('staff'))
            <div class="nav-head">{{ __('Staff & Teachers') }}</div>
            @foreach([['bi-person-workspace', 'Staff Dashboard'], ['bi-people-fill', 'All Staff'], ['bi-calendar2-check', 'Staff Attendance'], ['bi-calendar2-x', 'Leave'], ['bi-table', 'Timetable'], ['bi-wallet2', 'Payroll']] as [$ic, $lb])
                <a class="nav-link plan-lock" href="{{ route('billing') }}" data-upgrade="staff"><i class="bi {{ $ic }}"></i>{{ __($lb) }}<i class="bi bi-lock-fill"></i></a>
            @endforeach
        @elseif($u->canSeeStaff())
            <div class="nav-head">{{ __('Staff & Teachers') }} @if(! $u->canManageStaff())<span class="badge text-bg-secondary ms-1" style="font-size:.6rem">view only</span>@endif</div>
            <a class="nav-link {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}" href="{{ route('staff.dashboard') }}"><i class="bi bi-person-workspace"></i>{{ __('Staff Dashboard') }}</a>
            <a class="nav-link {{ request()->routeIs('staff.employees.*', 'staff.letter', 'staff.idcards') ? 'active' : '' }}" href="{{ route('staff.employees.index') }}"><i class="bi bi-people-fill"></i>{{ __('All Staff') }}</a>
            <a class="nav-link {{ request()->routeIs('staff.attendance.*') ? 'active' : '' }}" href="{{ route('staff.attendance.index') }}"><i class="bi bi-calendar2-check"></i>{{ __('Staff Attendance') }}</a>
            <a class="nav-link {{ request()->routeIs('staff.leaves.*') ? 'active' : '' }}" href="{{ route('staff.leaves.index') }}"><i class="bi bi-calendar2-x"></i>{{ __('Leave') }}</a>
            <a class="nav-link {{ request()->routeIs('staff.timetable.*', 'staff.substitutions.*') ? 'active' : '' }}" href="{{ route('staff.timetable.index') }}"><i class="bi bi-table"></i>{{ __('Timetable') }}</a>
            <a class="nav-link {{ request()->routeIs('staff.academics') ? 'active' : '' }}" href="{{ route('staff.academics') }}"><i class="bi bi-journal-bookmark"></i>{{ __('Subjects & Class Teachers') }}</a>
            <a class="nav-link {{ request()->routeIs('staff.payroll.*', 'staff.advances.*') ? 'active' : '' }}" href="{{ route('staff.payroll.index') }}"><i class="bi bi-wallet2"></i>{{ __('Payroll') }}</a>
            <a class="nav-link {{ request()->routeIs('staff.reports.*') ? 'active' : '' }}" href="{{ route('staff.reports.index') }}"><i class="bi bi-file-earmark-bar-graph"></i>{{ __('Staff Reports') }}</a>
        @endif

        @if($u->canSeeAccounts())
            <div class="nav-head">{{ __('Fees & Payments') }} @if(! $u->canManageFees())<span class="badge text-bg-secondary ms-1" style="font-size:.6rem">view only</span>@endif</div>
            <a class="nav-link {{ request()->routeIs('payments.create') ? 'active' : '' }}" href="{{ route('payments.create') }}"><i class="bi bi-cash-coin"></i>{{ $u->canManageFees() ? __('Collect Fee') : __('Fees by Class') }}</a>
            <a class="nav-link {{ request()->routeIs('payments.index', 'payments.show') ? 'active' : '' }}" href="{{ route('payments.index') }}"><i class="bi bi-receipt"></i>{{ __('Payments') }}</a>
            <a class="nav-link {{ request()->routeIs('fees.pending') ? 'active' : '' }}" href="{{ route('fees.pending') }}"><i class="bi bi-hourglass-split"></i>{{ __('Pending Fees') }}</a>
            <a class="nav-link {{ request()->routeIs('fee-structure.*') ? 'active' : '' }}" href="{{ route('fee-structure.index') }}"><i class="bi bi-grid-3x3"></i>{{ __('Fee Structure') }}</a>
            <a class="nav-link {{ request()->routeIs('fee-heads.*') ? 'active' : '' }}" href="{{ route('fee-heads.index') }}"><i class="bi bi-tags"></i>{{ __('Fee Categories') }}</a>

            <div class="nav-head">{{ __('Reports & Accounts') }}</div>
            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-line"></i>{{ __('Reports') }}</a>
            <a class="nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}" href="{{ route('expenses.index') }}"><i class="bi bi-wallet"></i>{{ __('Expenses') }}</a>
            <a class="nav-link {{ request()->routeIs('expense-categories.*') ? 'active' : '' }}" href="{{ route('expense-categories.index') }}"><i class="bi bi-bookmarks"></i>{{ __('Expense Categories') }}</a>

            <div class="nav-head">{{ __('Notifications') }}</div>
            <a class="nav-link {{ request()->routeIs('notifications.index') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><i class="bi bi-chat-dots"></i>{{ __('Message Log') }}</a>
        @endif
        @if($u->canSeeTransport() && ! $brandSchool->hasFeature('transport'))
            <div class="nav-head">{{ __('Transport') }}</div>
            @foreach([['bi-bus-front', 'Transport Dashboard'], ['bi-signpost-split', 'Routes & Students'], ['bi-truck-front', 'Vehicles'], ['bi-person-vcard', 'Drivers & Conductors'], ['bi-fuel-pump', 'Fuel & Maintenance'], ['bi-graph-up-arrow', 'Profit & Loss']] as [$ic, $lb])
                <a class="nav-link plan-lock" href="{{ route('billing') }}" data-upgrade="transport"><i class="bi {{ $ic }}"></i>{{ __($lb) }}<i class="bi bi-lock-fill"></i></a>
            @endforeach
        @elseif($u->canSeeTransport())
            <div class="nav-head">{{ __('Transport') }} @if(! $u->canManageTransport())<span class="badge text-bg-secondary ms-1" style="font-size:.6rem">view only</span>@endif</div>
            <a class="nav-link {{ request()->routeIs('transport.dashboard') ? 'active' : '' }}" href="{{ route('transport.dashboard') }}"><i class="bi bi-bus-front"></i>{{ __('Transport Dashboard') }}</a>
            <a class="nav-link {{ request()->routeIs('transport.routes.*', 'transport.student.*') ? 'active' : '' }}" href="{{ route('transport.routes.index') }}"><i class="bi bi-signpost-split"></i>{{ __('Routes & Students') }}</a>
            <a class="nav-link {{ request()->routeIs('transport.vehicles.*') ? 'active' : '' }}" href="{{ route('transport.vehicles.index') }}"><i class="bi bi-truck-front"></i>{{ __('Vehicles') }}</a>
            <a class="nav-link {{ request()->routeIs('transport.staff.*') ? 'active' : '' }}" href="{{ route('transport.staff.index') }}"><i class="bi bi-person-vcard"></i>{{ __('Drivers & Conductors') }}</a>
            <a class="nav-link {{ request()->routeIs('transport.trips.*') ? 'active' : '' }}" href="{{ route('transport.trips.index') }}"><i class="bi bi-speedometer"></i>{{ __('Daily Trips') }}</a>
            <a class="nav-link {{ request()->routeIs('transport.attendance.*', 'transport.leaves.*') ? 'active' : '' }}" href="{{ route('transport.attendance.index') }}"><i class="bi bi-calendar-check"></i>{{ __('Staff Attendance') }}</a>
            @if($u->canSeeAccounts())<a class="nav-link {{ request()->routeIs('transport.salaries.*') ? 'active' : '' }}" href="{{ route('transport.salaries.index') }}"><i class="bi bi-cash-stack"></i>{{ __('Staff Salary') }}</a>@endif
            <a class="nav-link {{ request()->routeIs('transport.fuel.*') ? 'active' : '' }}" href="{{ route('transport.fuel.index') }}"><i class="bi bi-fuel-pump"></i>{{ __('Fuel') }}</a>
            <a class="nav-link {{ request()->routeIs('transport.maintenance.*', 'transport.vendors.*') ? 'active' : '' }}" href="{{ route('transport.maintenance.index') }}"><i class="bi bi-tools"></i>{{ __('Maintenance') }}</a>
            <a class="nav-link {{ request()->routeIs('transport.expenses.*') ? 'active' : '' }}" href="{{ route('transport.expenses.index') }}"><i class="bi bi-receipt-cutoff"></i>{{ __('Transport Expenses') }}</a>
            <a class="nav-link {{ request()->routeIs('transport.reports.*') ? 'active' : '' }}" href="{{ route('transport.reports.index') }}"><i class="bi bi-graph-up-arrow"></i>{{ __('Transport Reports') }}</a>
        @endif

        @if($u->hasRole('admin', 'principal'))
            @if(! $u->canSeeAccounts())<div class="nav-head">{{ __('Notifications') }}</div>@endif
            <a class="nav-link {{ request()->routeIs('notifications.announce') ? 'active' : '' }}" href="{{ route('notifications.announce') }}"><i class="bi bi-megaphone"></i>{{ __('Announcements') }}</a>
        @endif
        @if($u->isAdmin())
            <a class="nav-link {{ request()->routeIs('notifications.settings') ? 'active' : '' }}" href="{{ route('notifications.settings') }}"><i class="bi bi-bell"></i>{{ __('Message Settings') }}</a>
        @endif

        @if($u->hasRole('admin', 'principal'))
            <div class="nav-head">{{ __('Setup') }}</div>
            <a class="nav-link {{ request()->routeIs('classes.*') ? 'active' : '' }}" href="{{ route('classes.index') }}"><i class="bi bi-diagram-3"></i>{{ __('Classes & Sections') }}</a>
            <a class="nav-link {{ request()->routeIs('sessions.*') ? 'active' : '' }}" href="{{ route('sessions.index') }}"><i class="bi bi-calendar3"></i>{{ __('Academic Sessions') }}</a>
        @endif
        @if($u->isAdmin())
            <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}"><i class="bi bi-shield-lock"></i>{{ __('Users & Roles') }}</a>
            <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.edit') }}"><i class="bi bi-building-gear"></i>{{ __('School Settings') }}</a>
            @if($brandSchool->hasFeature('parent_portal'))
                <a class="nav-link {{ request()->routeIs('parent-portal.*') ? 'active' : '' }}" href="{{ route('parent-portal.show') }}"><i class="bi bi-phone"></i>{{ __('Parent Portal') }}</a>
            @else
                <a class="nav-link plan-lock" href="{{ route('billing') }}" data-upgrade="parent_portal"><i class="bi bi-phone"></i>{{ __('Parent Portal') }}<i class="bi bi-lock-fill"></i></a>
            @endif
        @endif
        @if($u->hasRole('admin', 'principal'))
            <a class="nav-link {{ request()->routeIs('data.*') ? 'active' : '' }}" href="{{ route('data.index') }}"><i class="bi bi-arrow-down-up"></i>{{ __('Import & Export') }}</a>
            <a class="nav-link {{ request()->routeIs('activity.*') ? 'active' : '' }}" href="{{ route('activity.index') }}"><i class="bi bi-clock-history"></i>{{ __('Activity Log') }}</a>
        @endif
        @if($u->hasRole('admin', 'principal') || (isset($access) && $access['state'] === 'locked'))
        <div class="nav-head">{{ __('Plan') }}</div>
        <a class="nav-link billing-link {{ request()->routeIs('billing') ? 'active' : '' }}" href="{{ route('billing') }}"><i class="bi bi-credit-card"></i>{{ __('Plan & Billing') }}</a>
        @endif
        <a class="nav-link billing-link" href="#" id="installApp" hidden><i class="bi bi-phone"></i>{{ __('Install app') }}</a>
    </div>
</nav>

<div class="main">
    <header class="topbar px-3 py-2 d-flex align-items-center gap-2 sticky-top">
        <button class="btn btn-sm btn-outline-secondary d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('show')"><i class="bi bi-list"></i></button>
        <h1 class="h6 mb-0 fw-semibold text-truncate">@yield('title', 'Dashboard')</h1>
        @php($tourSteps = (($access['state'] ?? null) !== 'locked') ? ((require resource_path('data/tours.php'))[request()->route()?->getName()] ?? []) : [])
        @if($tourSteps)<button type="button" class="btn btn-sm btn-outline-secondary ms-auto text-nowrap no-print" id="tourBtn" title="Show me how this page works"><i class="bi bi-signpost-2"></i><span class="d-none d-sm-inline"> {{ __('Page guide') }}</span></button>@endif
        <div class="{{ $tourSteps ? '' : 'ms-auto' }} dropdown">
            <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle"></i> <span class="d-none d-sm-inline">{{ $u->name }}</span>
                <span class="badge text-bg-secondary ms-1">{{ $u->roleLabel() }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('password.edit') }}"><i class="bi bi-key me-2"></i>{{ __('Change Password') }}</a></li>
                <li class="px-3 py-1 d-flex gap-1">@foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<a href="{{ route('locale', $code) }}" class="btn btn-sm {{ app()->getLocale() === $code ? 'btn-dark' : 'btn-outline-secondary' }} flex-fill">{{ $label }}</a>@endforeach</li>
                <li><a class="dropdown-item" href="{{ route('whats-new') }}" target="_blank"><i class="bi bi-stars me-2"></i>What's new (v{{ \App\Support\Changelog::latest()['version'] ?? '' }})</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Logout') }}</button></form></li>
            </ul>
        </div>
    </header>

    @isset($access)
        @if($access['state'] === 'locked')
            <div class="px-3 py-2 small d-flex align-items-center gap-2 text-white no-print" style="background:#17191C">
                <i class="bi bi-lock-fill"></i> All features are locked. Choose a package to unlock the software.
                <a href="{{ route('billing') }}" class="ms-auto btn btn-sm fw-semibold" style="background:#FF4B32;color:#fff">See packages</a>
            </div>
        @elseif($access['state'] === 'expired')
            <div class="px-3 py-2 small d-flex align-items-center gap-2 text-white bg-danger no-print">
                <i class="bi bi-lock"></i> {{ $access['school']->plan_id ? 'Your package has ended.' : 'Your free trial has ended.' }} Read-only mode: you can view and print, but new entries are disabled.
                <a href="{{ route('billing') }}" class="ms-auto text-white fw-semibold">Choose a package</a>
            </div>
        @elseif(! auth()->user()->hasRole('admin', 'principal'))
            {{-- trial / renew reminders are for the people who pay --}}
        @elseif($access['school']->onTrial() && ! $access['school']->plan_id)
            <div class="px-3 py-2 small d-flex align-items-center gap-2 no-print" style="background:#FFEEEB;border-bottom:1px solid #ffd2c9">
                <i class="bi bi-gift"></i> Free trial: every module is open. <strong>{{ $access['days'] }} day(s)</strong> left.
                <a href="{{ route('billing') }}" class="ms-auto fw-semibold">See packages</a>
            </div>
        @elseif($access['days'] !== null && $access['days'] <= 7)
            <div class="px-3 py-2 small d-flex align-items-center gap-2 no-print" style="background:#fff7e6;border-bottom:1px solid #f5d9a6">
                <i class="bi bi-hourglass-split"></i> Your {{ $access['school']->plan?->name }} package ends in <strong>{{ $access['days'] }} day(s)</strong>{{ $access['school']->liveSubscription() ? ' (Autopay renews it)' : '' }}.
                <a href="{{ route('billing') }}" class="ms-auto fw-semibold">Renew</a>
            </div>
        @endif
    @endisset

    <main class="p-3 p-md-4">
        @php($accountsPage = request()->routeIs('payments.*', 'fees.*', 'fee-structure.*', 'fee-heads.*', 'student-fees.*', 'expenses.*', 'expense-categories.*', 'notifications.index', 'transport.*'))
        @php($staffReadOnly = ($u->role === 'accountant' && request()->routeIs('staff.*') && ! request()->routeIs('staff.payroll.*', 'staff.advances.*'))
            || ($u->role === 'principal' && request()->routeIs('staff.payroll.*', 'staff.advances.*')))
        @if($staffReadOnly)
            <div class="alert alert-secondary py-2 small no-print"><i class="bi bi-eye"></i> View only on this page.</div>
            @push('scripts')
            <script>document.querySelectorAll('main form').forEach(f => { if ((f.getAttribute('method') || 'get').toLowerCase() !== 'get') { f.querySelectorAll('button, input[type=submit]').forEach(b => { b.disabled = true; b.title = 'View only'; }); } });</script>
            @endpush
        @endif
        @if($u->role === 'principal' && $accountsPage)
            <div class="alert alert-secondary py-2 small no-print"><i class="bi bi-eye"></i> View only — {{ request()->routeIs('transport.*') ? 'transport is managed by the transport and accounts team' : 'accounts are managed by the Accounts team' }}.</div>
            @push('scripts')
            <script>document.querySelectorAll('main form').forEach(f => { if ((f.getAttribute('method') || 'get').toLowerCase() !== 'get') { f.querySelectorAll('button, input[type=submit]').forEach(b => { b.disabled = true; b.title = 'View only'; }); } });</script>
            @endpush
        @endif
        @include('partials.flash')
        @yield('content')
    </main>
</div>

@auth @if(isset($brandSchool) && $brandSchool)@include('partials.upgrade-modal') @include('partials.help-agent')@endif @endauth
@if(! empty($tourSteps))@include('partials.page-tour')@endif
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>
    // Class → Section dropdowns: any <select data-sections-for="#classSelect">
    document.querySelectorAll('select[data-sections-for]').forEach(function (sec) {
        const cls = document.querySelector(sec.dataset.sectionsFor);
        if (!cls) return;
        cls.addEventListener('change', function () {
            const keep = sec.dataset.allLabel || 'Select section';
            sec.innerHTML = '<option value="">' + keep + '</option>';
            if (!cls.value) return;
            fetch('{{ url('classes') }}/' + cls.value + '/sections.json', {headers: {'Accept': 'application/json'}})
                .then(r => r.json())
                .then(list => list.forEach(s => sec.add(new Option(s.name, s.id))));
        });
    });
    document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
</script>
<script>
    if ('serviceWorker' in navigator) { window.addEventListener('load', () => navigator.serviceWorker.register(@json(asset('sw.js'))).catch(() => {})); }
    (function () {
        let ev = null; const b = document.getElementById('installApp');
        window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); ev = e; if (b) b.hidden = false; });
        if (b) b.addEventListener('click', e => { e.preventDefault(); if (ev) { ev.prompt(); ev.userChoice.finally(() => { ev = null; b.hidden = true; }); } });
    })();
</script>
@include('partials.image-shrink')
@stack('scripts')
</body>
</html>
