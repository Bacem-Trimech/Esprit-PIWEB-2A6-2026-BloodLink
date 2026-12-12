const CACHE_STATIC = 'bloodlink-static-v4';
const CACHE_PAGES = 'bloodlink-pages-v4';

const PRECACHE_URLS = [
  './offline.html',
  './manifest.json',
  './View/assets/img/bloodlink-mark.svg',
  './View/assets/css/bloodlink.css?v=2',
  './View/assets/css/app.css?v=2',
  './View/assets/css/theme.css?v=15',
  './View/assets/js/vendor/qrcode.js',
  './View/assets/js/pdf-doc.js?v=1',
  './View/assets/js/validation.js?v=4',
  './View/assets/js/experience.js?v=4',
  './View/assets/js/forms.js?v=6',
  './View/assets/js/design.js?v=2',
  './View/assets/js/passkeys.js?v=2',
  './View/assets/js/face-id.js?v=1',
  './View/assets/js/realtime.js?v=2',
  './View/assets/js/pwa.js?v=2',
  './View/assets/js/ai-assistant.js?v=2',
  './View/assets/js/ocr-scanner.js?v=1',
  './View/assets/js/pin-picker.js?v=2',
  './View/assets/js/share-flyer.js?v=2',
  './View/assets/js/theme-a11y.js?v=2',
  './View/assets/js/ux-extras.js?v=3',
  './View/assets/js/bloodlink-widgets.js?v=2'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_STATIC)
      .then((cache) => cache.addAll(PRECACHE_URLS).catch(() => {}))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((k) => k !== CACHE_STATIC && k !== CACHE_PAGES)
          .map((k) => caches.delete(k))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  if (
    url.pathname.endsWith('/sse.php') ||
    url.search.includes('passkey-') ||
    url.search.includes('faceid-') ||
    url.search.includes('api-') ||
    url.search.includes('connexion-2fa') ||
    url.search.includes('pdf-') ||
    url.search.includes('export-') ||
    url.search.includes('deconnexion')
  ) {
    return;
  }

  // Static assets: Stale-While-Revalidate
  if (url.pathname.includes('/View/assets/') || url.pathname.endsWith('/manifest.json')) {
    event.respondWith(
      caches.open(CACHE_STATIC).then((cache) =>
        cache.match(req).then((cached) => {
          const networkPromise = fetch(req)
            .then((res) => {
              if (res && res.ok) cache.put(req, res.clone());
              return res;
            })
            .catch(() => cached);
          return cached || networkPromise;
        })
      )
    );
    return;
  }

  // HTML navigations: Network-First with Offline Cache Fallback
  if (req.mode === 'navigate' || (req.headers.get('accept') || '').includes('text/html')) {
    event.respondWith(
      fetch(req)
        .then((res) => {
          if (res && res.ok && !url.search.includes('connexion') && !url.search.includes('inscription')) {
            const copy = res.clone();
            caches.open(CACHE_PAGES).then((cache) => cache.put(req, copy));
          }
          return res;
        })
        .catch(() =>
          caches.open(CACHE_PAGES)
            .then((cache) => cache.match(req))
            .then((cached) => cached || caches.match('./offline.html'))
        )
    );
  }
});
