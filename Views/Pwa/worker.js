
// The release is supplied by the public PHP endpoint.
const root = new URL('./', self.location.href);
const cachePrefix = 'amichiamoci-staff-pwa|' + encodeURIComponent(self.registration.scope) + '|';
const cacheName = cachePrefix + version;
const offline = new URL('offline.html', root).href;
const assets = new Map([
    [new URL('css/staff.css?v=' + version, root).href, 'text/css'],
    [new URL('js/pwa.js?v=' + version, root).href, 'javascript'],
    ...['192', '512', '180', 'maskable-512'].map(size => [
        new URL('images/logo/icon-' + size + '.png', root).href, 'image/png'
    ])
]);

function isPublic(response, type) {
    const directives = response.headers.get('Cache-Control') || '';
    return response.status === 200 && response.type === 'basic' && !response.redirected
        && response.headers.get('Content-Type')?.includes(type)
        && /\bpublic\b/i.test(directives)
        && !/\b(?:private|no-store|no-cache)\b/i.test(directives)
        && !response.headers.get('Vary')?.match(/\*|authorization|cookie/i);
}

self.addEventListener('install', event => {
    event.waitUntil((async () => {
        const response = await fetch(offline, {credentials: 'omit', cache: 'reload', redirect: 'error'});
        if (!isPublic(response, 'text/html')) throw new Error('Offline page unavailable');
        await (await caches.open(cacheName)).put(offline, response);
    })());
});

self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        for (const name of await caches.keys()) {
            if (name.startsWith(cachePrefix) && name !== cacheName) await caches.delete(name);
        }
        await self.clients.claim();
    })());
});

self.addEventListener('message', event => {
    if (event.data === 'activate-update') event.waitUntil(self.skipWaiting());
});

async function publicAsset(request, type) {
    const cache = await caches.open(cacheName).catch(() => null);
    if (!cache) return fetch(request);
    const cached = await cache.match(request);
    if (cached && request.cache === 'default') {
        const age = Date.now() - Date.parse(cached.headers.get('Date'));
        const maxAge = /\bmax-age=(\d+)/i.exec(cached.headers.get('Cache-Control'));
        if (maxAge && age >= 0 && age < Number(maxAge[1]) * 1000) return cached;
    }
    const response = await fetch(request, {credentials: 'omit'});
    if (isPublic(response, type) && request.cache !== 'no-store') {
        try {
            await cache.put(request, response.clone());
        } catch {
            // The network response is still usable when storage is full.
        }
    } else if (cached) {
        await cache.delete(request);
    }
    return response;
}

self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET' || new URL(request.url).origin !== root.origin) return;
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request, {cache: 'no-store'}).catch(async () =>
            (await caches.match(offline, {cacheName})) || Response.error()
        ));
    } else if (assets.has(request.url) && !request.headers.has('Range') && !request.headers.has('Authorization')) {
        event.respondWith(publicAsset(request, assets.get(request.url)));
    }
});
