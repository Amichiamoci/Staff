(() => {
    const script = document.currentScript;
    const worker = new URL(script.dataset.worker, location.href);
    const component = document.querySelector('pwa-install');
    const root = document.documentElement;
    const modes = ['fullscreen', 'standalone', 'minimal-ui'].map(mode => ({
        mode, query: matchMedia('(display-mode: ' + mode + ')')
    }));
    let ready = false;
    let installed = false;

    const android = (navigator.userAgentData?.platform || navigator.userAgent).includes('Android');
    const playDialog = android ? document.querySelector('#android-install-dialog') : null;
    const offerKey = 'staff-install-offer:' + worker.pathname;
    let shownOffer;

    function openInstall() {
        if (playDialog) playDialog.showModal();
        else if (ready && component.isInstallAvailable) component.showDialog();
    }

    function sync() {
        root.dataset.environment = document.referrer.startsWith('android-app://') ? 'twa'
            : modes.find(entry => entry.query.matches)?.mode || (navigator.standalone ? 'standalone' : 'browser');
        const webAvailable = ready && component.isInstallAvailable && !component.isUnderStandaloneMode;
        const available = root.dataset.environment === 'browser' && !installed && (playDialog || webAvailable);
        document.querySelectorAll('[data-pwa-install]').forEach(button => { button.hidden = !available; });
        if (playDialog) playDialog.querySelector('[data-install-web]').hidden = !webAvailable;
        const offer = document.querySelector('[data-install-offer]')?.dataset.installOffer;
        if (available && offer && offer !== shownOffer) {
            shownOffer = offer;
            let alreadyShown = false;
            try {
                alreadyShown = localStorage.getItem(offerKey) === offer;
                localStorage.setItem(offerKey, offer);
            } catch {
                // Storage may be unavailable in restricted browsers.
            }
            if (!alreadyShown) openInstall();
        }
        const theme = document.querySelector('meta[name="theme-color"]');
        if (theme) theme.content = root.dataset.bsTheme === 'dark' ? '#212529' : theme.dataset.light;
    }

    async function setupWorker() {
        const scope = new URL(script.dataset.scope, worker).href;
        const existing = await navigator.serviceWorker.getRegistration(scope);
        if (existing?.scope === scope && [existing.active, existing.waiting, existing.installing]
            .some(sw => sw && new URL(sw.scriptURL).pathname !== worker.pathname)) return;
        const registration = await navigator.serviceWorker.register(worker, {scope, updateViaCache: 'none'});
        const notice = document.querySelector('[data-pwa-update]');
        function showUpdate() {
            notice.hidden = !registration.waiting || !registration.active;
        }
        function watchInstall() {
            registration.installing?.addEventListener('statechange', showUpdate);
            showUpdate();
        }
        registration.addEventListener('updatefound', watchInstall);
        navigator.serviceWorker.addEventListener('controllerchange', showUpdate);
        watchInstall();
        notice.querySelector('[data-pwa-reload]').addEventListener('click', () => {
            if (!registration.waiting) return;
            navigator.serviceWorker.addEventListener('controllerchange', () => location.reload(), {once: true});
            registration.waiting.postMessage('activate-update');
        });
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-pwa-install]');
        if (button && !button.hidden) {
            event.preventDefault();
            openInstall();
        }
    });
    playDialog?.querySelector('[data-install-dismiss]').addEventListener('click', () => playDialog.close());
    playDialog?.querySelector('[data-install-web]').addEventListener('click', () => {
        playDialog.close();
        component.showDialog();
    });

    sync();
    modes.forEach(entry => entry.query.addEventListener('change', sync));
    document.addEventListener('swup:page:view', sync);
    new MutationObserver(sync).observe(root, {attributes: true, attributeFilter: ['data-bs-theme']});
    if (window.isSecureContext && 'serviceWorker' in navigator) {
        setupWorker().catch(() => { /* Browser storage and registration can be disabled. */ });
    }
    if (!component || !window.customElements || !window.isSecureContext) return;

    function didInstall() {
        installed = true;
        sync();
    }
    window.addEventListener('appinstalled', didInstall);
    component.addEventListener('pwa-install-success-event', didInstall);
    for (const event of ['pwa-install-available-event', 'pwa-install-fail-event', 'pwa-user-choice-result-event']) {
        component.addEventListener(event, () => queueMicrotask(sync));
    }
    customElements.whenDefined('pwa-install').then(async () => {
        await component.updateComplete;
        ready = true;
        sync();
    });
})();
