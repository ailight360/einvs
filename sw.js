/* =============================================================
   Inventory ERP — Service Worker
   Strategy:
     • App shell assets (CSS, JS, icons) → Cache-First
     • PHP pages / AJAX                  → Network-First (fall back to cache)
     • Offline fallback page             → served when network + cache both miss
   ============================================================= */

const SW_VERSION   = 'erp-v2';
const STATIC_CACHE = `${SW_VERSION}-static`;
const PAGES_CACHE  = `${SW_VERSION}-pages`;
const ALL_CACHES   = [STATIC_CACHE, PAGES_CACHE];

/* Assets to pre-cache on install */
const PRECACHE_ASSETS = [
  './assets/css/app.css',
  './assets/js/app.js',
  './offline.html',
  'https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@300;400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap',
];

/* ── Install: pre-cache shell assets ─────────────────────── */
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(STATIC_CACHE)
      .then(cache => cache.addAll(PRECACHE_ASSETS))
      .then(() => self.skipWaiting())
  );
});

/* ── Activate: purge old caches ──────────────────────────── */
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(
        keys.filter(k => !ALL_CACHES.includes(k)).map(k => caches.delete(k))
      )
    ).then(() => self.clients.claim())
  );
});

/* ── Fetch: routing logic ─────────────────────────────────── */
self.addEventListener('fetch', event => {
  const { request } = event;
  const url = new URL(request.url);

  /* Skip non-GET and cross-origin except Google Fonts */
  if (request.method !== 'GET') return;
  if (url.origin !== self.location.origin &&
      !url.hostname.includes('fonts.g')) return;

  /* AJAX requests — always network, never cache */
  if (url.pathname.includes('ajax_')) return;

  /* Static assets (CSS/JS/icons/fonts) — Cache First */
  if (isStaticAsset(url)) {
    event.respondWith(cacheFirst(request, STATIC_CACHE));
    return;
  }

  /* PHP pages — Network First, fall back to cache, then offline page */
  if (url.pathname.endsWith('.php') || url.pathname.endsWith('/')) {
    event.respondWith(networkFirstWithOffline(request));
    return;
  }
});

/* ── Helpers ──────────────────────────────────────────────── */
function isStaticAsset(url) {
  return (
    url.pathname.startsWith('/assets/') ||
    url.pathname.includes('/assets/') ||
    /\.(css|js|png|jpg|jpeg|gif|svg|webp|ico|woff|woff2|ttf)$/.test(url.pathname) ||
    url.hostname.includes('fonts.g')
  );
}

async function cacheFirst(request, cacheName) {
  const cached = await caches.match(request);
  if (cached) return cached;
  try {
    const response = await fetch(request);
    if (response.ok) {
      const cache = await caches.open(cacheName);
      cache.put(request, response.clone());
    }
    return response;
  } catch {
    return new Response('Asset unavailable offline.', { status: 503 });
  }
}

async function networkFirstWithOffline(request) {
  const cache = await caches.open(PAGES_CACHE);
  try {
    const response = await fetch(request);
    if (response.ok) {
      cache.put(request, response.clone());
    }
    return response;
  } catch {
    const cached = await cache.match(request);
    if (cached) return cached;
    /* Last resort: serve offline page */
    const offline = await caches.match('./offline.html');
    return offline || new Response(
      '<h1>Offline</h1><p>Please check your connection.</p>',
      { status: 503, headers: { 'Content-Type': 'text/html' } }
    );
  }
}
