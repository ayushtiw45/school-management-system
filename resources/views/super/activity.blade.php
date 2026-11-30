@extends('layouts.super')
@section('title', 'Activity Log')
@section('content')
<div class="card mb-3"><div class="card-body">@include('activity._filters')</div></div>
<div class="card">@include('activity._table', ['showSchool' => true])</div>
@endsection
