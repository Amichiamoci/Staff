<?php

use Amichiamoci\Models\User;

assert(isset($user) && $user instanceof User, 'var $user not valid');
assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($target) && $target instanceof User, 'var $target not valid');
assert(isset($activity) && is_array($activity), 'var $activity not valid');
assert(isset($parishes) && is_array($parishes), 'var $parishes not valid');

$is_owner = $user->Id === $target->Id;

?>

<h1><?= $is_owner ? 'Il mio profilo' : htmlspecialchars($target->Email) ?></h1>
<?php if ($user->Admin) { ?>
    <p class="d-flex flex-wrap gap-3">
        <a  href="<?= $P ?>/user/all"
            title="Apri la lista degli utenti"
        >
            Tutti gli utenti
        </a>
        <a  href="<?= $P ?>/user/activity"
            title="Apri gli ultimi accessi di tutti gli utenti"
        >
            Ultimi accessi
        </a>
    </p>
<?php } ?>

<div class="row g-3 mb-4">
    <section class="col-lg-6">
        <div class="border rounded h-100 p-3">
            <h2 class="h4">Dati utente</h2>
            <dl class="row mb-0">
                <dt class="col-sm-5">Email</dt>
                <dd class="col-sm-7 text-break"><?= htmlspecialchars($target->Email) ?></dd>
                <dt class="col-sm-5">Ruolo</dt>
                <dd class="col-sm-7"><?= $target->Admin ? 'Amministratore' : 'Utente' ?></dd>
                <dt class="col-sm-5">Stato utente</dt>
                <dd class="col-sm-7"><?= $target->IsBanned ? 'Bloccato' : 'Abilitato' ?></dd>
                <dt class="col-sm-5">ID utente</dt>
                <dd class="col-sm-7"><?= $target->Id ?></dd>
            </dl>
            <?php if ($is_owner) { ?>
                <?php assert(isset($csrf_token) && is_string($csrf_token), 'var $csrf_token not valid'); ?>
                <details class="mt-2">
                    <summary>Modifica password</summary>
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
                </details>
                <form
                    action="<?= $P ?>/user/logout"
                    method="post"
                    class="mt-3"
                >
                    <button
                        type="submit"
                        class="btn btn-outline-secondary"
                        title="Esci dal tuo profilo"
                    >
                        Esci
                    </button>
                </form>
            <?php } ?>
        </div>
    </section>

    <section class="col-lg-6">
        <div class="border rounded h-100 p-3">
            <h2 class="h4">Persona e parrocchia</h2>
            <dl class="row mb-3">
                <dt class="col-sm-5">Nome</dt>
                <dd class="col-sm-7"><?= htmlspecialchars($target->Person->Name . ' ' . $target->Person->Surname) ?></dd>
                <dt class="col-sm-5">Parrocchia</dt>
                <dd class="col-sm-7"><?= htmlspecialchars($target->Parish->Name) ?></dd>
                <dt class="col-sm-5">Commissioni (<?= date('Y') ?>)</dt>
                <dd class="col-sm-7"><?= htmlspecialchars(implode(', ', $target->Committees) ?: 'Nessuna') ?></dd>
                <?php if ($target->ShirtSize !== null) { ?>
                    <dt class="col-sm-5">Taglia maglietta (<?= date('Y') ?>)</dt>
                    <dd class="col-sm-7"><?= htmlspecialchars($target->ShirtSize->value) ?></dd>
                <?php } ?>
            </dl>
            <?php if ($is_owner) { ?>
                <form action="<?= $P ?>/user/update" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    <div class="form-floating mb-3">
                        <select id="parish_id" name="parish_id" class="form-select" required>
                            <?php foreach ($parishes as $parish) { ?>
                                <option value="<?= $parish->Id ?>" <?= $parish->Id === $target->Parish->Id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($parish->Name) ?>
                                </option>
                            <?php } ?>
                        </select>
                        <label for="parish_id">Parrocchia</label>
                    </div>
                    <button type="submit" class="btn btn-outline-primary" title="Salva la parrocchia">Salva la parrocchia</button>
                </form>
            <?php } ?>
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
