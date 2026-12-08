// Run as a DevTools snippet on the dashboard of an enabled synthetic installation.
(async () => {
    const registration = await navigator.serviceWorker.getRegistration();
    const worker = registration?.active?.scriptURL;
    if (!worker || navigator.serviceWorker.controller?.scriptURL !== worker) {
        throw new Error('Open the portal again after service worker activation.');
    }
    const root = new URL('./', worker);
    const offline = new URL('offline.html', root).href;
    const prefix = 'amichiamoci-staff-pwa|' + encodeURIComponent(registration.scope) + '|';
    const privatePage = await fetch(location.href);
    if (!privatePage.ok || !/no-store/i.test(privatePage.headers.get('Cache-Control'))) {
        throw new Error('Run this check on a private portal page with Cache-Control: no-store.');
    }
    const names = (await caches.keys()).filter(name => name.startsWith(prefix));
    if (names.length !== 1) throw new Error('Expected one active portal cache after activation.');
    const cache = await caches.open(names[0]);
    if (!(await cache.match(offline))) throw new Error('The offline fallback is missing.');
    for (const request of await cache.keys()) {
        const response = await cache.match(request);
        if (!/\bpublic\b/i.test(response.headers.get('Cache-Control')) || request.url === location.href
            || (request.url !== offline && response.headers.get('Content-Type')?.includes('text/html'))) {
            throw new Error('The portal cache contains an unexpected response.');
        }
    }
    return 'PWA cache checks passed.';
})()
