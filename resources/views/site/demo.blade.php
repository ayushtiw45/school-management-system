@extends('layouts.site')
@section('title', 'Demo')
@section('meta_title', 'School ERP Software Demo: Every Module in Action | TDS School')
@section('description', 'Free school ERP software demo: real screens of admissions, fee collection, attendance, exams, report cards, parent app, payroll and transport. Watch as a teacher, office staff or principal.')

@php
    /* Catalog text (the owner's own wording) comes from resources/data/catalog.php. */
    $cat = require resource_path('data/catalog.php');
    $steps = $cat['steps'];
    $intro = collect($steps)->firstWhere('page', 2);
    $whole = collect($steps)->firstWhere('page', 9);
    $about = collect($steps)->firstWhere('page', 10);

    $wa = preg_replace('/\D/', '', (string) \App\Models\PlatformSetting::get('contact_whatsapp'));
    $phone = \App\Models\PlatformSetting::get('contact_phone');
    $bookUrl = route('demo', ['from' => 'demo-page']);
    $img = fn ($k) => asset('assets/demo/'.$k.'.webp');
    $thumb = fn ($k) => asset('assets/demo/t/'.$k.'.webp');

    /* Slides. roles: teacher, office (office & accounts), principal. The owner's full demo shows every slide. */
    $slides = [
        ['dashboard', 'laptop', 'Principal & office', 'Dashboard', 'The whole school on one screen.', ['Today\'s attendance, admissions and fee collection', 'Quick buttons for each person\'s daily work', 'A setup checklist guides a new school'], ['office', 'principal']],
        ['enquiries', 'laptop', 'Reception', 'Enquiries & follow-ups', 'Every visitor and phone enquiry, with a follow-up date.', ['Today\'s follow-ups come first', 'Status from new enquiry to admitted', 'Search by name or mobile number'], ['office', 'principal']],
        ['admission', 'laptop', 'Reception', 'New admission', 'Admission form with photo and documents.', ['Student ID is made automatically', 'Print the form or share it on WhatsApp', 'Admission is confirmed when the fee is paid'], ['office']],
        ['apply', 'laptop', 'Parents', 'Online admission form', 'A link for your website and WhatsApp: parents apply from their phone.', ['Your school\'s name and logo on top', 'Forms arrive in the admission list', 'No paper forms to type again'], ['office', 'principal']],
        ['students', 'laptop', 'Office', 'Student records', 'Every student\'s complete record in one place.', ['Search by name, Student ID, father\'s name or mobile', 'Filter by class, section and status', 'Import and export with Excel'], ['office', 'principal']],
        ['classes', 'laptop', 'Admin', 'Classes & sections', 'Nursery to Class 12, with sections.', ['Add many sections in one go', 'Number of students in each section', 'Promote students to the next class'], ['principal']],
        ['structure', 'laptop', 'Accounts', 'Fee structure', 'Class-wise fees: monthly, quarterly or yearly.', ['Admission, tuition, exam and transport fees', 'Concessions only where you allow them', 'Dues are made automatically'], ['office']],
        ['collect', 'laptop', 'Accounts', 'Collect fee', 'Class, section, student: the fee is collected in a few taps.', ['Pending dues shown for every student', 'Cash, UPI, bank transfer, cheque or online', 'Receipt with your logo and signature'], ['office']],
        ['receipt', 'laptop', 'Accounts', 'Fee receipt', 'A clean receipt, ready to print or save as PDF.', ['Fee-wise details with discount', 'Receipt number made automatically', 'School logo and signature'], ['office']],
        ['pending', 'laptop', 'Accounts', 'Pending fees & reminders', 'See who has not paid, and remind parents on WhatsApp.', ['Filter by class, section and month', 'Free one-click WhatsApp reminder', 'SMS reminders if you want them'], ['office', 'principal']],
        ['reports', 'laptop', 'Accounts & principal', 'Reports', 'Collection, dues, concession and expense reports.', ['Daily and monthly collection', 'Class-wise and student-wise dues', 'Download as Excel or PDF'], ['office', 'principal']],
        ['expenses', 'laptop', 'Accounts', 'Expenses', 'Every expense with its category and bill photo.', ['Monthly expense report', 'Salaries come in from payroll', 'Upload the bill photo'], ['office']],
        ['attendance', 'phone', 'Teacher', 'Student attendance', 'Everyone starts present: tap only the absent ones.', ['The teacher\'s own class comes first', 'SMS to parents of absent students', 'Monthly attendance register'], ['teacher', 'principal']],
        ['marks', 'phone', 'Teacher', 'Marks entry', 'Type marks on the phone, one subject at a time.', ['Type A for an absent student', 'The cursor moves down with Enter', 'Totals and grades are worked out for you'], ['teacher']],
        ['reportcard', 'laptop', 'Teacher & principal', 'Report cards', 'Report cards ready to print, with totals and grades.', ['Percentage, grade and result', 'Admit cards too', 'Publish results to parents'], ['teacher', 'principal']],
        ['staff', 'laptop', 'Principal', 'Staff dashboard', 'Who is present, who is on leave, whose birthday is today.', ['Staff records and documents', 'Staff attendance', 'Timetable and substitutions'], ['principal']],
        ['leaves', 'laptop', 'Principal', 'Staff leave', 'Leave requests with each person\'s balance.', ['Approve or reject in one tap', 'Casual, sick and earned leave per year', 'Unpaid leave is cut from salary'], ['principal']],
        ['payroll', 'laptop', 'Accounts', 'Payroll', 'Salary for all staff in one click.', ['Days present and loss of pay', 'Advances and deductions', 'Payslips and salary register'], ['office', 'principal']],
        ['transport', 'laptop', 'Transport', 'Transport', 'Buses, routes, drivers and renewals.', ['Trips, fuel and maintenance', 'Driver and conductor attendance and salary', 'PUC and insurance reminders'], ['office', 'principal']],
        ['parent', 'phone', 'Parents', 'Parent app', 'Parents see fees, attendance and results on their phone.', ['Login with Student ID and mobile number', 'Messages from the school', 'Brothers and sisters in one login'], ['teacher', 'office', 'principal']],
        ['parentfees', 'phone', 'Parents', 'Online fee payment', 'Parents see every due and can pay online.', ['Each due with its date', 'Pay online by UPI or card', 'The receipt comes right away'], ['teacher', 'office', 'principal']],
        ['users', 'laptop', 'Admin', 'Users & roles', 'A separate login for each person, with its own access.', ['Admin, Principal, Accountant, Reception, Teacher, Transport', 'Each login sees only its own work', '2-step login for extra safety'], ['principal']],
        ['activity', 'laptop', 'Principal', 'Activity log', 'See who added, changed or deleted what, and when.', ['Filter by person, type and date', 'Backup of all data every night', 'Each school\'s data is kept separate'], ['principal']],
        ['help', 'laptop', 'Everyone', 'Help: TDS Sahayak', 'Ask how to do any task, on any page.', ['Help button on every page', 'Page guides and a setup checklist', 'English and Hindi'], ['teacher', 'office', 'principal']],
    ];
    $slideIndex = array_flip(array_column($slides, 0));
    $js = array_map(fn ($s) => ['id' => $s[0], 'k' => $s[1], 'who' => $s[2], 't' => $s[3], 'p' => $s[4], 'l' => $s[5], 'r' => $s[6], 'src' => $img($s[0]), 'th' => $thumb($s[0])], $slides);

    $roleCards = [
        ['teacher', 'bi-person-video3', 'Teacher', 'Attendance, marks, report cards and the parent app.'],
        ['office', 'bi-cash-stack', 'Office & Accounts', 'Enquiries, admissions, fees, receipts, reports and salary.'],
        ['principal', 'bi-mortarboard', 'Principal', 'The whole school, staff, results and who changed what.'],
        ['', 'bi-building', 'School owner', 'The full demo: every screen of the software.'],
    ];
    $count = fn ($r) => $r === '' ? count($slides) : count(array_filter($slides, fn ($s) => in_array($r, $s[6], true)));

    /* The 13 catalog modules, grouped with their extra lists, plus the modules added since the catalog was written. */
    $modShot = [1 => 'admission', 2 => 'students', 3 => 'classes', 4 => 'structure', 5 => 'collect', 6 => 'reports', 7 => 'dashboard', 8 => 'expenses', 9 => 'users', 10 => 'transport', 11 => 'staff', 12 => 'enquiries', 13 => 'pending'];
    $modules = [];
    $last = null;
    foreach ($steps as $s) {
        if (! empty($s['module'])) {
            $last = $s['module'];
            $modules[$last] = ['title' => $s['title'], 'desc' => $s['desc'] ?? ($s['page_intro'] ?? ''), 'lists' => [], 'shot' => $modShot[$last], 'new' => false];
        } elseif ($last && in_array($s['page'], [6, 7], true) && empty($s['page_label'])) {
            // extra lists for transport (page 6) and staff (page 7)
        } else {
            continue;
        }
        foreach ($s['lists'] ?? [] as $l) {
            if (($l[2] ?? '') !== 'benefits') {
                $modules[$last]['lists'][] = [$l[0], $l[1]];
            }
        }
    }
    $modules = array_values($modules);
    $modules[] = ['title' => 'Student Attendance', 'new' => true, 'shot' => 'attendance',
        'desc' => 'Daily class attendance from the teacher\'s phone, with a message to parents of absent students.',
        'lists' => [[null, ['Everyone starts present: tap only the absent ones', 'The teacher\'s own class comes first', 'SMS to parents of absent students', 'Monthly attendance register', 'Parents see attendance in the parent app']]]];
    $modules[] = ['title' => 'Exams & Report Cards', 'new' => true, 'shot' => 'marks',
        'desc' => 'Set up exams, let teachers enter marks, and print report cards and admit cards.',
        'lists' => [[null, ['Exams with subjects and maximum marks', 'Marks entry by teachers from the phone', 'Totals, percentage and grades worked out automatically', 'Printable report cards', 'Admit cards', 'Publish results to parents']]]];
    $modules[] = ['title' => 'Parent App & Online Fees', 'new' => true, 'shot' => 'parent',
        'desc' => 'A login for parents on their phone: fees, attendance, results and messages.',
        'lists' => [[null, ['Login with Student ID and mobile number', 'Fee dues and receipts', 'Online fee payment by UPI or card', 'Attendance and results', 'Messages from the school', 'More than one child in one login']]]];
    $modules[] = ['title' => 'Help, Safety & Backups', 'new' => true, 'shot' => 'help',
        'desc' => 'Help inside the software, and your data kept safe.',
        'lists' => [[null, ['TDS Sahayak help on every page', 'Page guides and a setup checklist', 'English and Hindi', 'Install on the phone like an app', 'Backup of all data every night', 'Activity log of who changed what', '2-step login', 'Excel import and export']]]];
    $moduleTotal = count($modules);
    $fixCount = fn ($t) => str_replace('13 ', $moduleTotal.' ', $t);

    $releases = array_slice(\App\Support\Changelog::releases(), 0, 8);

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
    $Y = '<i class="bi bi-check-circle-fill dm-y" title="Full access"></i>';
    $R = '<i class="bi bi-eye dm-r" title="View only"></i>';
    $access = [
        ['Enquiries, admissions, student records', [$Y, $Y, '', $Y, '', '', '']],
        ['Student list', [$Y, $Y, $Y, $Y, $Y, '', '']],
        ['Student attendance', [$Y, $Y, $R, $Y, $Y, '', $R]],
        ['Exams, marks, report cards', [$Y, $Y, '', '', $Y, '', $R]],
        ['Fees, receipts, dues', [$Y, $R, $Y, '', '', '', '<span class="dm-r small">Pay online</span>']],
        ['Staff, salary, leave', [$Y, $Y, $R, '', '', '', '']],
        ['Buses, routes, fuel, trips', [$Y, $R, $R, '', '', $Y, '']],
        ['Activity log, Excel import/export', [$Y, $Y, '', '', '', '', '']],
        ['School settings and logins', [$Y, '', '', '', '', '', '']],
    ];
