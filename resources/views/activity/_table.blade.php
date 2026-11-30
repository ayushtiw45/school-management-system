@php($colors = ['created' => 'success', 'updated' => 'primary', 'deleted' => 'danger'])
<div class="table-responsive"><table class="table table-sm mb-0 align-middle">
    <thead><tr><th>When</th>@if($showSchool ?? false)<th>School</th>@endif<th>Who</th><th>What</th><th style="width:45%">Details</th></tr></thead>
    <tbody>
    @forelse($logs as $log)
        <tr class="{{ $log->action === 'deleted' ? 'table-danger' : '' }}">
            <td class="small text-nowrap">{{ $log->created_at->format('d M Y') }}<div class="text-muted">{{ $log->created_at->format('h:i A') }}</div></td>
            @if($showSchool ?? false)<td class="small">{{ $log->school?->name ?? '—' }}</td>@endif
            <td class="small">{{ $log->user?->name ?? 'System' }}@if($log->ip)<div class="text-muted">{{ $log->ip }}</div>@endif</td>
            <td class="small"><span class="badge text-bg-{{ $colors[$log->action] ?? 'secondary' }}">{{ \App\Models\AuditLog::ACTIONS[$log->action] ?? $log->action }}</span> {{ $log->subjectLabel() }}<div class="fw-semibold">{{ $log->label }}</div></td>
            <td class="small">
                @if($log->action === 'updated')
                    @foreach((array) $log->changes as $field => [$old, $new])
                        <div><span class="text-muted">{{ str_replace('_', ' ', $field) }}:</span> <del class="text-danger">{{ $old ?? '—' }}</del> <i class="bi bi-arrow-right"></i> <span class="text-success">{{ $new ?? '—' }}</span></div>
                    @endforeach
                @elseif($log->action === 'deleted' && $log->changes)
                    <details><summary class="text-muted">What was deleted</summary>
                        @foreach((array) $log->changes as $field => $v)@if($v !== null && $v !== '')<div><span class="text-muted">{{ str_replace('_', ' ', $field) }}:</span> {{ $v }}</div>@endif @endforeach
                    </details>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-center text-muted py-4">Nothing found.</td></tr>
    @endforelse
    </tbody>
</table></div>
@if($logs->hasPages())<div class="card-footer">{{ $logs->links('pagination::bootstrap-5') }}</div>@endif
