<?php

assert(isset($P) && is_string($P));
assert(isset($manifest) && is_array($manifest));
$playUrl = $manifest['related_applications'][0]['url'] ?? null;
?>
<pwa-install
    id="install-app"
    manifest-url="<?= $P ?>/manifest.json"
    manual-apple
    manual-chrome
></pwa-install>
<?php if ($playUrl !== null && parse_url($playUrl, PHP_URL_SCHEME) === 'https') { ?>
    <dialog
        id="android-install-dialog"
        class="border rounded-3 bg-body text-body p-4 shadow"
        aria-labelledby="android-install-title"
    >
        <h2
            id="android-install-title"
            class="h5"
        >Installa il portale</h2>
        <div class="d-flex flex-wrap gap-2">
            <a  href="<?= htmlspecialchars($playUrl) ?>"
                class="btn btn-primary"
                title="Scarica l’app Android da Google Play"
            >Apri Google Play</a>
            <button
                type="button"
                class="btn btn-outline-primary"
                data-install-web
                title="Installa la versione web del portale"
                hidden
            >Installa app web</button>
            <button
                type="button"
                class="btn btn-outline-secondary"
                data-install-dismiss
                title="Chiudi la proposta di installazione"
            >Chiudi</button>
        </div>
    </dialog>
<?php } ?>
<div
    class="alert alert-info mb-0"
    role="status"
    data-pwa-update
    hidden
>
    È disponibile un aggiornamento. Salva il lavoro prima di ricaricare la pagina.
    <button
        type="button"
        class="btn btn-sm btn-outline-primary"
        data-pwa-reload
        title="Attiva l’aggiornamento e ricarica questa pagina"
    >Aggiorna ora</button>
</div>
