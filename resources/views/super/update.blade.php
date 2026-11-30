@extends('layouts.super')
@section('title', 'Software Update')
@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card p-4 mb-3">
            <div class="text-muted small">Current version</div>
            <div class="display-6 fw-bold" style="font-family:'Bricolage Grotesque',sans-serif">{{ $version }}</div>
        </div>

        @if($pending)
            <div class="card p-4 mb-3 border-2" style="border-color:#FF4B32">
                <h2 class="h5 fw-bold">Ready to update: {{ $version }} → {{ $pending['version'] }}</h2>
                <div class="small text-muted mb-2">{{ $pending['files'] }} files · built {{ \Illuminate\Support\Carbon::parse($pending['built_at'] ?? now())->format('d M Y, h:i A') }} · {{ ! empty($pending['vendor']) ? 'full package (with libraries)' : 'code only' }}</div>
                @if(! empty($pending['notes']))
                    <div class="small fw-semibold mt-2">What's new</div>
                    <ul class="small mb-3">@foreach((array) $pending['notes'] as $n)<li>{{ $n }}</li>@endforeach</ul>
                @endif
                <div class="alert alert-light border small mb-3">
                    Before updating, a backup of the code and the full database is saved automatically. The website shows a short
                    "maintenance" page for about a minute. School data, uploaded files and your settings are not touched.
                </div>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('super.update.apply') }}" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').innerHTML='Updating… please wait, do not close this page';">
                        @csrf<button class="btn btn-lg text-white fw-semibold" style="background:#FF4B32;border-radius:999px"><i class="bi bi-arrow-repeat"></i> Update now</button>
                    </form>
                    <form method="POST" action="{{ route('super.update.cancel') }}">@csrf<button class="btn btn-lg btn-outline-secondary" style="border-radius:999px">Cancel</button></form>
                </div>
            </div>
        @else
            <div class="card p-4 mb-3">
                <h2 class="h6 fw-bold">Upload an update file</h2>
                <p class="small text-muted">Choose the <code>tds-update-x.y.z.zip</code> file you received, enter your password and click Check. Nothing changes until you confirm on the next step.</p>
                <form method="POST" action="{{ route('super.update.upload') }}" enctype="multipart/form-data" class="row g-2" id="upForm">
                    @csrf
                    <div class="col-12"><input type="file" name="package" accept=".zip" class="form-control" required></div>
                    <div class="col-12"><input type="password" name="password" class="form-control" placeholder="Your owner password" required autocomplete="current-password"></div>
                    <div class="col-12"><button class="btn btn-navy w-100"><i class="bi bi-shield-check"></i> Upload & check</button></div>
                    <div class="col-12"><div class="progress d-none" id="upProgress" style="height:8px"><div class="progress-bar" style="width:0;background:#FF4B32"></div></div></div>
                    <div class="col-12"><div class="alert alert-danger small d-none mb-0" id="upErr"></div></div>
                </form>
                <p class="small text-muted mt-3 mb-0">The file is sent in small parts, so it works whatever the server's upload limit ({{ $limits['upload'] }}) is.</p>
                @push('scripts')
                <script>
                (function () {
                    const f = document.getElementById('upForm');
                    if (!f || !window.fetch || !window.crypto || !crypto.getRandomValues) return;
                    f.addEventListener('submit', async e => {
                        const file = f.package.files[0];
                        if (!file) return;
                        e.preventDefault();
                        const btn = f.querySelector('button'), bar = document.querySelector('#upProgress .progress-bar'), err = document.getElementById('upErr');
                        const token = Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
                        const size = 1024 * 1024, total = Math.max(1, Math.ceil(file.size / size));
                        btn.disabled = true; err.classList.add('d-none'); document.getElementById('upProgress').classList.remove('d-none');
                        try {
                            for (let i = 0; i < total; i++) {
                                const body = new FormData();
                                body.append('_token', f._token.value); body.append('token', token); body.append('index', i); body.append('total', total);
                                if (i === 0) body.append('password', f.password.value);
                                body.append('chunk', file.slice(i * size, (i + 1) * size), 'part');
                                btn.textContent = 'Uploading… ' + Math.round(i / total * 100) + '%';
                                const r = await fetch(@json(route('super.update.chunk')), {method: 'POST', headers: {'Accept': 'application/json'}, body});
                                const d = await r.json().catch(() => ({}));
                                if (!r.ok) throw new Error(d.message || (d.errors ? Object.values(d.errors).flat().join(' ') : 'Upload failed (' + r.status + ').'));
                                bar.style.width = Math.round((i + 1) / total * 100) + '%';
                                if (d.done) { btn.textContent = 'Checking…'; location.href = d.redirect; return; }
                            }
                        } catch (x) {
                            err.textContent = x.message; err.classList.remove('d-none');
                            btn.disabled = false; btn.innerHTML = '<i class="bi bi-shield-check"></i> Upload & check';
                        }
                    });
                })();
                </script>
                @endpush
            </div>
        @endif

        <div class="card p-3 mb-3">
            <h2 class="h6 fw-bold">Clean up</h2>
            <p class="small text-muted mb-2">Updates already clear the cache and remove old code automatically. Use these buttons any time the site feels slow or after a manual upload.</p>
            <div class="small text-muted mb-2">Logs {{ number_format($usage['logs'] / 1048576, 1) }} MB · compiled pages {{ number_format($usage['views'] / 1048576, 1) }} MB · backups {{ number_format($usage['backups'] / 1048576, 1) }} MB · school uploads {{ number_format($usage['uploads'] / 1048576, 1) }} MB (never touched)</div>
            <form method="POST" action="{{ route('super.maintenance.cache') }}" class="mb-3">@csrf
                <button class="btn btn-outline-dark w-100" style="border-radius:999px"><i class="bi bi-stars"></i> Clear cache</button>
                <div class="form-text">Data cache, compiled pages, PHP cache, logs older than 14 days, unfinished imports and temporary files. School data is not touched.</div>
            </form>
            @if(! $hasList)
                <div class="small text-muted">Old-file check starts after the next update.</div>
            @elseif(count($obsolete))
                <div class="small mb-1"><strong>{{ count($obsolete) }}</strong> file(s) from older versions are no longer used:</div>
                <ul class="small text-muted mb-2" style="max-height:120px;overflow:auto">@foreach(array_slice($obsolete, 0, 50) as $f)<li>{{ $f }}</li>@endforeach @if(count($obsolete) > 50)<li>…</li>@endif</ul>
                <form method="POST" action="{{ route('super.maintenance.oldfiles') }}" class="input-group input-group-sm">@csrf
                    <input type="password" name="password" class="form-control" placeholder="Your owner password" required><button class="btn btn-danger">Remove old files</button>
                </form>
                <div class="form-text">Only code folders are checked. A code backup is saved first.</div>
            @else
                <div class="small text-success"><i class="bi bi-check-circle"></i> No old code files — everything is clean.</div>
            @endif
        </div>

        <div class="card p-3">
            <h2 class="h6 fw-bold">Backups</h2>
            <p class="small text-muted">The last 3 code and database backups are kept on the server. Download them to keep a copy on your computer.</p>
            <ul class="list-group list-group-flush small">
                @forelse($backups as $b)
                    <li class="list-group-item d-flex align-items-center px-0">
                        <i class="bi {{ str_starts_with($b['name'], 'database') ? 'bi-database' : 'bi-file-zip' }} me-2"></i>
                        <span class="text-truncate">{{ $b['name'] }}</span>
                        <span class="text-muted ms-2 text-nowrap">{{ number_format($b['size'] / 1048576, 1) }} MB</span>
                        <a href="{{ route('super.backups.download', $b['name']) }}" class="ms-auto">Download</a>
                    </li>
                @empty
                    <li class="list-group-item px-0 text-muted">No backups yet. One is made before every update.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header bg-white d-flex">Release notes <span class="small text-muted ms-2">schools and the website see only the items without the Owner tag</span></div>
            <div class="card-body small" style="max-height:340px;overflow:auto">
                @foreach(array_slice(\App\Support\Changelog::all(), 0, 6) as $r)
                    <div class="mb-2"><span class="badge text-bg-dark">v{{ $r['version'] }}</span> <strong>{{ $r['title']['en'] }}</strong> <span class="text-muted">{{ $r['date'] }}</span>
                        <ul class="mb-1 ps-3">@foreach($r['changes'] as $c)<li>@if(! \App\Support\Changelog::isPublic($c))<span class="badge" style="background:#FF4B32">Owner</span> @endif{{ $c['en'] }}</li>@endforeach</ul></div>
                @endforeach
            </div>
        </div>
        <div class="card">
            <div class="card-header bg-white">Update history</div>
            <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Date</th><th>Action</th><th>Version</th><th>Status</th><th>By</th><th></th></tr></thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-nowrap small">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                        <td>{{ ucfirst($log->action) }}</td>
                        <td class="text-nowrap">{{ $log->from_version }} → {{ $log->to_version }}</td>
                        <td><span class="badge {{ $log->status === 'success' ? 'text-bg-success' : 'text-bg-danger' }}">{{ ucfirst($log->status) }}</span>
                            @if($log->message)<div class="small text-muted" style="max-width:260px;white-space:pre-line">{{ \Illuminate\Support\Str::limit($log->message, 200) }}</div>@endif</td>
                        <td class="small">{{ $log->user?->name }}</td>
                        <td>
                            @if(in_array($log->action, ['update', 'cleanup'], true) && $log->status === 'success' && $log->code_backup && is_file(\App\Services\Updater::backupDir().'/'.$log->code_backup))
                                <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#rb{{ $log->id }}">Undo</button>
                                <form method="POST" action="{{ route('super.update.rollback', $log) }}" class="collapse mt-2" id="rb{{ $log->id }}">
                                    @csrf
                                    <div class="small text-muted mb-1">Puts back the code from before this update (version {{ $log->from_version }}). The database is not changed.</div>
                                    <div class="input-group input-group-sm"><input type="password" name="password" class="form-control" placeholder="Password" required><button class="btn btn-danger">Undo update</button></div>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No updates yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
