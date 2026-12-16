@php($total = (int) ($students[$sec->id] ?? 0))
@php($m = $marked[$sec->id] ?? null)
<div class="col-6 col-md-4 col-xl-3">
    <a href="{{ route('attendance.sheet', ['section_id' => $sec->id, 'date' => $date->toDateString()]) }}" class="card h-100 text-decoration-none text-body {{ $m ? 'border-success' : '' }}">
        <div class="card-body py-2 px-3">
            <div class="d-flex align-items-start flex-wrap gap-1"><span class="fw-semibold me-1">{{ $class->name }} - {{ $sec->name }}</span>
                @if($m)<i class="bi bi-check-circle-fill text-success ms-auto"></i>@elseif($total)<span class="badge text-bg-warning ms-auto">Not marked</span>@endif</div>
            <div class="small text-muted">{{ $total }} student(s)@if($m) · <span class="text-danger">{{ (int) $m->absent }} absent</span>@endif</div>
        </div>
    </a>
</div>
