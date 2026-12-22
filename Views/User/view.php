<?php

use Amichiamoci\Models\User;

assert(isset($user) && $user instanceof User, 'var $user not valid');
assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($target) && $target instanceof User, 'var $target not valid');
assert(isset($activity) && is_array($activity), 'var $activity not valid');
assert(isset($parishes) && is_array($parishes), 'var $parishes not valid');

$is_owner = $user->Id === $target->Id;

if ($user->Admin) {
    $route = 'all';
    require __DIR__ . '/banner.php';
} else { ?>
    <h1>Il mio profilo</h1>
<?php } ?>

<div class="row g-3 mb-4">
    <section class="col-lg-6">
        <div class="card shadow-sm<?= $is_owner ? ' h-100' : '' ?>">
            <header class="card-header d-flex flex-wrap align-items-center gap-2 py-3">
                <h2 class="h5 mb-0 text-break">
                    <i  class="bi bi-person-badge <?= $target->IsBanned ? 'text-danger' : 'text-success' ?> me-1"
                        role="img"
                        aria-label="<?= $target->IsBanned ? 'Account bloccato' : 'Account abilitato' ?>"
                    ></i>
                    <?= htmlspecialchars($target->Email) ?>
                </h2>
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2">
                    <i  class="bi bi-<?= $target->Admin ? 'shield-lock' : 'person' ?> me-1"
                        aria-hidden="true"
                    ></i>
                    <?= $target->Admin ? 'Amministratore' : 'Utente' ?>
                </span>
                <?php if ($is_owner) { ?>
                    <form
                        action="<?= $P ?>/user/logout"
                        method="post"
                        class="ms-auto"
                    >
                        <button
                            type="submit"
                            class="btn btn-sm btn-outline-secondary"
                            title="Esci dal tuo profilo"
                        >
                            <i  class="bi bi-box-arrow-right me-1"
                                aria-hidden="true"
                            ></i>
                            Esci
                        </button>
                    </form>
                <?php } ?>
            </header>
            <?php if ($is_owner) { ?>
                <?php assert(isset($csrf_token) && is_string($csrf_token), 'var $csrf_token not valid'); ?>
                <div class="card-body">
                    <h3 class="h6">
                        <i  class="bi bi-key me-1"
                            aria-hidden="true"
                        ></i>
                        Modifica password
                    </h3>
                    <form
                        method="post"
                        action="<?= $P ?>/user/update"
                        class="mt-3"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($csrf_token) ?>"
                        >
                        <div class="form-floating mb-3">
                            <input
                                type="password"
                                class="form-control"
                                id="current_password"
                                placeholder="Password attuale"
                                name="current_password"
                                autocomplete="current-password"
                                required
                            >
                            <label for="current_password">Password attuale</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input
                                type="password"
                                class="form-control"
                                id="new_password"
                                placeholder="Nuova password (facoltativa)"
                                name="new_password"
                                autocomplete="new-password"
                                minlength="6"
                            >
                            <label for="new_password">Nuova password (facoltativa)</label>
                        </div>
                        <button
                            type="submit"
                            class="btn btn-primary"
                            title="Salva le modifiche al tuo profilo"
                        >
                            Salva modifiche
                        </button>
                    </form>
                </div>
            <?php } ?>
        </div>
    </section>

    <section class="col-lg-6">
        <div class="card shadow-sm h-100">
            <h2 class="card-header h5 d-flex align-items-center gap-2 py-3">
                <i  class="bi bi-people text-info-emphasis"
                    aria-hidden="true"
                ></i>
                <span class="text-break"><?= htmlspecialchars($target->Person->Name . ' ' . $target->Person->Surname) ?></span>
            </h2>
            <div class="card-body">
                <?php if ($is_owner) { ?>
                    <div class="form-floating">
                        <select
                            id="parish_id"
                            class="form-select"
                            data-saved="<?= $target->Parish->Id ?>"
                            data-url="<?= $P ?>/user/update"
                            data-csrf="<?= htmlspecialchars($csrf_token) ?>"
                            aria-describedby="parish-status"
                        >
                            <?php foreach ($parishes as $parish) { ?>
                                <option
                                    value="<?= $parish->Id ?>"
                                    <?= $parish->Id === $target->Parish->Id ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($parish->Name) ?>
                                </option>
                            <?php } ?>
                        </select>
                        <label for="parish_id">Parrocchia</label>
                    </div>
                    <p  id="parish-status"
                        class="form-text"
                        role="status"
                    >Le modifiche vengono salvate automaticamente.</p>
                    <script>
                        $('#parish_id').on('change', function () {
                            const $select = $(this);
                            const $status = $('#parish-status');
                            const parish = $select.val();
                            $select.prop('disabled', true);
                            $status.removeClass('text-success text-danger').text('Salvataggio in corso…');
                            $.post($select.attr('data-url'), {
                                parish_id: parish,
                                csrf_token: $select.attr('data-csrf')
                            }, null, 'json').done(function (result) {
                                $select.val(result.parish_id).data('saved', result.parish_id);
                                $status.addClass('text-success').text('Parrocchia aggiornata.');
                            }).fail(function () {
                                $select.val($select.data('saved'));
                                $status.addClass('text-danger').text('Salvataggio non confermato. Riprova o ricarica la pagina.');
                            }).always(function () {
                                $select.prop('disabled', false);
                            });
                        });
                    </script>
                <?php } else { ?>
                    <p class="text-break">
                        <i  class="bi bi-geo-alt text-body-secondary me-1"
                            aria-hidden="true"
                        ></i>
                        <span class="visually-hidden">Parrocchia</span>
                        <?= htmlspecialchars($target->Parish->Name) ?>
                    </p>
                <?php } ?>
                <dl class="mb-0">
                    <dt class="small text-body-secondary mb-2">
                        <i  class="bi bi-collection me-1"
                            aria-hidden="true"
                        ></i>
                        Commissioni · <?= date('Y') ?>
                    </dt>
                    <dd class="d-flex flex-wrap gap-2 mb-0">
                        <?php if (!$target->Committees) { ?>
                            <span class="text-body-secondary">Nessuna</span>
                        <?php } ?>
                        <?php foreach ($target->Committees as $committee) { ?>
                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis text-wrap text-break">
                                <?= htmlspecialchars($committee) ?>
                            </span>
                        <?php } ?>
                    </dd>
                    <?php if ($target->ShirtSize !== null) { ?>
                        <dt class="small text-body-secondary mt-3 mb-2">
                            <i  class="bi bi-person-standing me-1"
                                aria-hidden="true"
                            ></i>
                            Taglia maglietta · <?= date('Y') ?>
                        </dt>
                        <dd class="mb-0">
                            <span class="badge rounded-pill text-bg-secondary"><?= htmlspecialchars($target->ShirtSize->value) ?></span>
                        </dd>
                    <?php } ?>
                </dl>
            </div>
        </div>
    </section>
</div>

<?php if ($user->Admin && !$is_owner) { ?>
    <?php require __DIR__ . '/Manage.php'; ?>
<?php } ?>

<section>
    <h2 class="h4">Storico accessi</h2>
    <?php
    $show_accounts = false;
    require __DIR__ . '/LoginRender.php';
    ?>
</section>
