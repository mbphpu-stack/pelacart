/* Pelacart — service worker: فقط فایل‌های ثابت (فونت، آیکون، لوگو) کش می‌شوند؛ صفحه‌ها و اطلاعات همیشه از سرور می‌آیند. */
const C = 'pelacart-static-v1';
const STATIC = /\/(assets|icons)\/|pelak-logo\.svg$|manifest\.webmanifest$/;
self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== C).map(k => caches.delete(k)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== location.origin || !STATIC.test(u.pathname)) return;
  e.respondWith(caches.open(C).then(c => c.match(e.request).then(hit => hit || fetch(e.request).then(r => { if (r.ok) c.put(e.request, r.clone()); return r; }))));
});
