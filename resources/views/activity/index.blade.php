@extends('layouts.app')
@section('title', 'Activity Log')
@section('content')
<p class="text-muted small">Every change and deletion of fee receipts, student fees, fee structure, students, expenses, salaries, staff and logins is recorded here with who did it and when. Nobody can edit or delete this log. Entries are kept for one year.</p>
@if($deletedToday)<div class="alert alert-warning small"><i class="bi bi-exclamation-triangle"></i> {{ $deletedToday }} record(s) were deleted today. <a href="{{ route('activity.index', ['action' => 'deleted', 'from' => today()->toDateString()]) }}" class="alert-link">See them</a></div>@endif
<div class="card mb-3"><div class="card-body">@include('activity._filters')</div></div>
<div class="card">@include('activity._table')</div>
@endsection
