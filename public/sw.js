/* TDS School app: installable, fast to open, and a friendly page when the internet is off.
   School pages are never stored on the phone (they hold private data); only the design files are. */
const CACHE = 'tds-static-v1';
const STATIC = ['offline.html', 'assets/icon-192.png', 'vendor/bootstrap/bootstrap.min.css', 'vendor/bootstrap/bootstrap.bundle.min.js', 'vendor/bootstrap-icons/bootstrap-icons.min.css'];

self.addEventListener('install', e => {
    e.waitUntil(caches.open(CACHE).then(c => c.addAll(STATIC.map(u => new URL(u, self.registration.scope)))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', e => {
    e.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', e => {
    const req = e.request;
    if (req.method !== 'GET' || new URL(req.url).origin !== location.origin) return;
    const path = new URL(req.url).pathname;
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => caches.match(new URL('offline.html', self.registration.scope))));
        return;
    }
    if (/\/(vendor|assets)\//.test(path)) {
        e.respondWith(caches.match(req).then(hit => hit || fetch(req).then(res => {
            if (res.ok) { const copy = res.clone(); caches.open(CACHE).then(c => c.put(req, copy)); }
            return res;
        })));
    }
});
