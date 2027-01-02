<?php

use Amichiamoci\Models\InvitationSummary;

assert(isset($P) && is_string($P));
assert(isset($crons) && is_array($crons));
assert(isset($csrf_token) && is_string($csrf_token));
assert(isset($participants_enabled) && is_bool($participants_enabled));
assert(isset($teams_enabled) && is_bool($teams_enabled));
assert(isset($tournaments_enabled) && is_bool($tournaments_enabled));
assert(isset($capture_address) && is_string($capture_address));
assert(isset($calendar_configured) && is_bool($calendar_configured));
assert(isset($invitations) && $invitations instanceof InvitationSummary);
assert(isset($recaptcha_enabled) && is_bool($recaptcha_enabled));
assert(isset($api_enabled) && is_bool($api_enabled));
assert(isset($email_tracking_enabled) && is_bool($email_tracking_enabled));
assert(isset($session_cookie_secure) && is_bool($session_cookie_secure));
assert(isset($cron_enable_http) && is_bool($cron_enable_http));
assert(isset($match_invitations_enabled) && is_bool($match_invitations_enabled));
assert(isset($login_providers) && is_array($login_providers));
assert(isset($php_info) && is_string($php_info));

?>
<header class="bg-primary-subtle text-primary-emphasis rounded-4 p-4 mb-4">
    <div class="d-flex align-items-center gap-3">
        <span class="bg-body rounded-3 px-3 py-2 fs-4">
            <i
                class="bi bi-sliders"
                aria-hidden="true"
            ></i>
        </span>
        <h1 class="h2 mb-0">Configurazione generale</h1>
    </div>
</header>

