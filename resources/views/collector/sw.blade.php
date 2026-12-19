{{-- Collector service worker. Network first for pages; the offline page is shown when there is no connection.
     Nothing is stored for offline use: payments are only taken online. --}}
const CACHE = 'mkodex-collector-v{{ config('app.version') }}';
const OFFLINE = @json($offline);
const ASSETS = [OFFLINE, @json(Vite::asset('resources/scss/app.scss'))];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(ASSETS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('mkodex-collector-') && key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate') {
        if (ASSETS.includes(new URL(event.request.url).pathname) || ASSETS.includes(event.request.url)) {
            event.respondWith(fetch(event.request).catch(() => caches.match(event.request)));
        }

        return;
    }

    event.respondWith(fetch(event.request).catch(() => caches.match(OFFLINE)));
});
