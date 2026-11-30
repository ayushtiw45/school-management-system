@extends('layouts.super')
@section('title', 'Leads')
@section('content')
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <a href="{{ route('super.leads') }}" class="btn btn-sm {{ ! request('status') ? 'btn-navy' : 'btn-outline-secondary' }}">Open</a>
    @foreach(\App\Models\Lead::STATUSES as $k => $l)<a href="{{ route('super.leads', ['status' => $k]) }}" class="btn btn-sm {{ request('status') === $k ? 'btn-navy' : 'btn-outline-secondary' }}">{{ $l }} <span class="badge text-bg-light">{{ $counts[$k] ?? 0 }}</span></a>@endforeach
    @if($due)<span class="badge text-bg-danger">{{ $due }} follow-up(s) due</span>@endif
    <form class="ms-auto"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name, school, phone, city"></form>
</div>
<p class="small text-muted">Schools that filled "Book a free demo" on the website or Catalog page. Call or WhatsApp them, then set the status and the next follow-up date.</p>
@forelse($leads as $l)
    <div class="card mb-2 {{ $l->follow_up && $l->follow_up->lte(today()) && ! in_array($l->status, ['won', 'lost']) ? 'border-danger' : '' }}">
        <div class="card-body py-2">
            <div class="row g-2 align-items-start">
                <div class="col-lg-4">
                    <div class="fw-semibold">{{ $l->school_name ?: '—' }}</div>
                    <div class="small">{{ $l->name }} · {{ $l->phone }}{{ $l->city ? ' · '.$l->city : '' }}</div>
                    <div class="small text-muted">{{ $l->created_at->format('d M Y, h:i A') }} · {{ $l->source }}{{ $l->students ? ' · '.$l->students.' students' : '' }}{{ $l->email ? ' · '.$l->email : '' }}</div>
                    @if($l->message)<div class="small fst-italic mt-1">“{{ $l->message }}”</div>@endif
                    <div class="d-flex gap-1 mt-1">
                        @if($l->whatsapp())<a href="{{ $l->whatsapp() }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0"><i class="bi bi-whatsapp"></i> WhatsApp</a>@endif
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $l->phone) }}" class="btn btn-sm btn-outline-secondary py-0"><i class="bi bi-telephone"></i> Call</a>
                    </div>
                </div>
                <form method="POST" action="{{ route('super.leads.update', $l) }}" class="col-lg-8 row g-2">
                    @csrf @method('PUT')
                    <div class="col-sm-4"><select name="status" class="form-select form-select-sm">@foreach(\App\Models\Lead::STATUSES as $k => $lb)<option value="{{ $k }}" @selected($l->status === $k)>{{ $lb }}</option>@endforeach</select></div>
                    <div class="col-sm-4"><input type="date" name="follow_up" value="{{ $l->follow_up?->toDateString() }}" class="form-control form-control-sm" title="Next follow-up"></div>
                    <div class="col-sm-4"><button class="btn btn-sm btn-navy w-100">Save</button></div>
                    <div class="col-12"><textarea name="notes" rows="1" class="form-control form-control-sm" placeholder="Notes: what they said, demo date…">{{ $l->notes }}</textarea></div>
                </form>
            </div>
        </div>
    </div>
@empty
    <div class="card card-body text-center text-muted">No leads here.</div>
@endforelse
@if($leads->hasPages()){{ $leads->links('pagination::bootstrap-5') }}@endif
@endsection