<div class="row g-4 align-items-start">

    <section
        class="col-12 rounded-3 border mb-3"
        aria-labelledby="today-birthdays"
    >
        <div class="d-flex flex-wrap align-items-center gap-2 py-2">
            <h2
                id="today-birthdays"
                class="fs-6 d-flex align-items-center gap-2 mb-0"
            >
                <i  class="bi bi-alarm text-info-emphasis"
                    aria-hidden="true"
                ></i>
                CRON
            </h2>

            <?php if ($crons === []) { ?>
                <p class="small text-warning mb-0">Nessun CRON trovato.</p>
            <?php } else { ?>
                <ul class="list-unstyled d-flex flex-wrap align-items-center gap-2 mb-0">
                    <?php foreach ($crons as $cron) { ?>
                        <li class="small border rounded-pill px-2 text-break">
                            <?= htmlspecialchars($cron->Name) ?>: 
                            <?= $cron->LastRun->format('d/m/Y H:i:s') ?>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
    </section>

    <section class="col-12 col-lg-7">
        <form
            aria-label="Configurazione funzionalità"
            id="settings-form"
            class="card shadow-sm"
            method="post"
            action="<?= $P ?>/settings"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrf_token) ?>"
            >
            <fieldset class="card-body p-4 mt-2">
                <legend class="h5 float-none mb-2">Funzionalità</legend>
                <p class="text-body-secondary mb-3">
                    Con i relativi interruttori spenti, la gestione di iscrizioni, squadre e tornei è riservata agli amministratori.
                </p>
                <div class="list-group">
                    <?php foreach ([
                        'participants_enabled' => [
                            'Accetta nuove iscrizioni',
                            'Gli staffisti possono caricare i certificati per la propria parrocchia anche a iscrizioni chiuse.',
                            $participants_enabled,
                        ],
                        'teams_enabled' => [
                            'Consenti la creazione e la modifica delle squadre',
                            null,
                            $teams_enabled,
                        ],
                        'tournaments_enabled' => [
                            'Consenti la creazione e la modifica dei tornei',
                            'Gli staffisti possono anche aggiungere o rimuovere squadre e generare il calendario.',
                            $tournaments_enabled,
                        ],
                        'match_invitations_enabled' => [
                            'Invita i giocatori alle partite con Google Calendar',
                            'Gli inviti partono due giorni prima e seguono le modifiche al calendario. Da spento, quelli già inviati non vengono più aggiornati.',
                            $match_invitations_enabled,
                        ],
                        'cron_enable_http' => [
                            'Consenti esecuzione cron via HTTP',
                            'Consente di avviare script/cron.php tramite HTTP senza autenticazione.',
                            $cron_enable_http,
                        ],
                        'api_enabled' => [
                            'Abilita API',
                            'Attiva gli endpoint API e la gestione dei token.',
                            $api_enabled,
                        ],
                        'email_tracking_enabled' => [
                            'Rileva le aperture delle nuove email',
                            'Le email già inviate con il tracciamento continuano a registrare le aperture.',
                            $email_tracking_enabled,
                        ],
                    ] as $name => [$label, $description, $enabled]) { ?>
                        <div class="list-group-item px-3 py-0">
                            <div class="form-check form-switch mb-0">
                                <input
                                    class="form-check-input mt-3"
                                    type="checkbox"
                                    role="switch"
                                    id="<?= htmlspecialchars($name) ?>"
                                    name="<?= htmlspecialchars($name) ?>"
                                    value="1"
                                    <?php if ($description !== null) { ?>
                                        aria-describedby="<?= htmlspecialchars($name) ?>-description"
                                    <?php } ?>
                                    <?= $enabled ? 'checked' : '' ?>
                                >
                                <label
                                    class="form-check-label d-block fw-semibold py-3"
                                    for="<?= htmlspecialchars($name) ?>"
                                >
                                    <?= htmlspecialchars($label) ?>
                                </label>
                                <?php if ($description !== null) { ?>
                                    <p  class="small text-body-secondary mb-3"
                                        id="<?= htmlspecialchars($name) ?>-description"
                                    >
                                        <?= htmlspecialchars($description) ?>
                                    </p>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </fieldset>
            <p  class="px-4 pb-3 mb-0 small"
                id="settings-status"
                role="status"
                aria-live="polite"
            >Le modifiche vengono salvate automaticamente.</p>
        </form>
    </section>

    <div class="col-12 col-lg-5">
        <section class="card shadow-sm">
            <h2 class="card-header h5 bg-body-tertiary px-4 py-3">Strumenti di amministrazione</h2>
            <ul class="list-group list-group-flush">
                <?php foreach ([
                    ['/duplicate_emails', 'Email condivise', 'Gestisci gli indirizzi email condivisi', 'bi-envelope'],
                    ['/parrocchie', 'Parrocchie', 'Gestisci le parrocchie', 'bi-buildings'],
                    ['/commissioni', 'Commissioni', 'Gestisci le commissioni', 'bi-people'],
                    ['/file/list', 'Sorgenti file', 'Sfoglia le sorgenti file', 'bi-folder2-open'],
                    ...($api_enabled ? [['/api/admin', 'Token API', 'Gestisci i token API', 'bi-key']] : []),
                ] as [$path, $label, $title, $icon]) { ?>
                    <li class="list-group-item p-0">
                        <a  href="<?= $P ?><?= htmlspecialchars($path) ?>"
                            class="list-group-item-action d-flex align-items-center gap-3 text-decoration-none px-4 py-3"
                            title="<?= htmlspecialchars($title) ?>"
                        >
                            <i
                                class="bi <?= htmlspecialchars($icon) ?> text-primary"
                                aria-hidden="true"
                            ></i>
                            <span class="fw-semibold"><?= htmlspecialchars($label) ?></span>
                            <i
                                class="bi bi-chevron-right ms-auto text-body-secondary"
                                aria-hidden="true"
                            ></i>
                        </a>
                    </li>
                <?php } ?>
                <li class="list-group-item p-0">
                    <button
                        type="button"
                        class="list-group-item-action d-flex align-items-center gap-3 px-4 py-3 border-0 bg-transparent text-start"
                        id="open-php-info"
                        aria-haspopup="dialog"
                        title="Mostra le informazioni generali di PHP"
                    >
                        <i
                            class="bi bi-info-circle text-primary"
                            aria-hidden="true"
                        ></i>
                        <span class="fw-semibold">Informazioni PHP</span>
                    </button>
                </li>
            </ul>
        </section>
    </div>

    <div class="col-12 col-lg-7">

        <section class="card shadow-sm">
            <h2 class="card-header h5 bg-body-tertiary px-4 py-3">Stato del sistema</h2>
            <dl class="list-group list-group-flush mb-0">
                <div class="list-group-item px-4 py-3">
                    <dt>Indirizzo di prova per email e inviti automatici</dt>
                    <dd class="mb-0 mt-1 text-break">
                        <?php if ($capture_address !== '') { ?>
                            <?= htmlspecialchars($capture_address) ?>
                        <?php } else { ?>
                            <span class="badge rounded-pill text-bg-secondary">Non configurato</span>
                        <?php } ?>
                        <small class="d-block mt-1 text-body-secondary">
                            Se configurato, riceve al posto dei destinatari le email di compleanno e gli inviti a eventi e partite.
                        </small>
                    </dd>
                </div>
                <div class="list-group-item px-4 py-3 d-flex align-items-center justify-content-between gap-2">
                    <dt>reCAPTCHA</dt>
                    <dd class="mb-0">
                        <span class="badge rounded-pill <?= $recaptcha_enabled ? 'text-bg-success' : 'text-bg-secondary' ?>">
                            <?= $recaptcha_enabled ? 'Attivo' : 'Disattivato' ?>
                        </span>
                    </dd>
                </div>
                <div class="list-group-item px-4 py-3">
                    <dt>Reverse proxy HTTPS</dt>
                    <dd class="mb-0 mt-1">
                        <span class="badge rounded-pill <?= $session_cookie_secure ? 'text-bg-success' : 'text-bg-secondary' ?>">
                            <?= $session_cookie_secure ? 'Cookie sicuri forzati' : 'Cookie sicuri non forzati' ?>
                        </span>
                    </dd>
                </div>
            </dl>
        </section>
    </div>

    <div class="col-12 col-lg-5">
        <section class="card shadow-sm">
            <h2 class="card-header h5 bg-body-tertiary px-4 py-3">
                Provider di accesso abilitati
            </h2>
            <?php if ($login_providers === []) { ?>
                <p class="card-body mb-0 text-warning">
                    Nessun provider abilitato.
                </p>
            <?php } else { ?>
                <dl class="list-group list-group-flush mb-0">
                    <?php foreach ($login_providers as $name => $id) { ?>
                        <div class="list-group-item px-4 py-3">
                            <dt class="d-flex align-items-center gap-2"
                                title="Login con <?= htmlspecialchars($name) ?> abilitato"
                            >
                                <img
                                    src="<?= $P ?>/images/oidc/<?= rawurlencode(strtolower($name)) ?>.svg"
                                    width="16"
                                    height="16"
                                    alt="Logo <?= htmlspecialchars($name) ?>"
                                >
                                <?= htmlspecialchars($name) ?>
                            </dt>
                            <dd class="mb-0 text-break">
                                <code title="Client ID per <?= htmlspecialchars($name) ?>">
                                    <?= htmlspecialchars($id) ?>
                                </code>
                            </dd>
                        </div>
                    <?php } ?>
                </dl>
            <?php } ?>
        </section>
    </div>

    <div class="col-12">
        <section class="card shadow-sm">
            <h2 class="card-header h5 bg-body-tertiary px-4 py-3">Inviti di Google Calendar</h2>
            <dl class="row g-4 card-body px-4 mb-0">
                <div class="col-12 col-sm-6 col-lg-3">
                    <dt>Credenziali Google</dt>
                    <dd class="mb-0 mt-1">
                        <span class="badge rounded-pill <?= $calendar_configured ? 'text-bg-success' : 'text-bg-warning' ?>">
                            <?= $calendar_configured ? 'Configurate' : 'Non configurate' ?>
                        </span>
                        <?php if (!$calendar_configured) { ?>
                            <small class="d-block mt-1 text-body-secondary">Senza credenziali non parte nessun invito.</small>
                        <?php } ?>
                    </dd>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <dt>Gruppo Google <?= date('Y') ?></dt>
                    <dd class="mb-0 mt-1 text-break">
                        <?php if ($invitations->GoogleGroup !== null) { ?>
                            <?= htmlspecialchars($invitations->GoogleGroup) ?>
                        <?php } else { ?>
                            <span class="badge rounded-pill text-bg-warning">Non impostato</span>
                            <small class="d-block mt-1 text-body-secondary">
                                Serve per gli eventi: salvalo nella pagina delle
                                <a  href="<?= $P ?>/staff/edizione"
                                    title="Imposta il gruppo Google dell’edizione"
                                >edizioni</a>.
                            </small>
                        <?php } ?>
                    </dd>
                </div>
                <?php foreach ([
                    ['Eventi futuri', $invitations->InvitedEvents, $invitations->PendingEvents],
                    ['Partite future', $invitations->InvitedMatches, $invitations->PendingMatches],
                ] as [$label, $invited, $pending]) { ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <dt><?= $label ?></dt>
                        <dd class="mb-0 mt-1">
                            Inviti inviati: <?= $invited ?>
                            <br>
                            In attesa: <?= $pending ?>
                        </dd>
                    </div>
                <?php } ?>
            </dl>
            <p class="card-footer small text-body-secondary px-4 py-3 mb-0">
                Sono in attesa gli eventi e le partite che iniziano entro due giorni, da invitare alle prossime esecuzioni del cron.
                Se il numero non scende, controlla l’interruttore degli inviti alle partite e <code>data/log/cron.log</code>.
            </p>
        </section>
    </div>

</div>

<dialog
    class="bg-body text-body border rounded-3 shadow p-0"
    id="php-info-dialog"
    aria-labelledby="php-info-title"
>
    <header class="d-flex align-items-center justify-content-between gap-3 border-bottom px-4 py-3">
        <h1
            class="h5 mb-0"
            id="php-info-title"
        >
            Informazioni generali di PHP
        </h1>
        <form
            method="dialog"
            class="m-0"
        >
            <button
                type="submit"
                class="btn-close"
                aria-label="Chiudi"
                title="Chiudi le informazioni PHP"
                autofocus
            ></button>
        </form>
    </header>
    <?php if ($php_info !== '') { ?>
        <iframe
            class="d-block w-100 border-0"
            title="Output di phpinfo()"
            sandbox
            srcdoc="<?= htmlspecialchars(
                '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src data:">'
                . $php_info
            ) ?>"
        ></iframe>
    <?php } else { ?>
        <p class="m-0 p-4">phpinfo() non è disponibile su questo server.</p>
    <?php } ?>
</dialog>

<script>
    $(() => {
        const settingsForm = $('#settings-form');
        settingsForm.on('submit', (event) => event.preventDefault());
        settingsForm.find(':checkbox').on('change', function () {
            if (!settingsForm.valid()) return;
            const control = $(this);
            const enabled = control.prop('checked');
            control.prop('disabled', true);
            $('#settings-status').text('Salvataggio in corso…');
            $.ajax({
                url: settingsForm.attr('action'),
                method: 'POST',
                dataType: 'json',
                data: {
                    csrf_token: settingsForm.find('[name="csrf_token"]').val(),
                    name: control.attr('name'),
                    enabled: enabled ? '1' : '0',
                },
            }).done(() => {
                $('#settings-status').text('Modifica salvata.');
            }).fail(() => {
                control.prop('checked', !enabled);
                $('#settings-status').text('Salvataggio non riuscito. Riprova.');
            }).always(() => control.prop('disabled', false));
        });
    });
    $('#open-php-info').on('click', () => {
        $('#php-info-dialog')[0].showModal();
    });
</script>
