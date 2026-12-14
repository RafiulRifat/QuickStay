// Only the public offline notice and logo are cached. Never store guest pages or requests.
const key='grand-static-v1';
const offline='/grand/offline.html';
self.addEventListener('install',event=>{
    event.waitUntil(caches.open(key).then(cache=>cache.addAll([offline,'/grand/hotel.svg'])));
});
self.addEventListener('fetch',event=>{
    if (event.request.method==='GET' && event.request.mode==='navigate' && new URL(event.request.url).origin===self.location.origin) {
        event.respondWith(fetch(event.request).catch(()=>caches.match(offline)));
    }
});
