{{-- Body of an empty state. Used by partials.empty-row, or on its own inside a card or list. --}}
@php($filtered = $filtered ?? collect(request()->query())->except(['page', 'sort', 'dir'])->filter(fn ($v) => filled($v))->isNotEmpty())
<div class="empty-state mx-auto" style="max-width:420px">
    <div class="mx-auto mb-2 d-flex align-items-center justify-content-center" style="width:56px;height:56px;border-radius:16px;background:#FFEEEB;color:#FF4B32;font-size:1.6rem">
        <i class="bi {{ $filtered ? 'bi-search' : ($icon ?? 'bi-inbox') }}"></i>
    </div>
    @if($filtered)
        <div class="fw-semibold text-body">Nothing matches your search</div>
        <div class="small text-muted mb-2">Try another name or number, or clear the filters to see everything.</div>
        <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-secondary">Clear filters</a>
    @else
        <div class="fw-semibold text-body">{{ $title }}</div>
        @if(! empty($text))<div class="small text-muted mb-2">{{ $text }}</div>@endif
        @if(! empty($action))<a href="{{ $action[1] }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> {{ $action[0] }}</a>@endif
        @if(! empty($secondary))<a href="{{ $secondary[1] }}" class="btn btn-sm btn-outline-secondary ms-1">{{ $secondary[0] }}</a>@endif
    @endif
</div>
