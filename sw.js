const CACHE_NAME = 'house-pwa-v2';
const APP_BASE_PATH = new URL(self.registration.scope).pathname;

self.addEventListener('install', (event) => {
    event.waitUntil(
        Promise.resolve()
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((names) => Promise.all(
            names.filter((name) => name !== CACHE_NAME).map((name) => caches.delete(name))
        ))
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin) return;

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                if (response.ok && (url.pathname.startsWith(`${APP_BASE_PATH}assets/`) || url.pathname.endsWith('.php'))) {
                    const copy = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy));
                }
                return response;
            })
            .catch(() => caches.match(event.request).then((cached) => cached || caches.match(`${APP_BASE_PATH}index.php`)))
    );
});
