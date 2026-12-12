{{-- Big buttons for the jobs each role does every day. Needs $brandSchool and $stats. --}}
@php($u = auth()->user())
@php($reception = $brandSchool->hasFeature('reception'))
@php($actions = array_values(array_filter([
    $u->canManageFees() ? ['Collect Fee', 'Take fee and print receipt', 'bi-cash-coin', route('payments.create'), 'primary'] : null,
    $u->canAdmit() ? ['New Admission', 'Fill the admission form', 'bi-person-plus', route('admissions.create'), 'success'] : null,
    $u->canAdmit() && $reception ? ['New Enquiry', 'Note a parent who visited or called', 'bi-chat-square-text', route('enquiries.create'), 'info'] : null,
    $u->canMarkAttendance() ? ["Today's Attendance", 'Tap the absent students', 'bi-calendar-check', route('attendance.index'), 'warning'] : null,
    $u->canSeeAccounts() ? ['Pending Fees', 'Who still has to pay', 'bi-hourglass-split', route('fees.pending'), 'danger'] : null,
    ['Find a Student', 'Search by name, ID or mobile', 'bi-search', route('students.index'), 'secondary'],
    $u->canManageFees() ? ['Add Expense', 'Note money the school spent', 'bi-wallet', route('expenses.create'), 'secondary'] : null,
    $u->canSeeAccounts() ? ["Today's Report", 'Collection and expenses of today', 'bi-file-earmark-bar-graph', route('reports.show', 'daily'), 'secondary'] : null,
    $u->hasRole('admin', 'principal') ? ['Send Announcement', 'Message all parents at once', 'bi-megaphone', route('notifications.announce'), 'secondary'] : null,
])))
@push('styles')
<style>
    .qa { display:flex; gap:.75rem; align-items:center; padding:.85rem 1rem; border:1px solid #E3E6EA; border-radius:14px; background:#fff; color:#17191C; text-decoration:none; height:100%; transition:.15s; }
    .qa:hover, .qa:focus-visible { border-color:#FF4B32; box-shadow:0 4px 14px rgb(255 75 50 / .12); color:#17191C; }
    .qa .qi { flex:0 0 44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
    .qa .qt { font-weight:700; line-height:1.2; }
    .qa .qs { font-size:.75rem; color:#6B7280; }
</style>
@endpush
<div class="row g-2 g-md-3 mb-3" data-tour="quick-actions">
    @foreach(array_slice($actions, 0, 6) as [$label, $sub, $icon, $url, $color])
        <div class="col-6 col-md-4">
            <a href="{{ $url }}" class="qa">
                <span class="qi bg-{{ $color }}-subtle text-{{ $color === 'secondary' ? 'body' : $color }}"><i class="bi {{ $icon }}"></i></span>
                <span class="min-w-0"><span class="qt d-block">{{ __($label) }}</span><span class="qs d-none d-sm-block">{{ $sub }}</span></span>
            </a>
        </div>
    @endforeach
</div>
