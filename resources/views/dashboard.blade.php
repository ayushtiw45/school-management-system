@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php($u = auth()->user())
<div class="d-flex flex-wrap align-items-center mb-3 gap-2">
    <div>
        <h2 class="h5 fw-bold mb-0">Welcome, {{ $u->name }}</h2>
        <div class="text-muted small">{{ now()->format('l, d M Y') }} @if($session)· Session {{ $session->name }}@endif</div>
    </div>
</div>

@if(! $session && $u->isAdmin())
    <div class="alert alert-warning">There is no current academic session. Create one in <a href="{{ route('sessions.index') }}">Academic Sessions</a> first.</div>
@endif
@if($u->isAdmin() && \App\Support\SetupChecklist::visible($brandSchool))
    @include('partials.setup-checklist')
@endif

@include('partials.quick-actions')

@if($u->canManageStaff() && $brandSchool->hasFeature('staff'))
    @php($pendingLeave = \App\Models\Hr\EmployeeLeave::where('status', 'pending')->count())
    @php($bdays = \App\Models\Hr\Employee::active()->whereNotNull('dob')->get()->filter(fn ($e) => $e->dob->format('m-d') === now()->format('m-d')))
    @if($pendingLeave || $bdays->isNotEmpty())
        <div class="alert alert-light border d-flex flex-wrap align-items-center gap-3 py-2"><i class="bi bi-person-workspace"></i>
            @if($pendingLeave)<span><strong>{{ $pendingLeave }}</strong> staff leave request(s) waiting · <a href="{{ route('staff.leaves.index') }}">Review</a></span>@endif
            @if($bdays->isNotEmpty())<span><i class="bi bi-cake2 text-danger"></i> Birthday today: {{ $bdays->pluck('name')->implode(', ') }}</span>@endif
        </div>
    @endif
@endif
@if($u->canSeeTransport() && $brandSchool->hasFeature('transport') && \App\Models\Transport\Vehicle::exists())
    @php($tr = app(\App\Services\TransportService::class)->reminders(15))
    @if($tr->isNotEmpty())
        <div class="alert alert-warning d-flex align-items-center gap-2 py-2"><i class="bi bi-bus-front"></i>
            <span><strong>Transport:</strong> {{ $tr->take(3)->map(fn ($r) => $r['what'].' – '.$r['name'])->implode(', ') }}{{ $tr->count() > 3 ? ' and '.($tr->count() - 3).' more' : '' }}</span>
            <a href="{{ route('transport.dashboard') }}" class="ms-auto small text-nowrap">Open transport</a></div>
    @endif
@endif

@if($u->canAdmit() && $brandSchool->hasFeature('reception'))
    @php($today = now()->toDateString())
    @php($rc = [
        ['New enquiries today', \App\Models\Enquiry::whereDate('created_at', $today)->count(), 'bi-chat-left-text', 'primary', route('enquiries.index', ['view' => 'today'])],
        ['Follow-ups due', \App\Models\Enquiry::whereIn('status', ['new', 'follow_up'])->whereDate('next_follow_up', '<=', $today)->count(), 'bi-alarm', 'danger', route('enquiries.index', ['view' => 'due'])],
        ['Admission forms today', \App\Models\Student::whereDate('created_at', $today)->count(), 'bi-person-plus', 'success', route('enquiries.report')],
        ['Awaiting admission fee', $stats['pending_admissions'], 'bi-hourglass-split', 'warning', route('admissions.index', ['status' => 'pending'])],
    ])
    <div class="row g-3 mb-3">
        @foreach($rc as [$label, $value, $icon, $color, $link])
            <div class="col-6 col-xl-3">
                <a href="{{ $link }}" class="card stat h-100 text-decoration-none"><div class="card-body d-flex gap-3 align-items-center">
                    <div class="icon bg-{{ $color }}-subtle text-{{ $color }}"><i class="bi {{ $icon }}"></i></div>
                    <div><div class="text-muted small">{{ $label }}</div><div class="value text-body">{{ $value }}</div></div>
                </div></a>
            </div>
        @endforeach
    </div>
@endif

@if($u->canSeeAccounts())
<div class="row g-3 mb-3">
    @php($cards = [
        ['Total Students', $stats['students'], 'bi-people', 'primary', 'Active students'],
        ['Admissions', $stats['admissions'], 'bi-person-check', 'success', $stats['pending_admissions'].' awaiting fee'],
        ['Total Fees Collected', inr($stats['total_collection']), 'bi-wallet2', 'info', 'This session'],
        ["Today's Collection", inr($stats['today_collection']), 'bi-cash-stack', 'warning', $stats['today_receipts'].' receipt(s) today'],
        ['Pending Fees', inr($stats['pending_fees']), 'bi-hourglass-split', 'danger', 'Due till today'],
    ])
    @foreach($cards as [$label, $value, $icon, $color, $sub])
        <div class="col-6 col-md-4 col-xl">
            <div class="card stat h-100"><div class="card-body d-flex gap-3 align-items-center">
                <div class="icon bg-{{ $color }}-subtle text-{{ $color }}"><i class="bi {{ $icon }}"></i></div>
                <div class="min-w-0">
                    <div class="text-muted small">{{ $label }}</div>
                    <div class="value text-truncate">{{ $value }}</div>
                    <div class="text-muted" style="font-size:.72rem">{{ $sub }}</div>
                </div>
            </div></div>
        </div>
    @endforeach
