// SANS Parent Service Worker
const CACHE_NAME = 'sans-parent-v1797308445';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames
                    .filter((name) => name !== CACHE_NAME)
                    .map((name) => caches.delete(name)),
            );
        }),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    // Let network handle dynamic Laravel Inertia requests, manifest, PWA icons, and PDF downloads
    if (event.request.method !== 'GET') return;
    const url = new URL(event.request.url);
    if (
        url.pathname === '/pwa-manifest' ||
        url.pathname === '/manifest.json' ||
        url.pathname.startsWith('/pwa-icon') ||
        url.pathname.startsWith('/reports/download')
    ) {
        return;
    }
    event.respondWith(
        fetch(event.request).catch(() => {
            return caches.match(event.request);
        }),
    );
});
