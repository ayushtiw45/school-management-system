@extends('layouts.super')
@section('title', 'Help agent')
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <span class="badge {{ $ready ? 'text-bg-success' : 'text-bg-secondary' }} fs-6">{{ $ready ? 'AI answers ON' : 'AI answers OFF' }}</span>
    <span class="small text-muted">TDS Sahayak is the Help bubble on every school page. It always shows the step-by-step guides; with a Claude API key it also answers in the school's own words (Hindi, Hinglish or English).</span>
</div>
<div class="row g-3 mb-3">
    @foreach([['Questions today', $stats['today'], ''], ['Questions this month', $stats['month'], $stats['ai'].' answered by AI'], ['Marked helpful', $stats['helpful'], $stats['unhelpful'].' not helpful'], ['AI cost this month (approx.)', '$'.number_format($stats['cost'], 2), 'from tokens used, at '.\App\Services\HelpAgent::MODELS[$model].' prices']] as [$l, $v, $s])
        <div class="col-6 col-lg-3"><div class="card p-3 h-100"><div class="small text-muted">{{ $l }}</div><div class="fs-4 fw-bold">{{ $v }}</div><div class="small text-muted">{{ $s }}</div></div></div>
    @endforeach
</div>
<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('super.help-agent.update') }}" class="card p-3 h-100">
            @csrf @method('PUT')
            <h2 class="h6 fw-bold">AI answers (Claude)</h2>
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="help_ai_enabled" value="1" id="haOn" @checked($enabled)><label class="form-check-label" for="haOn">Answer with AI</label></div>
            <label class="form-label small fw-semibold mb-0">Claude API key {!! $hasKey ? '<span class="text-success">(saved)</span>' : '' !!}</label>
            <input type="password" name="anthropic_api_key" class="form-control mb-1" autocomplete="new-password" placeholder="{{ $hasKey ? 'leave empty to keep' : 'sk-ant-…' }}">
            @error('anthropic_api_key')<div class="text-danger small">{{ $message }}</div>@enderror
            <div class="small text-muted mb-2">Create it at console.anthropic.com → API Keys (add a payment method there; you pay Anthropic per question). The key is never shown again.</div>
            <div class="row g-2">
                <div class="col-md-7"><label class="form-label small fw-semibold mb-0">Model</label><select name="help_model" class="form-select">@foreach(\App\Services\HelpAgent::MODELS as $k => $l)<option value="{{ $k }}" @selected($model === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-5"><label class="form-label small fw-semibold mb-0">AI questions per school per day</label><input type="number" min="0" name="help_daily_limit" value="{{ $limit }}" class="form-control"><div class="form-text">After this the guides answer (free).</div></div>
            </div>
            <div class="d-flex gap-2 mt-3"><button class="btn btn-navy">Save</button></div>
        </form>
    </div>
    <div class="col-lg-5">
        <div class="card p-3 h-100">
            <h2 class="h6 fw-bold">Check the key</h2>
            <p class="small text-muted">Asks one sample question ("fee kaise jama karein?") and shows the answer.</p>
            <form method="POST" action="{{ route('super.help-agent.test') }}">@csrf<button class="btn btn-sm btn-outline-secondary" @disabled(! $hasKey)><i class="bi bi-lightning"></i> Test AI answer</button></form>
            <hr>
            <p class="small text-muted mb-0">Each AI answer costs a fraction of a rupee to about a rupee depending on the model; the daily limit keeps the total in your control. Questions marked "not helpful" or answered only by guides (below) show what to add to the guides.</p>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap align-items-center gap-2"><strong>What schools ask</strong>
        <div class="ms-auto btn-group btn-group-sm">@foreach(['' => 'All', 'unhelpful' => 'Not helpful', 'guide' => 'Guide answers'] as $k => $l)<a href="{{ route('super.help-agent', $k ? ['filter' => $k] : []) }}" class="btn {{ request('filter', '') === $k ? 'btn-navy' : 'btn-outline-secondary' }}">{{ $l }}</a>@endforeach</div></div>
    <div class="table-responsive"><table class="table table-sm mb-0 align-middle small">
        <thead><tr><th>When</th><th>School · who</th><th style="width:30%">Question</th><th style="width:38%">Answer</th><th>By</th><th></th></tr></thead>
        <tbody>
        @forelse($questions as $hq)
            <tr><td class="text-nowrap">{{ $hq->created_at->format('d M, h:i A') }}</td><td>{{ $hq->school?->name }}<div class="text-muted">{{ $hq->user?->name }} · {{ $hq->page }}</div></td>
                <td>{{ $hq->question }}</td><td class="text-muted">{{ \Illuminate\Support\Str::limit($hq->answer, 220) }}</td>
                <td><span class="badge {{ $hq->source === 'ai' ? 'text-bg-primary' : 'text-bg-light border' }}">{{ $hq->source === 'ai' ? 'AI' : 'Guide' }}</span></td>
                <td>@if($hq->helpful === true)<i class="bi bi-hand-thumbs-up-fill text-success"></i>@elseif($hq->helpful === false)<i class="bi bi-hand-thumbs-down-fill text-danger"></i>@endif</td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No questions yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($questions->hasPages())<div class="card-footer">{{ $questions->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
