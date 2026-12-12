{{-- TDS Sahayak: help bubble on every school page. Ask-anything bar on top (instant guides), chat below (AI or guides). --}}
@php
    $helpGuides = array_map([\App\Services\HelpAgent::class, 'present'], \App\Services\HelpAgent::guides(auth()->user(), $brandSchool ?? null));
    $helpAi = \App\Services\HelpAgent::ready();
@endphp
<style>
    .hx-btn { position:fixed; right:max(18px, env(safe-area-inset-right)); bottom:max(18px, env(safe-area-inset-bottom)); z-index:1050; height:50px; border:0; border-radius:999px; background:#FF4B32; color:#fff; font-weight:600; padding:0 20px 0 15px; display:flex; align-items:center; gap:8px; box-shadow:0 12px 26px -12px rgb(255 75 50 / .85); }
    .hx-btn:hover { background:#E23A22; }
    .hx-btn i { font-size:1.25rem; }
    .hx-panel { position:fixed; right:max(18px, env(safe-area-inset-right)); bottom:84px; z-index:1051; width:380px; max-width:calc(100vw - 24px); height:min(620px, calc(100vh - 110px)); background:#fff; border:1px solid #E3E6EA; border-radius:18px; box-shadow:0 30px 60px -28px rgb(15 18 22 / .55); display:flex; flex-direction:column; overflow:hidden; }
    .hx-head { display:flex; align-items:center; gap:10px; padding:12px 14px; background:#17191C; color:#fff; }
    .hx-av { width:34px; height:34px; border-radius:10px; background:#FF4B32; display:grid; place-items:center; font-weight:800; font-size:.85rem; }
    .hx-head small { display:block; color:#9AA3AD; font-size:.72rem; }
    .hx-x { margin-left:auto; background:none; border:0; color:#C4CAD0; font-size:1.4rem; line-height:1; }
    .hx-search { padding:10px; border-bottom:1px solid #E3E6EA; position:relative; }
    .hx-search form { display:flex; gap:6px; align-items:center; border:2px solid #FF4B32; border-radius:12px; padding:3px 4px 3px 10px; }
    .hx-search input { border:0; outline:0; flex:1; font-size:.92rem; min-width:0; padding:6px 0; background:transparent; }
    .hx-search kbd { font-size:.65rem; color:#6E7882; background:#F4F5F7; border:1px solid #E3E6EA; border-radius:5px; padding:1px 5px; }
    .hx-send { width:34px; height:34px; border:0; border-radius:9px; background:#FF4B32; color:#fff; flex:none; }
    .hx-drop { position:absolute; left:10px; right:10px; top:100%; margin-top:-4px; background:#fff; border:1px solid #E3E6EA; border-radius:12px; box-shadow:0 18px 36px -18px rgb(0 0 0 / .45); z-index:2; overflow:hidden; }
    .hx-drop button { display:flex; width:100%; align-items:center; gap:8px; border:0; background:none; padding:9px 12px; text-align:left; font-size:.86rem; border-bottom:1px solid #F0F1F3; }
    .hx-drop button:hover, .hx-drop button.on { background:#FFEEEB; }
    .hx-drop .hx-ask { color:#E23A22; font-weight:600; }
    .hx-msgs { flex:1; overflow:auto; padding:12px; display:flex; flex-direction:column; gap:10px; font-size:.88rem; line-height:1.5; background:#FAFBFC; }
    .hx-me { align-self:flex-end; background:#FF4B32; color:#fff; border-radius:14px 14px 3px 14px; padding:8px 11px; max-width:85%; white-space:pre-wrap; overflow-wrap:anywhere; }
    .hx-ai { align-self:flex-start; background:#fff; border:1px solid #E3E6EA; border-radius:14px 14px 14px 3px; padding:9px 12px; max-width:92%; overflow-wrap:anywhere; }
    .hx-ai ol { margin:4px 0 2px; padding-left:20px; }
    .hx-ai p { margin:0 0 4px; }
    .hx-acts { display:flex; flex-wrap:wrap; gap:6px; margin-top:8px; }
    .hx-acts a { border:1px solid #FF4B32; color:#E23A22; border-radius:999px; padding:3px 10px; font-size:.78rem; font-weight:600; text-decoration:none; }
    .hx-acts a:hover { background:#FFEEEB; }
    .hx-fb { display:flex; gap:4px; align-items:center; margin-top:6px; font-size:.72rem; color:#929DA7; }
    .hx-fb button { border:0; background:none; color:#929DA7; padding:0 3px; }
    .hx-fb button.on { color:#FF4B32; }
    .hx-chips { display:flex; flex-wrap:wrap; gap:6px; }
    .hx-chips button { border:0; background:#FFEEEB; color:#E23A22; border-radius:999px; padding:4px 10px; font-size:.78rem; font-weight:600; }
    .hx-dots span { display:inline-block; width:6px; height:6px; border-radius:50%; background:#C4CAD0; margin-right:3px; animation:hxb 1s infinite; }
    .hx-dots span:nth-child(2) { animation-delay:.15s; } .hx-dots span:nth-child(3) { animation-delay:.3s; }
    @keyframes hxb { 50% { transform:translateY(-4px); background:#FF4B32; } }
    .hx-foot { font-size:.7rem; color:#929DA7; text-align:center; padding:6px 10px 8px; border-top:1px solid #E3E6EA; }
    @media (max-width:575.98px) { .hx-panel { inset:0; width:auto; max-width:none; height:auto; border-radius:0; border:0; } .hx-btn.open { display:none; } .hx-search kbd { display:none; } }
    @media (prefers-reduced-motion:reduce) { .hx-dots span { animation:none; } }
    @media print { .hx-btn, .hx-panel { display:none !important; } }
</style>
<button type="button" class="hx-btn" id="hxBtn" aria-controls="hxPanel" aria-expanded="false"><i class="bi bi-chat-dots-fill"></i><span>{{ __('Help') }}</span></button>
<div class="hx-panel" id="hxPanel" hidden role="dialog" aria-label="TDS Sahayak">
    <div class="hx-head"><span class="hx-av">TS</span><div>TDS Sahayak<small>{{ $helpAi ? 'Hindi ya English me poochiye' : 'Software ki step-by-step guide' }}</small></div><button type="button" class="hx-x" id="hxClose" aria-label="Close">×</button></div>
    <div class="hx-search">
        <form id="hxForm" autocomplete="off"><i class="bi bi-search text-muted"></i><input id="hxQ" maxlength="1000" placeholder="Kuch bhi poochein… jaise fee kaise jama karein" aria-label="Ask anything"><kbd>Ctrl K</kbd><button class="hx-send" aria-label="Send"><i class="bi bi-send-fill"></i></button></form>
        <div class="hx-drop" id="hxDrop" hidden></div>
    </div>
    <div class="hx-msgs" id="hxMsgs" aria-live="polite"></div>
    <div class="hx-foot">{{ $helpAi ? 'AI helper · galti ho sakti hai, zaroori kaam ek baar check kar lein' : 'Guides se jawab · aur madad: WhatsApp '.('+'.preg_replace('/\D/', '', (string) \App\Models\PlatformSetting::get('contact_whatsapp'))) }}</div>
</div>
@push('scripts')
<script>
(function () {
    const guides = @json($helpGuides), ai = @json($helpAi), page = @json(trim(($pageTitle ?? '') ?: (request()->route()?->getName() ?? '')));
    const askUrl = @json(route('help.ask')), fbUrl = @json(url('/help')), csrf = document.querySelector('meta[name=csrf-token]').content;
    const btn = document.getElementById('hxBtn'), panel = document.getElementById('hxPanel'), q = document.getElementById('hxQ'), drop = document.getElementById('hxDrop'), msgs = document.getElementById('hxMsgs');
    const KEY = 'hx-chat'; let history = []; let busy = false;
    try { history = JSON.parse(sessionStorage.getItem(KEY) || '[]'); } catch (e) {}
    const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify(history.slice(-20))); } catch (e) {} };
    const esc = s => String(s).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const stop = ['kaise', 'karu', 'kare', 'karein', 'how', 'the', 'to', 'kya', 'hai', 'me', 'mein', 'ka', 'ki', 'ke', 'do', 'and', 'kar', 'ho', 'se', 'is'];
    function search(text, n) {
        const words = text.toLowerCase().split(/[^\p{L}\p{N}]+/u).filter(w => w.length > 1 && !stop.includes(w)).map(w => w.length > 3 && w.endsWith('s') ? w.slice(0, -1) : w);
        if (!words.length) return [];
        return guides.map(g => { const t = g.title.toLowerCase(), h = (g.words + ' ' + g.steps.join(' ')).toLowerCase(); let s = 0; words.forEach(w => { s += (t.includes(w) ? 3 : 0) + (h.includes(w) ? 1 : 0); }); return [s, g]; })
            .filter(x => x[0] > 0).sort((a, b) => b[0] - a[0]).slice(0, n).map(x => x[1]);
    }
    function format(text) {
        const lines = esc(text).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').split('\n');
        let html = '', list = false;
        lines.forEach(l => {
            const m = l.match(/^\s*\d+[.)]\s+(.*)$/);
            if (m) { if (!list) { html += '<ol>'; list = true; } html += '<li>' + m[1] + '</li>'; return; }
            if (list) { html += '</ol>'; list = false; }
            if (l.trim()) html += '<p>' + l.replace(/^\s*[-•]\s+/, '• ') + '</p>';
        });
        return html + (list ? '</ol>' : '');
    }
    function links(gs) {
        const a = gs.filter(g => g.url).map(g => '<a href="' + esc(g.url) + '">' + esc(g.title) + ' <i class="bi bi-arrow-right-short"></i></a>');
        return a.length ? '<div class="hx-acts">' + a.join('') + '</div>' : '';
    }
    function add(role, text, gs, id) {
        const d = document.createElement('div');
        d.className = role === 'user' ? 'hx-me' : 'hx-ai';
        if (role === 'user') d.textContent = text;
        else d.innerHTML = format(text) + links(gs || []) + (id ? '<div class="hx-fb">Kaam aaya? <button type="button" data-v="1" aria-label="Yes"><i class="bi bi-hand-thumbs-up"></i></button><button type="button" data-v="0" aria-label="No"><i class="bi bi-hand-thumbs-down"></i></button></div>' : '');
        if (id) d.querySelectorAll('.hx-fb button').forEach(b => b.addEventListener('click', () => {
            d.querySelectorAll('.hx-fb button').forEach(x => x.classList.toggle('on', x === b));
            fetch(fbUrl + '/' + id + '/feedback', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}, body: JSON.stringify({helpful: b.dataset.v === '1'})}).catch(() => {});
        }));
        msgs.appendChild(d); msgs.scrollTop = msgs.scrollHeight;
        return d;
    }
    function welcome() {
        msgs.innerHTML = '';
        add('assistant', 'Namaste! Main TDS Sahayak hoon. Software chalane me koi bhi dikkat ho to upar likh kar poochiye' + (ai ? ', Hindi ya English me.' : '.'));
        const here = search(page.replace(/[._-]/g, ' '), 2), common = ['collect-fee', 'new-admission', 'attendance', 'pending-fees', 'password'].map(id => guides.find(g => g.id === id)).filter(Boolean);
        const chips = [...new Map([...here, ...common].map(g => [g.id, g])).values()].slice(0, 5);
        const c = document.createElement('div'); c.className = 'hx-chips';
        chips.forEach(g => { const b = document.createElement('button'); b.type = 'button'; b.textContent = g.title; b.onclick = () => showGuide(g); c.appendChild(b); });
        msgs.appendChild(c);
        history.forEach(h => add(h.role, h.text, h.guides || []));
    }
    function showGuide(g) {
        add('user', g.title);
        add('assistant', g.steps.map((s, i) => (i + 1) + '. ' + s).join('\n'), [g]);
        history.push({role: 'user', text: g.title}, {role: 'assistant', text: g.steps.join(' '), guides: [g]}); save();
    }
    async function ask(text) {
        if (busy || !text.trim()) return;
        busy = true; drop.hidden = true; q.value = '';
        add('user', text);
        const wait = add('assistant', ''); wait.innerHTML = '<span class="hx-dots"><span></span><span></span><span></span></span>';
        try {
            const r = await fetch(askUrl, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                body: JSON.stringify({q: text, page: page, history: history.slice(-6).map(h => ({role: h.role, text: h.text}))})});
            const d = await r.json().catch(() => ({}));
            wait.remove();
            if (!r.ok) { add('assistant', r.status === 429 ? 'Bahut jaldi-jaldi sawaal aa rahe hain. Ek minute baad poochiye.' : (d.message || 'Abhi jawab nahi mil paaya. Thodi der baad poochiye.')); return; }
            add('assistant', d.answer, d.guides, d.id);
            history.push({role: 'user', text: text}, {role: 'assistant', text: d.answer, guides: d.guides}); save();
        } catch (e) {
            wait.remove(); add('assistant', 'Internet check kariye, jawab nahi aa paaya.');
        } finally { busy = false; q.focus(); }
    }
    let pick = -1;
    function suggest() {
        const v = q.value.trim(); pick = -1;
        if (v.length < 2) { drop.hidden = true; return; }
        const found = search(v, 4);
        drop.innerHTML = found.map((g, i) => '<button type="button" data-i="' + i + '"><i class="bi bi-journal-text text-muted"></i>' + esc(g.title) + '</button>').join('') +
            '<button type="button" class="hx-ask" data-ask="1"><i class="bi bi-chat-dots"></i>' + (ai ? 'Sahayak se poochiye: ' : 'Dhoondhiye: ') + '“' + esc(v.slice(0, 50)) + '”</button>';
        drop.querySelectorAll('button').forEach(b => b.addEventListener('click', () => { if (b.dataset.ask) ask(q.value); else { drop.hidden = true; q.value = ''; showGuide(found[+b.dataset.i]); } }));
        drop.hidden = false;
    }
    q.addEventListener('input', suggest);
    q.addEventListener('keydown', e => {
        const items = [...drop.querySelectorAll('button')];
        if (drop.hidden || !items.length) return;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); pick = (pick + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length; items.forEach((b, i) => b.classList.toggle('on', i === pick)); }
        else if (e.key === 'Enter' && pick >= 0) { e.preventDefault(); items[pick].click(); }
        else if (e.key === 'Escape') { e.preventDefault(); drop.hidden = true; }
    });
    document.getElementById('hxForm').addEventListener('submit', e => { e.preventDefault(); ask(q.value); });
    function open(on) {
        panel.hidden = !on; btn.classList.toggle('open', on); btn.setAttribute('aria-expanded', String(on));
        btn.innerHTML = on ? '<i class="bi bi-x-lg"></i><span>Close</span>' : '<i class="bi bi-chat-dots-fill"></i><span>' + @json(__('Help')) + '</span>';
        if (on) { if (!msgs.children.length) welcome(); setTimeout(() => q.focus(), 50); }
    }
    btn.addEventListener('click', () => open(panel.hidden));
    document.getElementById('hxClose').addEventListener('click', () => open(false));
    document.addEventListener('keydown', e => {
        const typing = /INPUT|TEXTAREA|SELECT/.test(document.activeElement?.tagName || '') || document.activeElement?.isContentEditable;
        if ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !typing)) { e.preventDefault(); open(true); }
        else if (e.key === 'Escape' && !panel.hidden && !e.defaultPrevented) open(false);
    });
})();
</script>
@endpush
