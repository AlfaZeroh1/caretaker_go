/* Caretaker Go tenant portal service worker: static assets cache-first, pages network-first with an offline note. */
const V = 'ctgo-tenant-v2';
self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== V).map(k => caches.delete(k)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const r = e.request; if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin === location.origin && u.pathname.includes('/assets/')) {
    e.respondWith(caches.match(r).then(hit => hit || fetch(r).then(res => { const c = res.clone(); caches.open(V).then(x => x.put(r, c)); return res; })));
    return;
  }
  if (r.mode === 'navigate') e.respondWith(fetch(r).catch(() => new Response('<!doctype html><meta name="viewport" content="width=device-width"><body style="font-family:sans-serif;padding:40px;text-align:center"><h2>You\'re offline</h2><p>Check your connection and try again.</p></body>', { headers: { 'Content-Type': 'text/html' } })));
});
