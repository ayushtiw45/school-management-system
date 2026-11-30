<form class="row g-2 align-items-center">
    @isset($schools)<div class="col-md-3"><select name="school_id" class="form-select form-select-sm"><option value="">All schools</option>@foreach($schools as $s)<option value="{{ $s->id }}" @selected(request('school_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>@endisset
    @isset($users)<div class="col-6 col-md-2"><select name="user_id" class="form-select form-select-sm"><option value="">Everyone</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select></div>@endisset
    <div class="col-6 col-md-2"><select name="subject" class="form-select form-select-sm"><option value="">Everything</option>@foreach(\App\Models\AuditLog::SUBJECTS as $k => $l)<option value="{{ $k }}" @selected(request('subject') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><select name="action" class="form-select form-select-sm"><option value="">Added, changed, deleted</option>@foreach(\App\Models\AuditLog::ACTIONS as $k => $l)<option value="{{ $k }}" @selected(request('action') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm" title="From"></div>
    <div class="col-6 col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm" title="To"></div>
    <div class="col-6 col-md-2"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Receipt no, name…"></div>
    <div class="col-auto"><button class="btn btn-sm btn-primary">Show</button></div>
</form>
