@extends('layouts.site')
@section('title', 'A School Day')
@section('description', 'Follow one school day with TDS School: bus, attendance, enquiries, fees, marks, reports and the parent app. See what each login can do and how your data stays safe.')

@php
    $wa = preg_replace('/\D/', '', (string) \App\Models\PlatformSetting::get('contact_whatsapp'));
    $phone = \App\Models\PlatformSetting::get('contact_phone');
    $demoUrl = route('demo', ['from' => 'school-day']);
    $img = fn ($k) => asset('assets/day/'.$k.'.webp');

    // One school day. Every point below is a real feature of the software.
    $parts = [
        'morning' => ['Morning', 'The day starts'],
        'noon' => ['Midday', 'Fees and marks'],
        'evening' => ['Afternoon', 'Reports and decisions'],
        'night' => ['Night', 'Parents at home, school data safe'],
    ];
    $slots = [
        ['id' => 't0730', 'part' => 'morning', 'time' => '7:30', 'ampm' => 'am', 'role' => 'Transport incharge', 'icon' => 'bi-bus-front',
            'title' => 'Buses leave on time',
            'before' => 'Trips and fuel written in a diary. Insurance and PUC dates found only after they expire.',
            'now' => 'Drivers and conductors are marked present, and each trip is saved with km and fuel.',
            'points' => ['Driver and conductor attendance', 'Bus trips, fuel and maintenance', 'Reminders before insurance, PUC and licence expire', 'Routes and students on each bus'],
            'shot' => 'transport', 'kind' => 'laptop'],
        ['id' => 't0815', 'part' => 'morning', 'time' => '8:15', 'ampm' => 'am', 'role' => 'Teacher', 'icon' => 'bi-person-video3',
            'title' => 'Attendance from the phone',
            'before' => 'Roll call from a paper register, then a list sent to the office.',
            'now' => 'Everyone starts as present. The teacher taps only the absent children and saves.',
            'points' => ['Your own class shows at the top', 'Parents of absent children get an SMS (when SMS is on)', 'Monthly register is ready by itself', 'Works on any phone'],
            'shot' => 'attendance', 'kind' => 'phone'],
        ['id' => 't1000', 'part' => 'morning', 'time' => '10:00', 'ampm' => 'am', 'role' => 'Reception', 'icon' => 'bi-telephone-inbound',
            'title' => 'No enquiry is forgotten',
            'before' => 'Enquiries in a notebook. Follow-up calls depend on memory.',
            'now' => 'Every enquiry has a next follow-up date, and today\'s calls are listed on top.',
            'points' => ['Enquiries and follow-ups with dates', 'Online admission form link for parents', 'Admission form print and WhatsApp share', 'At 10:00 the software can send fee-due reminders to parents by itself'],
            'shot' => 'reception', 'kind' => 'laptop'],
        ['id' => 't1200', 'part' => 'noon', 'time' => '12:00', 'ampm' => 'pm', 'role' => 'Accountant', 'icon' => 'bi-cash-coin',
            'title' => 'Fees in a few taps',
            'before' => 'Receipt book, calculator and a long total at the end of the day.',
            'now' => 'Pick class, section and student. The receipt comes with the school logo and signature.',
            'points' => ['Receipt on WhatsApp to the parent', 'Pending fees list, class by class', 'Free fee reminders from your own WhatsApp', 'Concession and scholarship report'],
            'shot' => 'collect', 'kind' => 'laptop'],
        ['id' => 't1330', 'part' => 'noon', 'time' => '1:30', 'ampm' => 'pm', 'role' => 'Teacher', 'icon' => 'bi-journal-check',
            'title' => 'Marks without totals by hand',
            'before' => 'Marks in a register, totals and grades worked out by hand.',
            'now' => 'Type the marks, use A for absent, and Enter moves down to the next child.',
            'points' => ['Results and grades made automatically', 'Report cards ready to print', 'Admit cards for each section', 'Teachers see only exams and attendance, not fees or salary'],
            'shot' => 'marks', 'kind' => 'phone'],
        ['id' => 't1500', 'part' => 'evening', 'time' => '3:00', 'ampm' => 'pm', 'role' => 'Principal', 'icon' => 'bi-mortarboard',
            'title' => 'The whole school on one screen',
            'before' => 'Asking each department for numbers, one by one.',
            'now' => 'Today\'s attendance, admissions, fees and dues are on the dashboard.',
            'points' => ['Publish results to parents', 'Approve staff leave', 'Activity log: who changed what', 'Accounts can be seen, not changed'],
            'shot' => 'dashboard', 'kind' => 'laptop'],
        ['id' => 't1700', 'part' => 'evening', 'time' => '5:00', 'ampm' => 'pm', 'role' => 'Admin / Office', 'icon' => 'bi-building-gear',
            'title' => 'The day\'s accounts are closed',
            'before' => 'Totals added up from receipt books and bills.',
            'now' => 'Daily and monthly collection, expenses and dues are ready as reports.',
            'points' => ['Expenses with bill photos', 'Staff salary and payslips', 'Import and export with Excel', 'Logins for each staff member, with their own access'],
            'shot' => 'reports', 'kind' => 'laptop'],
        ['id' => 't2000', 'part' => 'night', 'time' => '8:00', 'ampm' => 'pm', 'role' => 'Parent', 'icon' => 'bi-house-heart',
            'title' => 'Parents see everything at home',
            'before' => 'Parents call the school to ask about fees, attendance and results.',
            'now' => 'Parents log in with the Student ID and mobile number on their own phone.',
            'points' => ['Fees due, and online payment when the school turns it on', 'Receipts, attendance and report cards', 'Messages from the school', 'More than one child in one login'],
            'shot' => 'parent', 'kind' => 'phone'],
        ['id' => 't0230', 'part' => 'night', 'time' => '2:30', 'ampm' => 'am', 'role' => 'The software', 'icon' => 'bi-cloud-check',
            'title' => 'A backup while everyone sleeps',
            'before' => 'If a register or computer is lost, the records are lost with it.',
            'now' => 'Every night the software makes a backup of the school\'s data by itself.',
            'points' => [], 'shot' => null, 'kind' => null],
    ];
    $security = [
        ['bi-buildings', 'Each school is separate', 'No other school can open your students, fees or files.'],
        ['bi-door-closed', 'Each login sees its own work', 'A teacher does not see fees or salary. Reception does not see accounts.'],
        ['bi-shield-lock', '2-step login', 'Turn on a code from an authenticator app for extra safety.'],
        ['bi-cloud-arrow-up', 'Backup every night', 'Your data is copied automatically at 2:30 am.'],
        ['bi-clock-history', 'Activity log', 'See who added, changed or deleted what, and when.'],
        ['bi-lock', 'Secure connection', 'HTTPS everywhere, and repeated wrong passwords are blocked for a while.'],
        ['bi-file-earmark-check', 'Safe uploads', 'Photos and documents are checked; wrong file types are refused.'],
    ];
    $roles = ['Admin', 'Principal', 'Accountant', 'Reception', 'Teacher', 'Transport', 'Parent'];
    $Y = '<i class="bi bi-check-circle-fill sd-y" title="Full access"></i>';
    $R = '<i class="bi bi-eye sd-r" title="View only"></i>';
    $access = [
        ['Enquiries, admissions, student records', [$Y, $Y, '', $Y, '', '', '']],
        ['Student list', [$Y, $Y, $Y, $Y, $Y, '', '']],
        ['Student attendance', [$Y, $Y, $R, $Y, $Y, '', $R]],
        ['Exams, marks, report cards', [$Y, $Y, '', '', $Y, '', $R]],
        ['Fees, receipts, dues', [$Y, $R, $Y, '', '', '', '<span class="sd-r small">Pay online</span>']],
        ['Staff, salary, leave', [$Y, $Y, $R, '', '', '', '']],
        ['Buses, routes, fuel, trips', [$Y, $R, $R, '', '', $Y, '']],
        ['Activity log, Excel import/export', [$Y, $Y, '', '', '', '', '']],
        ['School settings and logins', [$Y, '', '', '', '', '', '']],
    ];
    $gains = [
        ['bi-person-video3', 'For teachers', 'Attendance and marks from the phone. No totals by hand, no lists to carry to the office.'],
        ['bi-cash-stack', 'For the office', 'No receipt book or calculator. Dues, reports and receipts are always one click away.'],
        ['bi-mortarboard', 'For the principal', 'The whole school on one screen, and a record of who changed what.'],
        ['bi-house-heart', 'For parents', 'Fees, attendance and results on their own phone, so fewer calls to the school.'],
    ];
    $extras = [
        ['bi-phone', 'Works on phone and computer', 'Install it on the phone like an app.'],
        ['bi-translate', 'English and Hindi', 'Each user can choose the language.'],
        ['bi-chat-dots', 'Help button on every page', 'Ask TDS Sahayak how to do any task.'],
        ['bi-signpost-2', 'Page guides', 'A short guided tour on each screen.'],
        ['bi-list-check', 'Setup checklist', 'New schools are guided step by step.'],
        ['bi-file-earmark-excel', 'Excel import', 'Bring all your students in at once.'],
    ];
