{{-- Guided tour for the current page. Needs $tourSteps (from resources/data/tours.php). --}}
<style>
    .tr-shade { position:fixed; inset:0; z-index:2000; }
    .tr-spot { position:fixed; z-index:2001; border-radius:12px; box-shadow:0 0 0 9999px rgb(23 25 28 / .58); outline:3px solid #FF4B32; outline-offset:2px; transition:all .25s ease; pointer-events:none; }
    .tr-spot.center { width:0; height:0; outline:0; left:50%; top:45%; }
    .tr-card { position:fixed; z-index:2002; width:min(340px, calc(100vw - 24px)); background:#fff; border-radius:14px; box-shadow:0 18px 50px rgb(0 0 0 / .28); padding:1rem 1.1rem .9rem; transition:top .25s ease, left .25s ease; }
    .tr-card h3 { font-size:1rem; font-weight:700; margin:0 0 .3rem; }
    .tr-card p { font-size:.9rem; color:#374151; margin:0 0 .8rem; }
    .tr-card .tr-step { font-size:.72rem; color:#6B7280; }
    .tr-card .tr-dots span { display:inline-block; width:6px; height:6px; border-radius:50%; background:#E3E6EA; margin-right:3px; }
    .tr-card .tr-dots span.on { background:#FF4B32; }
    @media (max-width:575.98px) { .tr-card { left:12px !important; right:12px; width:auto; top:auto !important; bottom:14px; } }
    @media (prefers-reduced-motion:reduce) { .tr-spot, .tr-card { transition:none; } }
    @media print { .tr-shade, .tr-spot, .tr-card { display:none !important; } }
</style>
<script>
(function () {
    const steps = @json($tourSteps);
    const key = 'tds_tour:{{ auth()->id() }}:{{ request()->route()?->getName() }}';
    let list = [], i = 0, shade, spot, card, lastFocus;

    function visible(el) {
        if (!el) return false;
        const r = el.getBoundingClientRect();
        if (r.width === 0 && r.height === 0) return false;
        if (r.right <= 0 || r.left >= innerWidth) return false;
        return getComputedStyle(el).visibility !== 'hidden';
    }
    function target(s) {
        if (!s.el) return null;
        let el = document.querySelector(s.el);
        if (el && /^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName)) el = el.closest('[class*="col-"]') || el;
        return el;
    }
    function build() {
        shade = document.createElement('div'); shade.className = 'tr-shade';
        spot = document.createElement('div'); spot.className = 'tr-spot';
        card = document.createElement('div'); card.className = 'tr-card';
        card.setAttribute('role', 'dialog'); card.setAttribute('aria-modal', 'true'); card.setAttribute('aria-labelledby', 'trTitle');
        shade.addEventListener('click', end);
        document.body.append(shade, spot, card);
        document.addEventListener('keydown', onKey, true);
        addEventListener('resize', place); addEventListener('scroll', place, true);
    }
    function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); end(); }
        else if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
        else if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
        else if (e.key === 'Tab') {
            const f = card.querySelectorAll('button'); if (!f.length) return;
            if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
            else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
        }
    }
    function place() {
        if (!card) return;
        const s = list[i], el = target(s);
        const r = el ? el.getBoundingClientRect() : null;
        if (!r) {
            spot.classList.add('center'); spot.style.cssText = '';
            card.style.left = Math.max(12, (innerWidth - card.offsetWidth) / 2) + 'px';
            card.style.top = Math.max(12, (innerHeight - card.offsetHeight) / 2) + 'px';
            return;
        }
        spot.classList.remove('center');
        const pad = 6, top = Math.max(4, r.top - pad), left = Math.max(4, r.left - pad);
        const h = Math.min(r.bottom + pad, innerHeight - 4) - top, w = Math.min(r.right + pad, innerWidth - 4) - left;
        Object.assign(spot.style, { top: top + 'px', left: left + 'px', width: w + 'px', height: h + 'px' });
        const ch = card.offsetHeight, cw = card.offsetWidth;
        let ct = r.bottom + 14;
        if (ct + ch > innerHeight - 8) ct = r.top - ch - 14;
        if (ct < 8) ct = Math.min(innerHeight - ch - 8, Math.max(8, r.top + 14));
        let cl = r.left;
        if (r.width > innerWidth * .6 || r.height > innerHeight * .6) { cl = r.left + r.width / 2 - cw / 2; }
        if (r.right + cw + 20 < innerWidth && r.height > innerHeight * .6) { cl = r.right + 16; ct = Math.max(8, innerHeight / 2 - ch / 2); }
        cl = Math.min(Math.max(12, cl), innerWidth - cw - 12);
        card.style.top = ct + 'px'; card.style.left = cl + 'px';
    }
    function show() {
        const s = list[i], el = target(s), last = i === list.length - 1;
        card.innerHTML = '<div class="d-flex align-items-center mb-1"><span class="tr-step">Step ' + (i + 1) + ' of ' + list.length + '</span>'
            + '<button type="button" class="btn-close ms-auto" style="font-size:.7rem" aria-label="Close guide" data-a="end"></button></div>'
            + '<h3 id="trTitle"></h3><p></p>'
            + '<div class="d-flex align-items-center gap-2"><span class="tr-dots me-auto">' + list.map((_, k) => '<span class="' + (k === i ? 'on' : '') + '"></span>').join('') + '</span>'
            + (i > 0 ? '<button type="button" class="btn btn-sm btn-light" data-a="back">Back</button>' : '<button type="button" class="btn btn-sm btn-link text-muted" data-a="end">Skip</button>')
            + '<button type="button" class="btn btn-sm btn-primary" data-a="next">' + (last ? 'Got it' : 'Next') + '</button></div>';
        card.querySelector('h3').textContent = s.title;
        card.querySelector('p').textContent = s.text;
        card.querySelectorAll('[data-a]').forEach(b => b.addEventListener('click', () => { const a = b.dataset.a; a === 'next' ? go(1) : a === 'back' ? go(-1) : end(); }));
        if (el) {
            const r = el.getBoundingClientRect();
            if (r.top < 70 || r.bottom > innerHeight - 20) el.scrollIntoView({ block: r.height > innerHeight * .6 ? 'start' : 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        }
        place(); setTimeout(place, 350);
        card.querySelector('[data-a=next]').focus({ preventScroll: true });
    }
    function go(d) { const n = i + d; if (n < 0) return; if (n >= list.length) return end(); i = n; show(); }
    function end() {
        if (!card) return;
        document.removeEventListener('keydown', onKey, true);
        removeEventListener('resize', place); removeEventListener('scroll', place, true);
        shade.remove(); spot.remove(); card.remove(); card = null;
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }
    function start() {
        list = steps.filter(s => !s.el || visible(target(s)));
        if (!list.length || card) return;
        try { localStorage.setItem(key, '1'); } catch (e) {}
        lastFocus = document.activeElement; i = 0; build(); show();
    }
    window.tdsStartTour = start;
    const btn = document.getElementById('tourBtn');
    if (btn) btn.addEventListener('click', start);
    let seen = false;
    try { seen = localStorage.getItem(key) === '1'; } catch (e) { seen = true; }
    if (!seen && !/[?&]notour\b/.test(location.search)) {
        addEventListener('load', () => setTimeout(() => { if (!document.querySelector('.modal.show') && !document.querySelector('#hxPanel:not([hidden])')) start(); }, 700));
    }
})();
</script>