</div>
@endif

@if($u->canSeeAccounts())
    <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-4 align-items-center py-2">
        <div class="fw-semibold">{{ now()->format('F Y') }}</div>
        <div><span class="text-muted small">Fee income</span> <strong class="text-success">{{ inr($stats['month_collection']) }}</strong></div>
        <div><span class="text-muted small">Expenses</span> <strong class="text-danger">{{ inr($stats['month_expenses']) }}</strong></div>
        <div><span class="text-muted small">Net</span> <strong>{{ inr($stats['month_collection'] - $stats['month_expenses']) }}</strong></div>
        <div class="ms-auto d-flex gap-2">
            <a href="{{ route('reports.show', 'daily') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-bar-graph"></i> Today's Report</a>
            <a href="{{ route('expenses.create') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-plus"></i> Add Expense</a>
        </div>
    </div></div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Class-wise Students</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Class</th><th class="text-end">Boys</th><th class="text-end">Girls</th><th class="text-end">Total</th><th style="width:35%"></th></tr></thead>
                    <tbody>
                    @php($max = max(1, $classStats->max('active_count')))
                    @forelse($classStats as $c)
                        <tr>
                            <td><a href="{{ route('students.index', ['class_id' => $c->id]) }}" class="text-decoration-none">{{ $c->name }}</a></td>
                            <td class="text-end">{{ $c->boys }}</td>
                            <td class="text-end">{{ $c->girls }}</td>
                            <td class="text-end fw-semibold">{{ $c->active_count }}</td>
                            <td><div class="progress" style="height:6px"><div class="progress-bar" style="width:{{ round($c->active_count / $max * 100) }}%;background:#17191C"></div></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center py-3">No classes yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header d-flex">Recent Admissions <a href="{{ route('students.index', ['status' => 'all']) }}" class="ms-auto small">View all</a></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Adm. No</th><th>Student</th><th>Class</th><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($recentAdmissions as $s)
                        <tr>
                            <td>{{ $s->admission_no }}</td>
                            <td><a href="{{ route('students.show', $s) }}">{{ $s->full_name }}</a></td>
                            <td>{{ $s->class_label }}</td>
                            <td>{{ $s->admission_date->format('d M Y') }}</td>
                            <td>@include('students.status-badge', ['status' => $s->status])</td>
                        </tr>
                    @empty
                        @include('partials.empty-row', ['cols' => 5, 'icon' => 'bi-person-plus', 'title' => 'No admissions yet', 'text' => 'Your newest admissions will show here.', 'action' => $u->canAdmit() ? ['New admission', route('admissions.create')] : null, 'filtered' => false])
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($u->canSeeAccounts())
        <div class="card">
            <div class="card-header d-flex">Recent Payments @if($u->hasRole('admin','accountant'))<a href="{{ route('payments.index') }}" class="ms-auto small">View all</a>@endif</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Receipt</th><th>Student</th><th>Mode</th><th>Date</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    @forelse($recentPayments as $p)
                        <tr>
                            <td>@if($u->hasRole('admin','accountant'))<a href="{{ route('payments.show', $p) }}">{{ $p->receipt_no }}</a>@else{{ $p->receipt_no }}@endif</td>
                            <td>{{ $p->student->full_name }} <span class="text-muted small">({{ $p->student->schoolClass->name }})</span></td>
                            <td>{{ $p->methodLabel() }}</td>
                            <td>{{ $p->payment_date->format('d M Y') }}</td>
                            <td class="text-end fw-semibold">{{ inr($p->amount) }}</td>
                        </tr>
                    @empty
                        @include('partials.empty-row', ['cols' => 5, 'icon' => 'bi-cash-coin', 'title' => 'No payments yet', 'text' => 'Fees you collect will show here.', 'action' => $u->canManageFees() ? ['Collect fee', route('payments.create')] : null, 'filtered' => false])
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
        </div>
    </div>
</div>
@if($u->isAdmin() && ! \App\Support\SetupChecklist::visible($brandSchool))
    <form method="POST" action="{{ route('setup-checklist.toggle') }}" class="text-center mt-3 no-print">@csrf<input type="hidden" name="hide" value="0"><button class="btn btn-link btn-sm text-muted"><i class="bi bi-list-check"></i> Show the setup checklist</button></form>
@endif
@endsection