@endphp

@push('styles')
<style>
    .sd { --mo:#FFF6EC; --no:#FFFFFF; --ev:#FFF0EA; --ni:#141A2E; --ni2:#1E2742; --nil:#C9D1E8; overflow-x:clip; }
    .sd .wrap { max-width:1180px; margin:auto; padding-inline:max(5vw,16px); }
    .sd-hero { background:var(--k); color:#fff; padding-block:clamp(40px,7vw,88px) clamp(36px,5vw,64px); }
    .sd-hero h1 { color:#fff; font-size:clamp(2.3rem,5.4vw,4rem); line-height:1.03; margin:0 0 1rem; }
    .sd-hero h1 span { color:var(--b); }
    .sd-hero p.lead { color:#C9CED5; max-width:56ch; font-size:1.15rem; }
    .sd-hgrid { display:grid; grid-template-columns:minmax(0,1.05fr) minmax(0,1fr); gap:3rem; align-items:center; }
    .sd-hero svg { width:100%; height:auto; display:block; }
    .sd-strip { margin-top:2.6rem; }
    .sd-sun { position:relative; height:12px; border-radius:99px; background:linear-gradient(90deg,#FFC36B 0%,#FFE3A6 22%,#BFE2FF 45%,#FFD2B8 68%,#FF8A5B 80%,#2B3763 92%,#141A2E 100%); }
    .sd-marks { display:flex; justify-content:space-between; gap:4px; margin-top:.6rem; }
    .sd-marks a { color:#C9CED5; text-decoration:none; font-size:.82rem; font-weight:600; text-align:center; flex:1; padding:6px 0; border-radius:8px; }
    .sd-marks a b { display:block; color:#fff; font-family:var(--hf); font-size:1rem; }
    .sd-marks a:hover, .sd-marks a:focus-visible { background:#2B2F35; }

    .sd-clock { position:sticky; top:var(--sdnav,0px); z-index:1020; background:var(--k); color:#fff; border-top:1px solid #2B2F35; }
    .sd-clock .wrap { display:flex; align-items:center; gap:14px; min-height:56px; }
    .sd-clock .t { font-family:var(--hf); font-weight:800; font-size:1.25rem; min-width:5.2em; }
    .sd-clock .who { color:#C9CED5; font-size:.92rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .sd-clock .bar { flex:1; height:6px; border-radius:6px; background:#2B2F35; overflow:hidden; min-width:40px; }
    .sd-clock .bar i { display:block; height:100%; width:0; background:var(--b); transition:width .3s; }
    .sd-clock button { background:transparent; border:1px solid #3A3F47; color:#fff; border-radius:99px; width:44px; height:44px; }
    .sd-clock button:hover, .sd-clock button:focus-visible { background:var(--b); border-color:var(--b); }

    .sd-part { padding-block:clamp(36px,5vw,72px); }
    .sd-part.morning { background:var(--mo); } .sd-part.noon { background:var(--no); } .sd-part.evening { background:var(--ev); }
    .sd-part.night { background:var(--ni); color:var(--nil); }
    .sd-part.night h2, .sd-part.night h3 { color:#fff; }
    .sd-ph { display:flex; align-items:baseline; gap:12px; flex-wrap:wrap; margin-bottom:1.2rem; }
    .sd-ph h2 { margin:0; font-size:clamp(1.7rem,3vw,2.3rem); }
    .sd-ph span { color:var(--mu); font-weight:600; }
    .sd-part.night .sd-ph span { color:#8F9AC0; }

    .sd-slot { display:grid; grid-template-columns:5.5rem minmax(0,1fr); gap:0 1.4rem; padding-block:1.6rem; scroll-margin-top:calc(var(--sdnav,0px) + 64px); }
    .sd-slot + .sd-slot { border-top:1px solid var(--ln); }
    .sd-part.night .sd-slot + .sd-slot { border-color:#2B3556; }
    .sd-time { font-family:var(--hf); font-weight:800; font-size:1.9rem; color:var(--k); line-height:1; text-align:right; padding-top:.3rem; }
    .sd-time small { display:block; font-size:.8rem; color:var(--mu); font-family:var(--bf); font-weight:600; margin-top:.3rem; }
    .sd-part.night .sd-time { color:#fff; }
    .sd-body { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.05fr); gap:1.6rem 2.4rem; align-items:start; }
    .sd-body.solo { grid-template-columns:minmax(0,1fr); }
    .sd-role { display:inline-flex; align-items:center; gap:6px; background:var(--b); color:#fff; border-radius:99px; padding:4px 12px; font-size:.82rem; font-weight:700; }
    .sd-body h3 { font-size:clamp(1.35rem,2.2vw,1.75rem); margin:.7rem 0 .9rem; }
    .sd-ba { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:10px; margin-bottom:1rem; }
    .sd-ba div { border-radius:12px; padding:12px 14px; font-size:.95rem; line-height:1.5; }
    .sd-ba .o { background:rgb(23 25 28 / .05); color:var(--mu); }
    .sd-ba .n { background:#fff; border:1.5px solid var(--b); color:var(--k2); }
    .sd-ba b { display:block; font-size:.75rem; letter-spacing:.08em; text-transform:uppercase; margin-bottom:4px; }
    .sd-ba .n b { color:var(--b); }
    .sd-part.night .sd-ba .o { background:#1E2742; color:#9AA5C8; }
    .sd-part.night .sd-ba .n { background:#232D4D; color:#E4E8F5; }
    .sd-pts { list-style:none; padding:0; margin:0; display:grid; gap:6px; }
    .sd-pts li { display:flex; gap:8px; }
    .sd-pts li::before { content:"\F26A"; font-family:'bootstrap-icons'; color:var(--b); }

    .sd-shot { display:flex; justify-content:center; }
    .sd-lap { width:100%; max-width:560px; }
    .sd-lap .scr { border:10px solid #1F2226; border-bottom-width:14px; border-radius:14px 14px 4px 4px; overflow:hidden; background:#fff; box-shadow:0 24px 40px -28px rgb(0 0 0 / .5); }
    .sd-lap .scr img { display:block; width:100%; height:auto; aspect-ratio:16/10; }
    .sd-lap .base { height:12px; margin:0 -5%; background:linear-gradient(#D3D7DC,#AEB4BB); border-radius:0 0 12px 12px; }
    .sd-phone { width:min(250px,70vw); border:9px solid #1F2226; border-radius:34px; overflow:hidden; background:#fff; box-shadow:0 24px 40px -26px rgb(0 0 0 / .55); }
    .sd-phone img { display:block; width:100%; height:auto; }

    .sd-sec { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr)); gap:12px; margin-top:1.4rem; }
    .sd-sec div { background:var(--ni2); border:1px solid #2B3556; border-radius:14px; padding:16px; }
    .sd-sec i { font-size:1.5rem; color:var(--b); }
    .sd-sec h4 { color:#fff; font-size:1.05rem; margin:.5rem 0 .25rem; }
    .sd-sec p { margin:0; font-size:.92rem; color:#AEB8D6; }

    .sd-acc { overflow-x:auto; margin-top:1.2rem; border:1px solid var(--ln); border-radius:14px; background:#fff; }
    .sd-acc table { width:100%; border-collapse:collapse; font-size:.95rem; }
    .sd-acc th, .sd-acc td { padding:11px 10px; border-bottom:1px solid var(--ln); text-align:center; }
    .sd-acc th:first-child, .sd-acc td:first-child { text-align:left; }
    .sd-acc thead th { font-size:.82rem; color:var(--mu); font-weight:700; background:var(--sf); }
    .sd-acc tbody tr:last-child td { border-bottom:0; }
    .sd-y { color:var(--b); font-size:1.1rem; } .sd-r { color:var(--mu); }
    @media (max-width:640px) {
        .sd-acc table { font-size:.85rem; }
        .sd-acc thead { display:none; }
        .sd-acc tr { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); padding:10px 12px; border-bottom:1px solid var(--ln); }
        .sd-acc td { border:0; padding:3px 0; text-align:left !important; display:flex; gap:8px; align-items:center; }
        .sd-acc td:first-child { grid-column:1/-1; font-weight:700; color:var(--k); }
        .sd-acc td:not(:first-child)::before { content:attr(data-l); color:var(--mu); min-width:6.2em; font-size:.8rem; }
        .sd-acc td:not(:first-child):empty { display:none; }
    }

    .sd-cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr)); gap:14px; margin-top:1.4rem; }
    .sd-card { border:1px solid var(--ln); border-radius:16px; padding:20px; background:#fff; }
    .sd-card i { font-size:1.6rem; color:var(--b); }
    .sd-card h4 { font-size:1.15rem; margin:.6rem 0 .3rem; }
    .sd-card p { margin:0; color:var(--mu); }
    .sd-extra { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr)); gap:10px 24px; margin-top:1.2rem; }
    .sd-extra div { display:flex; gap:12px; align-items:flex-start; }
    .sd-extra i { font-size:1.3rem; color:var(--b); }
    .sd-extra b { color:var(--k); display:block; }
    .sd-extra span { color:var(--mu); font-size:.93rem; }

    .sd-cta { background:var(--b); color:#fff; padding-block:clamp(40px,6vw,72px); }
    .sd-cta h2 { color:#fff; font-size:clamp(1.9rem,4vw,2.8rem); margin:0 0 .6rem; }
    .sd-cta .btn-light { border-radius:99px; font-family:var(--hf); font-weight:700; color:var(--b); }
    .sd-cta a.plain { color:#fff; font-weight:600; }

    @media (max-width:900px) {
        .sd-hgrid { grid-template-columns:minmax(0,1fr); gap:2rem; }
        .sd-body { grid-template-columns:minmax(0,1fr); }
    }
    @media (max-width:560px) {
        .sd-slot { grid-template-columns:minmax(0,1fr); }
        .sd-time { text-align:left; margin-bottom:.8rem; display:flex; align-items:baseline; gap:6px; }
        .sd-time small { display:inline; margin:0; }
        .sd-ba { grid-template-columns:minmax(0,1fr); }
        .sd-marks a { font-size:.7rem; } .sd-marks a b { font-size:.85rem; }
        .sd-clock .who { display:none; }
    }
    @media (prefers-reduced-motion:reduce) { html { scroll-behavior:auto !important; } .sd-clock .bar i { transition:none; } }
</style>
@endpush

@section('content')
<div class="sd">
    <section class="sd-hero">
        <div class="wrap">
            <div class="sd-hgrid">
                <div>
                    <h1>One school day with <span>TDS School</span></h1>
                    <p class="lead">From the first bus in the morning to the backup at night: see who uses the software, what each login can do, and how it saves time for teachers, the office and parents.</p>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a class="btn btn-amber btn-lg px-4" href="#t0730" id="sdStart"><i class="bi bi-play-fill"></i> Start the day</a>
                        <a class="btn btn-lg px-4" style="border:1px solid #3A3F47;color:#fff;border-radius:99px" href="{{ $demoUrl }}"><i class="bi bi-calendar-check"></i> Book a free demo</a>
                    </div>
                </div>
                <svg viewBox="0 0 520 360" role="img" aria-label="A school building in the morning with a school bus at the gate">
                    <defs>
                        <linearGradient id="sdSky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFB46B"/><stop offset="1" stop-color="#FFE4BF"/></linearGradient>
                        <linearGradient id="sdWall" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#E9ECF0"/></linearGradient>
                    </defs>
                    <rect width="520" height="360" rx="22" fill="url(#sdSky)"/>
                    <circle cx="410" cy="86" r="42" fill="#FFF3C9"/>
                    <path d="M0 250 Q120 205 260 232 T520 222 V360 H0Z" fill="#F7C99A"/>
                    <path d="M0 282 Q140 252 300 272 T520 262 V360 H0Z" fill="#9CC98A"/>
                    <rect x="92" y="134" width="300" height="146" fill="url(#sdWall)"/>
                    <rect x="92" y="134" width="300" height="146" fill="none" stroke="#C9CED5"/>
                    <path d="M76 140 L242 76 L408 140 Z" fill="#FF4B32"/>
                    <path d="M242 76 L408 140 H376 L242 90 Z" fill="#E23A22"/>
                    <rect x="196" y="98" width="92" height="22" rx="5" fill="#17191C"/>
                    <text x="242" y="113" fill="#fff" font-size="11" font-weight="700" text-anchor="middle" font-family="Inter, sans-serif">YOUR SCHOOL</text>
                    <g fill="#BFE2FF" stroke="#8FB7D9">
                        <rect x="112" y="156" width="38" height="30" rx="3"/><rect x="164" y="156" width="38" height="30" rx="3"/><rect x="282" y="156" width="38" height="30" rx="3"/><rect x="334" y="156" width="38" height="30" rx="3"/>
                        <rect x="112" y="206" width="38" height="30" rx="3"/><rect x="164" y="206" width="38" height="30" rx="3"/><rect x="282" y="206" width="38" height="30" rx="3"/><rect x="334" y="206" width="38" height="30" rx="3"/>
                    </g>
                    <rect x="220" y="200" width="44" height="80" rx="4" fill="#17191C"/>
                    <rect x="240" y="200" width="2" height="80" fill="#3A3F47"/>
                    <rect x="236" y="54" width="2" height="26" fill="#17191C"/><path d="M238 54 h22 l-5 7 5 7 h-22z" fill="#FF4B32"/>
                    <ellipse cx="368" cy="314" rx="104" ry="9" fill="#000" opacity=".12"/>
                    <rect x="272" y="252" width="190" height="58" rx="12" fill="#FFC531"/>
                    <rect x="272" y="252" width="190" height="14" rx="7" fill="#F0AE12"/>
                    <g fill="#BFE2FF"><rect x="284" y="264" width="30" height="20" rx="3"/><rect x="322" y="264" width="30" height="20" rx="3"/><rect x="360" y="264" width="30" height="20" rx="3"/><rect x="398" y="264" width="30" height="20" rx="3"/></g>
                    <rect x="436" y="264" width="20" height="38" rx="3" fill="#17191C" opacity=".85"/>
                    <rect x="284" y="292" width="140" height="7" rx="3" fill="#17191C" opacity=".75"/>
                    <circle cx="304" cy="312" r="13" fill="#17191C"/><circle cx="304" cy="312" r="5" fill="#C9CED5"/>
                    <circle cx="428" cy="312" r="13" fill="#17191C"/><circle cx="428" cy="312" r="5" fill="#C9CED5"/>
                    <g><circle cx="150" cy="276" r="8" fill="#6B4A3A"/><rect x="143" y="284" width="14" height="22" rx="5" fill="#2F6FD6"/><rect x="155" y="287" width="9" height="13" rx="3" fill="#FF4B32"/></g>
                    <g><circle cx="186" cy="280" r="7" fill="#3E2B22"/><rect x="180" y="287" width="12" height="19" rx="5" fill="#2F6FD6"/></g>
                    <g><circle cx="118" cy="268" r="9" fill="#5A3D2F"/><rect x="110" y="277" width="16" height="30" rx="6" fill="#17191C"/><rect x="124" y="282" width="7" height="11" rx="2" fill="#FF4B32"/></g>
                </svg>
            </div>
            <div class="sd-strip" aria-label="Times of the day">
                <div class="sd-sun"></div>
                <nav class="sd-marks">
                    @foreach($slots as $s)
                        <a href="#{{ $s['id'] }}"><b>{{ $s['time'] }}</b>{{ $s['ampm'] }}</a>
                    @endforeach
                </nav>
            </div>
        </div>
    </section>

    <div class="sd-clock" aria-live="polite">
        <div class="wrap">
            <span class="t" id="sdT">7:30 am</span>
            <span class="who" id="sdW">Transport incharge</span>
            <span class="bar"><i id="sdB"></i></span>
            <button type="button" id="sdPrev" aria-label="Previous time"><i class="bi bi-chevron-left"></i></button>
            <button type="button" id="sdNext" aria-label="Next time"><i class="bi bi-chevron-right"></i></button>
        </div>
    </div>

    @foreach($parts as $key => [$name, $sub])
        <section class="sd-part {{ $key }}">
            <div class="wrap">
                <div class="sd-ph"><h2>{{ $name }}</h2><span>{{ $sub }}</span></div>
                @foreach(array_filter($slots, fn ($s) => $s['part'] === $key) as $s)
                    <article class="sd-slot" id="{{ $s['id'] }}" data-t="{{ $s['time'] }} {{ $s['ampm'] }}" data-w="{{ $s['role'] }}">
                        <div class="sd-time">{{ $s['time'] }}<small>{{ $s['ampm'] }}</small></div>
                        <div class="sd-body {{ $s['shot'] ? '' : 'solo' }}">
                            <div>
                                <span class="sd-role"><i class="bi {{ $s['icon'] }}"></i> {{ $s['role'] }}</span>
                                <h3>{{ $s['title'] }}</h3>
                                <div class="sd-ba"><div class="o"><b>Before</b>{{ $s['before'] }}</div><div class="n"><b>With TDS School</b>{{ $s['now'] }}</div></div>
                                @if($s['points'])
                                    <ul class="sd-pts">@foreach($s['points'] as $p)<li>{{ $p }}</li>@endforeach</ul>
                                @endif
                            </div>
                            @if($s['shot'])
                                <div class="sd-shot">
                                    @if($s['kind'] === 'phone')
                                        <div class="sd-phone"><img src="{{ $img($s['shot']) }}" alt="{{ $s['title'] }} screen on a phone" loading="lazy" width="480" height="912"></div>
                                    @else
                                        <div class="sd-lap"><div class="scr"><img src="{{ $img($s['shot']) }}" alt="{{ $s['title'] }} screen" loading="lazy" width="960" height="600"></div><div class="base"></div></div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach

                @if($key === 'night')
                    <h3 class="mt-4 mb-0" style="font-size:clamp(1.4rem,2.4vw,1.9rem)">How your school's data stays safe</h3>
                    <div class="sd-sec">
                        @foreach($security as [$ic, $h, $t])
                            <div><i class="bi {{ $ic }}"></i><h4>{{ $h }}</h4><p>{{ $t }}</p></div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endforeach

    <section class="sd-part" style="background:var(--sf)">
        <div class="wrap">
            <div class="sd-ph"><h2>Every login sees only its own work</h2></div>
            <p class="mb-0" style="color:var(--mu)"><i class="bi bi-check-circle-fill sd-y"></i> full access &nbsp; <i class="bi bi-eye sd-r"></i> view only &nbsp; empty = not shown</p>
            <div class="sd-acc">
                <table>
                    <thead><tr><th>Work</th>@foreach($roles as $r)<th>{{ $r }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach($access as [$work, $cells])
                            <tr><td>{{ $work }}</td>@foreach($cells as $i => $c)<td data-l="{{ $roles[$i] }}">{!! $c !!}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="sd-part noon">
        <div class="wrap">
            <div class="sd-ph"><h2>What your school gains</h2></div>
            <div class="sd-cards">
                @foreach($gains as [$ic, $h, $t])
                    <div class="sd-card"><i class="bi {{ $ic }}"></i><h4>{{ $h }}</h4><p>{{ $t }}</p></div>
                @endforeach
            </div>
            <h3 class="mt-5 mb-0">Easy for everyone</h3>
            <div class="sd-extra">
                @foreach($extras as [$ic, $h, $t])
                    <div><i class="bi {{ $ic }}"></i><p class="mb-0"><b>{{ $h }}</b><span>{{ $t }}</span></p></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="sd-cta">
        <div class="wrap d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <h2>See it with your own school's data</h2>
                <p class="mb-0" style="max-width:52ch">Book a free demo. We will set up your classes and show your staff how their day becomes easier.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <a class="btn btn-light btn-lg px-4" href="{{ $demoUrl }}"><i class="bi bi-calendar-check"></i> Book a free demo</a>
                @if($wa)<a class="plain" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> +{{ $wa }}</a>@endif
                @if($phone)<a class="plain" href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}"><i class="bi bi-telephone"></i> {{ $phone }}</a>@endif
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
{
    const slots = [...document.querySelectorAll('.sd-slot')];
    // keep the clock bar just under the site's sticky menu
    const nav = document.querySelector('.site-nav');
    const fit = () => { const sticky = nav && getComputedStyle(nav).position === 'sticky'; document.querySelector('.sd').style.setProperty('--sdnav', (sticky ? nav.offsetHeight : 0) + 'px'); };
    fit(); addEventListener('resize', fit);
    const t = document.getElementById('sdT'), w = document.getElementById('sdW'), bar = document.getElementById('sdB');
    let cur = 0;
    const show = (i) => { cur = i; t.textContent = slots[i].dataset.t; w.textContent = slots[i].dataset.w; bar.style.width = ((i + 1) / slots.length * 100) + '%'; };
    const go = (i) => { i = Math.max(0, Math.min(slots.length - 1, i)); show(i); slots[i].scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }); };
    const seen = new IntersectionObserver((es) => { es.forEach((e) => { if (e.isIntersecting) show(slots.indexOf(e.target)); }); }, { rootMargin: '-40% 0px -55% 0px' });
    slots.forEach((s) => seen.observe(s));
    show(0);
    document.getElementById('sdPrev').addEventListener('click', () => go(cur - 1));
    document.getElementById('sdNext').addEventListener('click', () => go(cur + 1));
    document.getElementById('sdStart').addEventListener('click', (e) => { e.preventDefault(); go(0); });
    document.addEventListener('keydown', (e) => {
        if (e.target.closest('input, textarea, select') || e.altKey || e.ctrlKey || e.metaKey) return;
        if (e.key === 'ArrowRight' || e.key === 'PageDown') { e.preventDefault(); go(cur + 1); }
        if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); go(cur - 1); }
    });
}
</script>
@endpush
