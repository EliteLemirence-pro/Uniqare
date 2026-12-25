const CACHE_NAME = 'uniqare-static-v2';
const OFFLINE_URL = '/offline.html';
const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '/manifest.json',
    '/images/uniqare-mark.png',
    '/images/icons/icon-192.png',
    '/images/icons/icon-512.png',
    '/images/icons/icon-512-maskable.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;

    // Never intercept non-GET requests (keeps POST/PATCH/DELETE forms & CSRF tokens safe)
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Navigation requests: network-first (keeps auth fresh), offline page fallback
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    // Cache-first only for static PWA icons, brand mark & manifest
    if (
        url.pathname.startsWith('/images/icons/') ||
        url.pathname === '/images/uniqare-mark.png' ||
        url.pathname === '/manifest.json'
    ) {
        event.respondWith(
            caches.match(req).then((cached) => cached || fetch(req))
        );
    }
});
