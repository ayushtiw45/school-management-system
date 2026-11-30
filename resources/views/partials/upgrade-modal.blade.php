{{-- "Unlock" pop-up: any element with data-upgrade="feature" opens it. --}}
@php($upgradeInfo = \App\Support\Upgrade::all($brandSchool ?? null))
<div class="modal fade" id="upgradeModal" tabindex="-1" aria-labelledby="upTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 overflow-hidden" style="border-radius:18px">
            <div class="p-4 text-white" style="background:linear-gradient(135deg,#17191C,#2B2F35)">
                <button type="button" class="btn-close btn-close-white float-end" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:52px;height:52px;background:#FF4B32"><i class="bi bi-lock-fill fs-4"></i></span>
                    <div><div class="small text-uppercase" style="letter-spacing:.12em;color:#FF8A78">Locked in your package</div>
                        <h2 class="h5 mb-0 text-white" id="upTitle"><i class="bi" id="upIcon"></i> <span></span></h2></div>
                </div>
            </div>
            <div class="modal-body p-4">
                <p class="mb-2" id="upLead"></p>
                <ul class="list-unstyled mb-3" id="upPoints"></ul>
                <div class="border rounded-3 p-3 d-flex align-items-center gap-3 bg-light" id="upPlanBox">
                    <div><div class="small text-muted">Unlock with</div><div class="fw-bold fs-5" id="upPlan"></div><div class="small text-muted" id="upUsers"></div></div>
                    <div class="ms-auto text-end"><div class="fw-bold fs-4">₹<span id="upPrice"></span></div><div class="small text-muted">per month + GST</div></div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Not now</button>
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('billing') }}" class="btn btn-primary" id="upGo"><i class="bi bi-unlock"></i> Upgrade now</a>
                @else
                    <span class="small text-muted">Ask your school admin to upgrade.</span>
                @endif
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
(function () {
    const info = @json($upgradeInfo), billing = @json(route('billing'));
    const el = document.getElementById('upgradeModal');
    if (!el || !window.bootstrap) return;
    const modal = new bootstrap.Modal(el);
    document.addEventListener('click', e => {
        const t = e.target.closest('[data-upgrade]');
        if (!t) return;
        const f = info[t.dataset.upgrade];
        if (!f) return;
        e.preventDefault();
        document.querySelector('#upTitle span').textContent = f.title;
        document.getElementById('upIcon').className = 'bi ' + f.icon;
        document.getElementById('upLead').textContent = f.plan
            ? (t.dataset.upgrade === 'users' ? 'Your ' + (f.current || '') + ' package has used all its logins.' : f.title + ' is not in your ' + (f.current || '') + ' package. Upgrade to get:')
            : 'This is not available in your package.';
        document.getElementById('upPoints').innerHTML = f.points.map(p => '<li class="mb-1"><i class="bi bi-check-circle-fill me-2" style="color:#FF4B32"></i>' + p.replace(/[&<>]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;'}[c])) + '</li>').join('');
        document.getElementById('upPlanBox').hidden = !f.plan;
        document.getElementById('upPlan').textContent = f.plan || '';
        document.getElementById('upUsers').textContent = f.users || '';
        document.getElementById('upPrice').textContent = f.price || '';
        const go = document.getElementById('upGo');
        if (go) { go.hidden = !f.plan; go.href = billing + (f.plan_code ? '?plan=' + f.plan_code : '') ; go.innerHTML = '<i class="bi bi-unlock"></i> Upgrade to ' + (f.plan || ''); }
        modal.show();
    });
})();
</script>
@endpush
