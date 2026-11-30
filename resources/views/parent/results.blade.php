@extends('parent.layout')
@section('title', 'Results')
@section('content')
<div class="p-card">
    <div class="fw-semibold mb-2">{{ __('Results') }} · {{ $student->first_name }}</div>
    @forelse($exams as $e)
        <a href="{{ route('parent.report-card', [$school, $e]) }}" class="d-flex align-items-center border-top py-2 text-decoration-none text-reset">
            <i class="bi bi-journal-check me-2" style="color:#FF4B32"></i><span class="me-auto">{{ $e->name }}<span class="d-block small muted">{{ $e->dateLabel() }}</span></span><i class="bi bi-chevron-right muted"></i>
        </a>
    @empty
        <div class="small muted">{{ __('No results published yet.') }}</div>
    @endforelse
</div>
@endsection
