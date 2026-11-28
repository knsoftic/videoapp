/* Service worker: makes the site installable as an app.
   Pages always come live from the server (network first), so every website change shows in the app at once.
   Only CSS/JS/icons are cached for speed, and a small page is shown when there is no internet. */
const STATIC_CACHE = 'scrollix-static-v1';
const OFFLINE_URL = 'offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((c) => c.add(OFFLINE_URL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== STATIC_CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Pages: always live; offline page only when there is no connection
    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // Static files (versioned with ?v=...): cache, refresh in the background. Videos are never cached.
    if (/\.(css|js|png|svg|ico|woff2?)$/.test(url.pathname) && !url.pathname.includes('/storage/')) {
        event.respondWith(caches.open(STATIC_CACHE).then(async (cache) => {
            const hit = await cache.match(req);
            const network = fetch(req).then((res) => {
                if (res.ok) cache.put(req, res.clone());
                return res;
            }).catch(() => hit);
            return hit || network;
        }));
    }
});
