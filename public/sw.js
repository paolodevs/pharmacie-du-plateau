const CACHE_NAME = 'plateau-pwa-v5';
const STATIC_ASSETS = [
  'offline.html',
  'manifest.webmanifest',
  'assets/favicon.svg',
  'assets/css/style.css',
  'assets/css/admin-extra.css',
  'assets/js/core.js',
  'assets/js/admin.js',
  'assets/js/config.js',
  'assets/js/story.js',
  'assets/images/Logo-Pharmacie.png',
  'assets/images/pharmacie/facade-vue-large.jpg',
  'assets/images/La pharmacienne.png',
  'assets/icons/pwa-192.svg',
  'assets/icons/pwa-512.svg'
].map(function (path) { return new URL(path, self.registration.scope).href; });
const APP_BASE_URL = self.registration.scope;
const STATIC_ASSET_PATHS = new Set(STATIC_ASSETS.filter(function (asset) { return new URL(asset).pathname.indexOf(new URL('assets/', APP_BASE_URL).pathname) === 0; }).map(function (asset) { return new URL(asset).pathname; }));

self.addEventListener('install', function (event) {
  event.waitUntil(caches.open(CACHE_NAME).then(function (cache) { return cache.addAll(STATIC_ASSETS); }));
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(keys.filter(function (key) { return key.indexOf('plateau-pwa-') === 0 && key !== CACHE_NAME; }).map(function (key) { return caches.delete(key); }));
    }).then(function () { return self.clients.claim(); })
  );
});

self.addEventListener('fetch', function (event) {
  var request = event.request;
  var url = new URL(request.url);

  if (request.method !== 'GET' || url.origin !== self.location.origin) return;

  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(function () { return caches.match(new URL('offline.html', APP_BASE_URL).href); }));
    return;
  }

  if (!STATIC_ASSET_PATHS.has(url.pathname)) return;

  event.respondWith(caches.match(url.pathname).then(function (cached) {
    if (cached) return cached;
    return fetch(request).then(function (response) {
      var cacheControl = response.headers.get('Cache-Control') || '';
      var vary = response.headers.get('Vary') || '';
      var isPrivate = /(?:no-store|private)/i.test(cacheControl) || /(?:\*|cookie)/i.test(vary);
      if (response && response.ok && response.type === 'basic' && !isPrivate) {
        var copy = response.clone();
        caches.open(CACHE_NAME).then(function (cache) { cache.put(url.pathname, copy); });
      }
      return response;
    });
  }));
});

self.addEventListener('message', function (event) {
  if (event.data && event.data.type === 'SKIP_WAITING') self.skipWaiting();
});
