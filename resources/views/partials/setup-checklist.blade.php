{{-- "Get your school ready" list for the admin dashboard. Needs $brandSchool. --}}
@php($steps = \App\Support\SetupChecklist::steps($brandSchool))
@php($doneCount = collect($steps)->where('done', true)->count())
@php($next = collect($steps)->firstWhere('done', false))
@push('styles')
<style>
    .setup-card { border:1px solid #ffd2c9; background:linear-gradient(180deg,#FFF6F4 0,#fff 90px); }
    .setup-step { display:flex; gap:.85rem; align-items:flex-start; padding:.7rem 0; border-top:1px solid #f1f2f4; }
    .setup-step:first-child { border-top:0; }
    .setup-step .dot { flex:0 0 32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#F1F2F4; color:#6B7280; }
    .setup-step.done .dot { background:#E8F6EE; color:#198754; }
    .setup-step.next .dot { background:#FF4B32; color:#fff; }
    .setup-step.done .st-title { color:#6B7280; text-decoration:line-through; }
    .setup-step .st-title { font-weight:600; }
    .setup-step .st-text { font-size:.82rem; color:#6B7280; }
    .setup-step:not(.next) .st-text { display:none; }
    @media (min-width:768px) { .setup-step:not(.done) .st-text { display:block; } }
</style>
@endpush
<div class="card setup-card mb-3" data-tour="setup">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <div>
                <div class="fw-bold fs-6">{{ $next ? 'Get your school ready' : 'Your school is ready 🎉' }}</div>
                <div class="small text-muted">{{ $next ? 'Finish these steps once. Each one ticks itself when it is done.' : 'Every setup step is done. You can hide this list now.' }}</div>
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                <span class="small fw-semibold">{{ $doneCount }} of {{ count($steps) }} done</span>
                <form method="POST" action="{{ route('setup-checklist.toggle') }}">@csrf<input type="hidden" name="hide" value="1"><button class="btn btn-sm btn-link text-muted p-0" title="Hide this list">Hide</button></form>
            </div>
        </div>
        <div class="progress mb-2" style="height:8px" role="progressbar" aria-label="Setup progress" aria-valuenow="{{ $doneCount }}" aria-valuemin="0" aria-valuemax="{{ count($steps) }}">
            <div class="progress-bar" style="width:{{ round($doneCount / count($steps) * 100) }}%;background:#FF4B32"></div>
        </div>
        @if($next)
        <div>
            @foreach($steps as $i => $st)
                @php($isNext = $next && $st['key'] === $next['key'])
                <div class="setup-step {{ $st['done'] ? 'done' : '' }} {{ $isNext ? 'next' : '' }}">
                    <div class="dot">@if($st['done'])<i class="bi bi-check-lg"></i>@else<i class="bi {{ $st['icon'] }}"></i>@endif</div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="st-title">{{ $i + 1 }}. {{ $st['title'] }}</div>
                        <div class="st-text">{{ $st['text'] }}</div>
                    </div>
                    @unless($st['done'])
                        <a href="{{ $st['url'] }}" class="btn btn-sm {{ $isNext ? 'btn-primary' : 'btn-outline-secondary' }} text-nowrap">{{ $isNext ? $st['button'] : 'Do it' }}</a>
                    @endunless
                </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