@endphp

@push('styles')
<style>
    .dm { overflow-x:clip; }
    .dm .wrap { max-width:1180px; margin:auto; padding-inline:max(5vw,16px); }
    .dm section { padding-block:clamp(3rem,7vw,5.5rem); }
    .dm h2 { font-size:clamp(1.7rem,3.4vw,2.6rem); line-height:1.08; margin:0 0 .6rem; text-wrap:balance; }
    .dm-eye { color:var(--b); text-transform:uppercase; letter-spacing:.16em; font-size:.76rem; font-weight:700; margin-bottom:.6rem; }
    .dm-lead { color:var(--mu); max-width:64ch; font-size:1.05rem; }

    /* hero */
    .dm-hero { background:var(--k); color:#fff; }
    .dm-hero h1 { font-size:clamp(2.3rem,5.4vw,4.2rem); line-height:1.02; margin:0 0 1rem; color:#fff; }
    .dm-hero h1 span { color:var(--b); }
    .dm-hero .dm-lead { color:#C4CAD0; }
    .dm-who { margin-top:2.2rem; }
    .dm-who h2 { color:#fff; font-size:1.25rem; margin-bottom:1rem; }
    .dm-roles { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
    .dm-role { text-align:left; background:#22262B; border:1px solid #33383F; color:#fff; border-radius:18px; padding:18px; display:flex; flex-direction:column; gap:.4rem; transition:transform .15s, border-color .15s, background .15s; cursor:pointer; min-width:0; }
    .dm-role:hover, .dm-role:focus-visible { transform:translateY(-3px); border-color:var(--b); background:#2A2E34; outline:none; }
    .dm-role i { font-size:1.7rem; color:var(--b); }
    .dm-role b { font-family:var(--hf); font-size:1.2rem; }
    .dm-role span { color:#AEB6BF; font-size:.92rem; line-height:1.45; flex:1; }
    .dm-role em { font-style:normal; font-weight:700; font-size:.85rem; color:#fff; display:flex; align-items:center; gap:.4rem; margin-top:.3rem; }
    .dm-role em::before { content:"\25B6"; font-size:.7rem; background:var(--b); border-radius:50%; width:24px; height:24px; display:inline-grid; place-items:center; }
    .dm-role.all { background:var(--b); border-color:var(--b); }
    .dm-role.all i, .dm-role.all span { color:#fff; }
    .dm-role.all em::before { background:#fff; color:var(--b); }
    .dm-role.all:hover { background:var(--bd); }
    .dm-hint { color:#8C959F; font-size:.88rem; margin-top:1rem; display:flex; flex-wrap:wrap; gap:.3rem 1.2rem; }
    .dm-hint kbd { background:#33383F; color:#fff; border-radius:5px; padding:1px 6px; font-size:.8rem; }
    .dm-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1px; background:#33383F; border-radius:16px; overflow:hidden; margin-top:2.4rem; }
    .dm-stats div { background:var(--k); padding:16px 18px; }
    .dm-stats b { display:block; font-family:var(--hf); font-size:1.7rem; color:#fff; }
    .dm-stats span { color:#AEB6BF; font-size:.88rem; }

    /* intro */
    .dm-intro { display:grid; grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr); gap:3rem; align-items:start; }
    .dm-intro p { color:var(--k2); line-height:1.7; }
    .dm-chips { display:flex; flex-wrap:wrap; gap:.45rem; }
    .dm-chips span { border:1px solid var(--ln); background:#fff; border-radius:999px; padding:.38rem .85rem; font-size:.9rem; font-weight:600; color:var(--k); }
    .dm-closing { font-family:var(--hf); font-weight:700; color:var(--k); font-size:1.15rem; margin-top:1rem; }

    /* modules */
    .dm-mods { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,330px),1fr)); gap:16px; margin-top:1.8rem; }
    .dm-mod { background:#fff; border:1px solid var(--ln); border-radius:18px; overflow:hidden; display:flex; flex-direction:column; min-width:0; }
    .dm-mod .pic { position:relative; display:block; width:100%; aspect-ratio:16/9; background:var(--sf); border:0; padding:0; cursor:pointer; overflow:hidden; }
    .dm-mod .pic img { width:100%; height:100%; object-fit:cover; object-position:top left; transition:transform .3s; }
    .dm-mod .pic.ph img { object-fit:contain; object-position:center top; }
    .dm-mod .pic:hover img { transform:scale(1.04); }
    .dm-mod .pic span { position:absolute; left:12px; bottom:12px; background:rgb(23 25 28 / .88); color:#fff; border-radius:999px; padding:.35rem .8rem; font-size:.82rem; font-weight:700; }
    .dm-mod .body { padding:16px 18px 18px; display:flex; flex-direction:column; gap:.45rem; flex:1; }
    .dm-mod .no { font-family:var(--hf); font-weight:800; color:var(--b); font-size:.85rem; letter-spacing:.06em; display:flex; gap:.5rem; align-items:center; }
    .dm-mod .no i { font-style:normal; background:var(--b); color:#fff; border-radius:999px; padding:.1rem .55rem; font-size:.7rem; letter-spacing:.08em; }
    .dm-mod h3 { font-size:1.2rem; margin:0; }
    .dm-mod p { color:var(--mu); font-size:.93rem; margin:0; line-height:1.55; }
    .dm-mod details { margin-top:auto; border-top:1px dashed var(--ln); padding-top:.6rem; }
    .dm-mod summary { cursor:pointer; color:var(--k); font-weight:600; font-size:.9rem; }
    .dm-mod summary::marker { color:var(--b); }
    .dm-mod h4 { font-size:.85rem; margin:.6rem 0 .2rem; color:var(--k); }
    .dm-mod ul { margin:.3rem 0 0; padding-left:1.1rem; color:var(--k2); font-size:.9rem; }
    .dm-mod li { margin:.15rem 0; }
    .dm-note { color:var(--mu); font-size:.85rem; margin-top:1rem; }

    /* latest updates */
    .dm-news { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,260px),1fr)); gap:12px; margin-top:1.6rem; }
    .dm-new { background:#fff; border:1px solid var(--ln); border-radius:14px; padding:14px 16px; display:flex; flex-direction:column; gap:.3rem; min-width:0; }
    .dm-new .v { display:flex; gap:.5rem; align-items:center; font-size:.8rem; color:var(--mu); }
    .dm-new .v b { background:var(--k); color:#fff; border-radius:999px; padding:.1rem .55rem; font-size:.75rem; }
    .dm-new:first-child { border-color:var(--b); }
    .dm-new:first-child .v b { background:var(--b); }
    .dm-new h3 { font-size:1rem; margin:0; line-height:1.35; }
    .dm-new p { font-size:.86rem; color:var(--mu); margin:0; line-height:1.5; }

    /* access + security */
    .dm-acc { overflow-x:auto; margin-top:1.2rem; border:1px solid var(--ln); border-radius:14px; background:#fff; }
    .dm-acc table { width:100%; border-collapse:collapse; font-size:.95rem; }
    .dm-acc th, .dm-acc td { padding:11px 10px; border-bottom:1px solid var(--ln); text-align:center; }
    .dm-acc th:first-child, .dm-acc td:first-child { text-align:left; }
    .dm-acc thead th { font-size:.82rem; color:var(--mu); font-weight:700; background:var(--sf); }
    .dm-acc tbody tr:last-child td { border-bottom:0; }
    .dm-y { color:var(--b); font-size:1.1rem; } .dm-r { color:var(--mu); }
    @media (max-width:767.98px) {
        .dm-acc table { font-size:.85rem; }
        .dm-acc thead { display:none; }
        .dm-acc tr { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); padding:10px 12px; border-bottom:1px solid var(--ln); }
        .dm-acc td { border:0; padding:3px 0; text-align:left !important; display:flex; gap:8px; align-items:center; }
        .dm-acc td:first-child { grid-column:1/-1; font-weight:700; color:var(--k); }
        .dm-acc td:not(:first-child)::before { content:attr(data-l); color:var(--mu); min-width:84px; }
        .dm-acc td:not(:first-child):empty::after { content:"—"; color:var(--gl); }
    }
    .dm-dark { background:var(--k); color:#fff; }
    .dm-dark h2 { color:#fff; }
    .dm-sec { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr)); gap:12px; margin-top:1.4rem; }
    .dm-sec div { background:#22262B; border:1px solid #33383F; border-radius:14px; padding:16px; }
    .dm-sec i { font-size:1.5rem; color:var(--b); }
    .dm-sec h3 { color:#fff; font-size:1.05rem; margin:.5rem 0 .25rem; }
    .dm-sec p { margin:0; font-size:.92rem; color:#AEB6BF; }

    /* catalog page 9 cards + benefits */
    .dm-cards { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr)); gap:14px; margin-top:1.4rem; }
    .dm-card { background:#fff; border:1px solid var(--ln); border-radius:16px; padding:18px; }
    .dm-card i { font-size:1.4rem; color:var(--b); }
    .dm-card h3 { font-size:1.05rem; margin:.5rem 0 .25rem; }
    .dm-card p { color:var(--mu); margin:0; font-size:.92rem; }
    .dm-ben { background:var(--k); color:#fff; border-radius:20px; padding:1.4rem 1.5rem; margin-top:1.4rem; }
    .dm-ben h3 { color:#fff; font-size:1.1rem; margin:0 0 .8rem; }
    .dm-ticks { list-style:none; margin:0; padding:0; display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,240px),1fr)); gap:.5rem 1.4rem; }
    .dm-ticks li { display:flex; gap:.55rem; align-items:flex-start; line-height:1.45; }
    .dm-ticks li::before { content:"\2713"; color:var(--b); font-weight:800; }

    /* about */
    .dm-about { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:3rem; }
    .dm-about p { color:var(--k2); line-height:1.7; }
    .dm-astats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin:1.4rem 0; }
    .dm-astats div { background:var(--bs); border-radius:14px; padding:14px; }
    .dm-astats b { display:block; font-family:var(--hf); font-size:1.5rem; color:var(--bd); }
    .dm-astats span { font-size:.85rem; color:var(--k2); }

    .dm-cta { background:var(--b); color:#fff; }
    .dm-cta h2 { color:#fff; }
    .dm-cta a.plain { color:#fff; font-weight:600; text-decoration:none; }

    @media (max-width:991.98px) {
        .dm-roles { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .dm-intro, .dm-about { grid-template-columns:minmax(0,1fr); gap:1.5rem; }
        .dm-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }
    }
    @media (max-width:479.98px) {
        .dm-roles { grid-template-columns:minmax(0,1fr); }
        .dm-role { flex-direction:row; flex-wrap:wrap; align-items:center; column-gap:.8rem; }
        .dm-role span { flex-basis:100%; }
        .dm-astats { grid-template-columns:minmax(0,1fr); }
    }

    /* full-screen slides */
    #dv { position:fixed; inset:0; z-index:2000; background:#0F1114; color:#fff; display:flex; flex-direction:column; padding:env(safe-area-inset-top,0px) env(safe-area-inset-right,0px) env(safe-area-inset-bottom,0px) env(safe-area-inset-left,0px); }
    #dv[hidden] { display:none !important; }
    .dv-top { display:flex; align-items:center; gap:10px; padding:10px 14px; border-bottom:1px solid #23272D; }
    .dv-top .t { flex:1; min-width:0; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .dv-top .t small { color:#8C959F; font-weight:600; margin-left:.5rem; }
    .dv-btn { background:#23272D; color:#fff; border:1px solid #33383F; border-radius:10px; padding:8px 14px; font-weight:600; font-size:.95rem; line-height:1.2; white-space:nowrap; }
    .dv-btn:hover { background:#2C3138; }
    .dv-btn:disabled { opacity:.35; }
    .dv-btn.go { background:var(--b); border-color:var(--b); }
    .dv-btn.go:hover { background:var(--bd); }
    .dv-btn.ic { padding:8px 11px; }
    .dv-prog { height:3px; background:#23272D; }
    .dv-prog i { display:block; height:100%; width:0; background:var(--b); transition:width .25s; }
    .dv-stage { flex:1; min-height:0; display:flex; position:relative; }
    .dv-shot { flex:1; min-width:0; min-height:0; position:relative; overflow:hidden; cursor:zoom-in; display:flex; align-items:center; justify-content:center; padding:14px; touch-action:pan-y; }
    .dv-shot.z { cursor:zoom-out; }
    .dv-shot img { max-width:100%; max-height:100%; object-fit:contain; border-radius:8px; box-shadow:0 10px 40px rgb(0 0 0 / .5); transition:transform .25s ease; background:#fff; user-select:none; -webkit-user-drag:none; }
    .dv-shot.phone img { border-radius:22px; border:6px solid #2A2E34; }
    .dv-zoom { position:absolute; right:18px; top:18px; background:rgb(15 17 20 / .8); border:1px solid #33383F; color:#fff; border-radius:999px; padding:.3rem .8rem; font-size:.8rem; pointer-events:none; animation:dvFade .4s ease 2.6s forwards; }
    .dv-shot.z .dv-zoom { animation:none; }
    @keyframes dvFade { to { opacity:0; } }
    .dv-cap { padding:14px 20px 12px; border-top:1px solid #23272D; display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.2fr); gap:6px 28px; align-items:start; }
    .dv-cap .chip { display:inline-block; background:var(--b); color:#fff; border-radius:999px; padding:.15rem .7rem; font-size:.78rem; font-weight:700; margin-bottom:.35rem; }
    .dv-cap h3 { color:#fff; font-size:clamp(1.2rem,2.2vw,1.7rem); margin:0 0 .2rem; }
    .dv-cap p { color:#D5DADF; margin:0; font-size:clamp(.98rem,1.4vw,1.15rem); }
    .dv-cap ul { list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:.35rem; font-size:clamp(.95rem,1.3vw,1.08rem); color:#E9ECEF; }
    .dv-cap li { display:flex; gap:.55rem; } .dv-cap li::before { content:"\2713"; color:var(--b); font-weight:800; }
    .dv-thumbs { display:flex; gap:8px; overflow-x:auto; padding:8px 14px 12px; scrollbar-width:thin; }
    .dv-thumbs button { flex:none; width:92px; height:58px; border-radius:8px; border:2px solid transparent; padding:0; overflow:hidden; background:#23272D; opacity:.55; position:relative; }
    .dv-thumbs button.on { border-color:var(--b); opacity:1; }
    .dv-thumbs button:hover { opacity:.9; }
    .dv-thumbs img { width:100%; height:100%; object-fit:cover; object-position:top left; }
    .dv-thumbs button.ph img { object-fit:cover; object-position:top center; }
    .dv-end { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:24px; gap:1rem; }
    .dv-end h3 { color:#fff; font-size:clamp(1.6rem,3vw,2.4rem); margin:0; }
    .dv-end p { color:#AEB6BF; max-width:48ch; margin:0; }
    .dv-end .row-btns { display:flex; flex-wrap:wrap; gap:10px; justify-content:center; }
    .dv-end .row-btns button, .dv-end .row-btns a { text-decoration:none; }
    @media (max-width:767.98px) {
        .dv-top { padding:8px 10px; gap:6px; }
        .dv-top .t small { display:none; }
        .dv-btn { padding:7px 10px; font-size:.9rem; }
        .dv-shot { padding:8px; }
        .dv-cap { grid-template-columns:minmax(0,1fr); padding:10px 14px; max-height:38vh; overflow:auto; }
        .dv-thumbs { display:none; }
        .dv-hide-sm { display:none; }
    }
    @media (max-height:600px) and (min-width:768px) { .dv-thumbs { display:none; } }
</style>
@endpush

@section('content')
<div class="dm">
    <section class="dm-hero">
        <div class="wrap">
            <div class="dm-eye">Demo</div>
            <h1>See TDS School <span>in action.</span></h1>
            <p class="dm-lead mb-0">Real screens of the software, shown full screen and large enough to read. Pick who is watching and the demo shows only their work. Show it to your staff on a laptop, a projector or a phone.</p>

            <div class="dm-who">
                <h2>Who is watching?</h2>
                <div class="dm-roles">
                    @foreach($roleCards as [$key, $ic, $h, $t])
                        <button type="button" class="dm-role {{ $key === '' ? 'all' : '' }}" data-role="{{ $key }}">
                            <i class="bi {{ $ic }}"></i><b>{{ $h }}</b><span>{{ $t }}</span>
                            <em>{{ $key === '' ? 'Start full demo' : 'Start demo' }} · {{ $count($key) }} screens</em>
                        </button>
                    @endforeach
                </div>
                <div class="dm-hint">
                    <span><i class="bi bi-arrows-fullscreen"></i> Opens full screen</span>
                    <span><kbd>&larr;</kbd> <kbd>&rarr;</kbd> or swipe to move</span>
                    <span><i class="bi bi-zoom-in"></i> Tap a screen to zoom</span>
                    <span><kbd>Esc</kbd> to close</span>
                </div>
            </div>

            <div class="dm-stats">
                <div><b>{{ $moduleTotal }}</b><span>modules in one software</span></div>
                <div><b>7</b><span>logins, each with its own work</span></div>
                <div><b>{{ count($slides) }}</b><span>real screens in the demo</span></div>
                <div><b>EN · हिं</b><span>English and Hindi</span></div>
            </div>
        </div>
    </section>

    <section>
        <div class="wrap dm-intro">
            <div>
                <div class="dm-eye">{{ $intro['page_label'] }}</div>
                <h2>{{ $intro['page_title'] }}</h2>
                @foreach($intro['paras'] as $p)<p>{{ $p }}</p>@endforeach
                <div class="dm-closing">{{ $intro['closing'] }}</div>
            </div>
            <div>
                @foreach($intro['lists'] as [$h, $items])
                    <h3 class="h6 fw-bold mt-2 mb-2">{{ $h }}</h3>
                    @if(($loop->last))
                        <div class="dm-chips">@foreach($items as $i)<span>{{ $i }}</span>@endforeach</div>
                    @else
                        <ul class="dm-ticks mb-3" style="grid-template-columns:minmax(0,1fr)">@foreach($items as $i)<li>{{ $fixCount($i) }}</li>@endforeach</ul>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    <section style="background:var(--sf)" id="modules">
        <div class="wrap">
            <div class="dm-eye">All modules</div>
            <h2>{{ $moduleTotal }} modules. One software.</h2>
            <p class="dm-lead mb-0">Tap any module to watch it in the demo. The modules marked <b>New</b> were added in recent updates.</p>
            <div class="dm-mods">
                @foreach($modules as $i => $m)
                    @php($at = $slideIndex[$m['shot']])
                    <article class="dm-mod">
                        <button type="button" class="pic {{ $slides[$at][1] === 'phone' ? 'ph' : '' }}" data-at="{{ $at }}" aria-label="Watch {{ $m['title'] }}">
                            <img src="{{ $thumb($m['shot']) }}" alt="{{ $m['title'] }} screen" loading="lazy" width="360" height="225">
                            <span>&#9654; Watch</span>
                        </button>
                        <div class="body">
                            <div class="no">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }} @if($m['new'])<i>NEW</i>@endif</div>
                            <h3>{{ $m['title'] }}</h3>
                            @if($m['desc'])<p>{{ $m['desc'] }}</p>@endif
                            <details>
                                <summary>What it does</summary>
                                @foreach($m['lists'] as [$h, $items])
                                    @if($h)<h4>{{ $h }}</h4>@endif
                                    <ul>@foreach($items as $it)<li>{{ $it }}</li>@endforeach</ul>
                                @endforeach
                            </details>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="dm-note">Third-party SMS and automated WhatsApp API charges may apply.</p>
        </div>
    </section>

    <section id="updates">
        <div class="wrap">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
                <div>
                    <div class="dm-eye">Latest updates</div>
                    <h2 class="mb-0">The software keeps getting better</h2>
                </div>
                <a class="btn btn-navy" href="{{ route('whats-new') }}">See all updates <i class="bi bi-arrow-right"></i></a>
            </div>
            <p class="dm-lead mt-2 mb-0">Every update reaches all schools automatically: no download, no reinstall.</p>
            <div class="dm-news">
                @foreach($releases as $r)
                    @php($first = collect($r['changes'])->firstWhere('type', 'new') ?? $r['changes'][0])
                    <div class="dm-new">
                        <div class="v"><b>v{{ $r['version'] }}</b>{{ \Illuminate\Support\Carbon::parse($r['date'])->format('d M Y') }}</div>
                        <h3>{{ $r['title']['en'] ?? '' }}</h3>
                        <p>{{ \Illuminate\Support\Str::limit($first['en'] ?? '', 150) }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section style="background:var(--sf)">
        <div class="wrap">
            <div class="dm-eye">Access</div>
            <h2>Every login sees only its own work</h2>
            <p class="mb-0" style="color:var(--mu)"><i class="bi bi-check-circle-fill dm-y"></i> full access &nbsp; <i class="bi bi-eye dm-r"></i> view only &nbsp; empty = not shown</p>
            <div class="dm-acc">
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

    <section class="dm-dark">
        <div class="wrap">
            <div class="dm-eye">Security</div>
            <h2>How your school's data stays safe</h2>
            <div class="dm-sec">
                @foreach($security as [$ic, $h, $t])
                    <div><i class="bi {{ $ic }}"></i><h3>{{ $h }}</h3><p>{{ $t }}</p></div>
                @endforeach
            </div>
        </div>
    </section>

    <section>
        <div class="wrap">
            <div class="dm-eye">{{ $whole['page_label'] }}</div>
            <h2>{{ $fixCount($whole['page_title']) }}</h2>
            <p class="dm-lead mb-0">{{ $whole['page_intro'] }}</p>
            <h3 class="h5 fw-bold mt-4 mb-0">{{ $whole['cards'][0] }}</h3>
            <div class="dm-cards">
                @foreach($whole['cards'][1] as [$ic, $h, $t])
                    <div class="dm-card"><i class="bi {{ $ic }}"></i><h3>{{ $h }}</h3><p>{{ $t }}</p></div>
                @endforeach
            </div>
            @foreach($whole['lists_after'] as [$h, $items])
                <div class="dm-ben">
                    <h3>{{ $h }}</h3>
                    <ul class="dm-ticks">@foreach($items as $i)<li>{{ $i }}</li>@endforeach</ul>
                </div>
            @endforeach
            <div class="dm-closing">{{ $whole['closing'] }}</div>
        </div>
    </section>

    <section style="background:var(--sf)" id="about">
        <div class="wrap dm-about">
            <div>
                <div class="dm-eye">{{ $about['page_label'] }}</div>
                <h2>{{ $about['page_title'] }}</h2>
                @foreach($about['paras'] as $p)<p>{{ $p }}</p>@endforeach
                <div class="dm-astats">
                    @foreach($about['stats'] as [$n, $l])
                        <div><b>{{ $l === 'Integrated ERP Modules' ? $moduleTotal : $n }}</b><span>{{ $l }}</span></div>
                    @endforeach
                </div>
            </div>
            <div>
                @foreach($about['lists'] as [$h, $items])
                    <h3 class="h5 fw-bold mb-3">{{ $h }}</h3>
                    <ul class="dm-ticks" style="grid-template-columns:repeat(auto-fill,minmax(min(100%,220px),1fr))">@foreach($items as $i)<li>{{ $i }}</li>@endforeach</ul>
                @endforeach
            </div>
        </div>
    </section>

    <section class="dm-cta">
        <div class="wrap d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div>
                <h2>See it with your own school's data</h2>
                <p class="mb-0" style="max-width:52ch">Book a free demo. We will set up your classes and show your staff how their day becomes easier.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <a class="btn btn-light btn-lg px-4" href="{{ $bookUrl }}"><i class="bi bi-calendar-check"></i> Book a free demo</a>
                @if($wa)<a class="plain" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> +{{ $wa }}</a>@endif
                @if($phone)<a class="plain" href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}"><i class="bi bi-telephone"></i> {{ $phone }}</a>@endif
            </div>
        </div>
    </section>
</div>

<div id="dv" hidden role="dialog" aria-modal="true" aria-labelledby="dvTitle">
    <div class="dv-top">
        <div class="t" id="dvTitle">Demo</div>
        <span id="dvCnt" aria-live="polite" style="color:#8C959F;font-weight:600;white-space:nowrap"></span>
        <button type="button" class="dv-btn" id="dvPrev" aria-label="Back">&lsaquo; <span class="dv-hide-sm">Back</span></button>
        <button type="button" class="dv-btn go" id="dvNext">Next &rsaquo;</button>
        <button type="button" class="dv-btn ic dv-hide-sm" id="dvFull" aria-label="Full screen" title="Full screen"><i class="bi bi-arrows-fullscreen"></i></button>
        <button type="button" class="dv-btn ic" id="dvClose" aria-label="Close" title="Close (Esc)"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="dv-prog"><i id="dvProg"></i></div>
    <div class="dv-stage" id="dvStage"></div>
    <div class="dv-cap" id="dvCap"></div>
    <div class="dv-thumbs" id="dvThumbs"></div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const ALL = @json($js);
    const ROLES = { teacher: 'Teacher', office: 'Office & Accounts', principal: 'Principal', '': 'Full' };
    const BOOK = @json($bookUrl);
    const $ = id => document.getElementById(id);
    const dv = $('dv'), stage = $('dvStage'), cap = $('dvCap'), thumbs = $('dvThumbs');
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let list = ALL, cur = 0, role = '', zoomed = false, lastFocus = null;

    const canFull = !!(document.documentElement.requestFullscreen);
    if (!canFull) $('dvFull').remove();

    function full(on) {
        try {
            if (on && canFull && !document.fullscreenElement) { const r = dv.requestFullscreen(); if (r && r.catch) r.catch(() => {}); }
            if (!on && document.fullscreenElement) { const r = document.exitFullscreen(); if (r && r.catch) r.catch(() => {}); }
        } catch (e) {}
    }

    function open(r, at, ids) {
        role = r;
        list = ids ? ALL : (r ? ALL.filter(s => s.r.includes(r)) : ALL);
        cur = Math.max(0, Math.min(at || 0, list.length - 1));
        lastFocus = document.activeElement;
        dv.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        full(true);
        thumbs.innerHTML = list.map((s, i) => `<button type="button" data-go="${i}" class="${s.k === 'phone' ? 'ph' : ''}" aria-label="${i + 1}. ${esc(s.t)}"><img src="${s.th}" alt="" loading="lazy"></button>`).join('');
        draw();
        $('dvNext').focus();
    }

    function close() {
        dv.hidden = true;
        document.documentElement.style.overflow = '';
        full(false);
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    function title(s) { return (role ? ROLES[role] + ' demo' : 'Full demo') + (s ? ' · ' + s.t : ''); }

    function draw() {
        zoomed = false;
        const end = cur >= list.length;
        $('dvProg').style.width = (Math.min(cur + 1, list.length) / list.length * 100) + '%';
        $('dvPrev').disabled = cur === 0;
        $('dvNext').innerHTML = end ? 'Close &times;' : (cur === list.length - 1 ? 'Finish &check;' : 'Next &rsaquo;');
        thumbs.querySelectorAll('button').forEach((b, i) => b.classList.toggle('on', i === cur));
        if (end) {
            $('dvTitle').textContent = title(null);
            $('dvCnt').textContent = '';
            cap.hidden = true;
            const others = Object.keys(ROLES).filter(k => k !== role).map(k => `<button type="button" class="dv-btn" data-role="${k}">${k ? esc(ROLES[k]) + ' demo' : 'Full demo'}</button>`).join('');
            stage.innerHTML = `<div class="dv-end"><h3>That was the ${esc(role ? ROLES[role] + ' demo' : 'full demo')}.</h3><p>Want to see it with your own school's classes and fees? Book a free demo and we will set it up for you.</p><div class="row-btns"><a class="dv-btn go" href="${esc(BOOK)}">Book a free demo</a><button type="button" class="dv-btn" data-go="0">Watch again</button></div><p class="mt-2">Watch another demo</p><div class="row-btns">${others}</div></div>`;
            return;
        }
        const s = list[cur];
        $('dvTitle').innerHTML = `${esc(role ? ROLES[role] + ' demo' : 'Full demo')}<small>${esc(s.t)}</small>`;
        $('dvCnt').textContent = (cur + 1) + ' / ' + list.length;
        cap.hidden = false;
        stage.innerHTML = `<div class="dv-shot ${s.k === 'phone' ? 'phone' : ''}" id="dvShot"><img src="${s.src}" alt="${esc(s.t)} screen" draggable="false"><span class="dv-zoom">Tap to zoom</span></div>`;
        cap.innerHTML = `<div><span class="chip">${esc(s.who)}</span><h3>${esc(s.t)}</h3><p>${esc(s.p)}</p></div><ul>${s.l.map(x => `<li>${esc(x)}</li>`).join('')}</ul>`;
        const on = thumbs.querySelector('.on');
        if (on) on.scrollIntoView({ inline: 'center', block: 'nearest' });
        const next = list[cur + 1];
        if (next) { const im = new Image(); im.src = next.src; }
    }

    function go(i) {
        if (i > list.length) { close(); return; }
        cur = Math.max(0, i);
        draw();
    }

    function setOrigin(sh, x, y) {
        const img = sh.querySelector('img'), r = img.getBoundingClientRect();
        const ox = Math.max(0, Math.min(100, (x - r.left) / r.width * 100)), oy = Math.max(0, Math.min(100, (y - r.top) / r.height * 100));
        img.style.transformOrigin = ox + '% ' + oy + '%';
    }

    stage.addEventListener('click', e => {
        const sh = e.target.closest('#dvShot');
        if (!sh || moved) return;
        zoomed = !zoomed;
        setOrigin(sh, e.clientX, e.clientY);
        sh.querySelector('img').style.transform = zoomed ? 'scale(2.2)' : '';
        sh.classList.toggle('z', zoomed);
        sh.querySelector('.dv-zoom').textContent = zoomed ? 'Tap to zoom out' : 'Tap to zoom';
    });
    stage.addEventListener('mousemove', e => {
        const sh = e.target.closest('#dvShot');
        if (sh && zoomed) setOrigin(sh, e.clientX, e.clientY);
    });

    let sx = 0, sy = 0, moved = false;
    stage.addEventListener('touchstart', e => { sx = e.touches[0].clientX; sy = e.touches[0].clientY; moved = false; }, { passive: true });
    stage.addEventListener('touchmove', e => {
        if (!zoomed) return;
        const sh = e.target.closest('#dvShot');
        if (sh) { moved = true; setOrigin(sh, e.touches[0].clientX, e.touches[0].clientY); }
    }, { passive: true });
    stage.addEventListener('touchend', e => {
        if (zoomed) { setTimeout(() => { moved = false; }, 50); return; }
        const dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.3) { moved = true; go(cur + (dx < 0 ? 1 : -1)); setTimeout(() => { moved = false; }, 50); }
    });

    $('dvNext').addEventListener('click', () => go(cur + 1));
    $('dvPrev').addEventListener('click', () => go(cur - 1));
    $('dvClose').addEventListener('click', close);
    if (canFull) $('dvFull').addEventListener('click', () => full(!document.fullscreenElement));
    dv.addEventListener('click', e => {
        const g = e.target.closest('[data-go]');
        if (g) { go(+g.dataset.go); return; }
        const r = e.target.closest('[data-role]');
        if (r) open(r.dataset.role, 0);
    });
    document.addEventListener('keydown', e => {
        if (dv.hidden) return;
        if (e.key === 'ArrowRight' || e.key === 'PageDown' || (e.key === ' ' && !e.target.closest('button,a'))) { e.preventDefault(); go(cur + 1); }
        else if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); go(cur - 1); }
        else if (e.key === 'Escape') { e.preventDefault(); close(); }
        else if (e.key === 'Tab') {
            const f = [...dv.querySelectorAll('button:not([disabled]),a[href]')].filter(x => x.offsetParent !== null);
            if (!f.length) return;
            if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
            else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
        }
    });

    document.addEventListener('click', e => {
        const b = e.target.closest('.dm [data-role], .dm [data-at]');
        if (!b) return;
        if (b.dataset.role !== undefined) open(b.dataset.role, 0);
        else open('', +b.dataset.at, true);
    });

    // A shared link like /demo#watch-teacher opens that demo straight away (without full screen, which needs a tap).
    const m = location.hash.match(/^#watch(?:-(teacher|office|principal))?$/);
    if (m) open(m[1] || '', 0);
})();
</script>
@endpush
