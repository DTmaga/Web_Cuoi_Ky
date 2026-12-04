const CACHE_NAME = 'notes-pwa-v3';
const STATIC_ASSETS = [
  '/manifest.json',
  '/icon.svg',
  '/js/offline-notes.js'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) =>
      Promise.allSettled(STATIC_ASSETS.map((url) => cache.add(url)))
    )
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
      )
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);

  if (request.method !== 'GET' || url.origin !== self.location.origin) {
    return;
  }

  // 1. Tài nguyên tĩnh (Vite /build/*, JS, CSS, SVG, ảnh): Cache-First
  if (
    url.pathname.startsWith('/build/') ||
    url.pathname.startsWith('/js/') ||
    url.pathname.startsWith('/storage/') ||
    /\.(css|js|svg|png|jpg|jpeg|webp|gif|woff2?)$/i.test(url.pathname)
  ) {
    event.respondWith(
      caches.match(request).then(async (cached) => {
        const networkPromise = fetch(request)
          .then((response) => {
            if (response && response.ok && !response.redirected) {
              const copy = response.clone();
              caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
            }
            return response;
          })
          .catch(() => null);

        return cached || (await networkPromise) || new Response('', { status: 504 });
      })
    );
    return;
  }

  // 2. Điều hướng trang HTML (/, /notes): Network-First, mất mạng trả bản cache đã đăng nhập
  if (request.mode === 'navigate' || request.headers.get('accept')?.includes('text/html')) {
    event.respondWith(
      fetch(request)
        .then((response) => {
          // Chỉ lưu vào cache khi trang trả về 200 OK trực tiếp (không bị redirect về /login)
          if (response && response.status === 200 && !response.redirected) {
            const copy = response.clone();
            caches.open(CACHE_NAME).then((cache) => {
              cache.put(url.pathname, copy.clone());
              cache.put(request, copy);
            });
          }
          return response;
        })
        .catch(async () => {
          const cachedPage =
            (await caches.match(url.pathname)) ||
            (await caches.match(request)) ||
            (await caches.match('/notes')) ||
            (await caches.match('/'));

          if (cachedPage) {
            return cachedPage;
          }

          return new Response(
            '<!doctype html><html><meta charset="utf-8"><body style="font-family:sans-serif;padding:2rem"><h3>Offline Mode</h3><p>Chưa có dữ liệu trang được lưu đệm. Vui lòng bật lại mạng và tải lại trang 1 lần.</p></body></html>',
            { status: 200, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
          );
        })
    );
  }
});