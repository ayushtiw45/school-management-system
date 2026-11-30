@extends('layouts.app')
@section('title', $exam->name.' · '.$class->name.' subjects')
@section('content')
<form method="POST" action="{{ route('exams.setup.save', [$exam, $class]) }}" class="card" style="max-width:900px">
    @csrf
    <div class="card-header bg-white"><strong>{{ $class->name }}</strong> · tick the subjects of this exam</div>
    <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
        <thead><tr><th></th><th>Subject</th><th style="width:110px">Max marks</th><th style="width:110px">Pass marks</th><th style="width:160px">Date</th><th style="width:130px">Time</th></tr></thead>
        <tbody>
        @foreach($subjects as $sub)
            @php($c = $chosen[$sub->id] ?? null)
            <tr>
                <td><input type="checkbox" class="form-check-input" name="rows[{{ $sub->id }}][on]" value="1" @checked($c) id="sub{{ $sub->id }}"></td>
                <td><label for="sub{{ $sub->id }}">{{ $sub->name }}</label></td>
                <td><input type="number" step="0.5" min="1" name="rows[{{ $sub->id }}][max]" value="{{ $c ? $c->max_marks + 0 : 100 }}" class="form-control form-control-sm"></td>
                <td><input type="number" step="0.5" min="0" name="rows[{{ $sub->id }}][pass]" value="{{ $c ? $c->pass_marks + 0 : 33 }}" class="form-control form-control-sm"></td>
                <td><input type="date" name="rows[{{ $sub->id }}][date]" value="{{ $c?->exam_date?->toDateString() }}" class="form-control form-control-sm"></td>
                <td><input name="rows[{{ $sub->id }}][time]" value="{{ $c?->exam_time }}" class="form-control form-control-sm" placeholder="9:00 AM"></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-body border-top row g-2 align-items-center">
        <div class="col-md-5"><input name="new_subject" class="form-control form-control-sm" placeholder="Subject missing? Type its name to add it"></div>
        <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="all_classes" value="1" id="allc"><label class="form-check-label small" for="allc">Use the same subjects for all classes</label></div></div>
        <div class="col-md-3 text-end"><button class="btn btn-primary"><i class="bi bi-check2"></i> Save subjects</button></div>
    </div>
</form>
@endsection
