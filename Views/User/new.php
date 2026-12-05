<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(!isset($email) || is_string($email), 'var $email not valid');
assert(isset($admin) && is_bool($admin), 'var $admin not valid');
assert(isset($csrf_token) && is_string($csrf_token), 'var $csrf_token not valid');
assert(isset($people) && is_array($people), 'var $people not valid');
assert(isset($parishes) && is_array($parishes), 'var $parishes not valid');
$person_id ??= 0;
assert(is_int($person_id), 'var $person_id not valid');
$parish_id ??= 0;
assert(is_int($parish_id), 'var $parish_id not valid');

?>

<header class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <h1 class="mb-0">Nuovo utente</h1>
    <a  href="<?= $P ?>/user/all"
        class="btn btn-outline-secondary"
        title="Torna alla lista degli utenti"
    >

        <i  class="bi bi-people me-2"
            aria-hidden="true"
        ></i>
        Tutti gli utenti
    </a>
</header>

<form
    method="post"
    class="border rounded-3 bg-body p-3 p-md-4"
>
    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrf_token) ?>"
    >
    <div class="form-floating mb-3">
        <input
            required
            type="email"
            maxlength="64"
            class="form-control"
            id="email"
            name="email"
            placeholder="abc@site.tld"
            value="<?= empty($email) ? '' : htmlspecialchars(string: $email) ?>"
            list="email-suggestions"
        >
        <label for="email">Email</label>
        <div class="invalid-feedback">
            Per favore, immetti un'email
        </div>
        <datalist id="email-suggestions">
            <?php foreach ($people as $person) { ?>
                <?php if (!empty($person->Email)) { ?>
                    <option value="<?= htmlspecialchars($person->Email) ?>">
                        <?= htmlspecialchars($person->Name . ' ' . $person->Surname) ?>
                    </option>
                <?php } ?>
            <?php } ?>
        </datalist>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="form-floating">
                <select
                    id="person_id"
                    name="person_id"
                    class="form-select"
                    required
                >
                    <option value="">Scegli una persona</option>
                    <?php foreach ($people as $person) { ?>
                        <option
                            value="<?= $person->Id ?>"
                            <?= $person_id === $person->Id ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($person->Name . ' ' . $person->Surname . ($person->Email ? ' · ' . $person->Email : '')) ?>
                        </option>
                    <?php } ?>
                </select>
                <label for="person_id">Persona</label>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-floating">
                <select
                    id="parish_id"
                    name="parish_id"
                    class="form-select"
                    required
                >
                    <option value="">Scegli una parrocchia</option>
                    <?php foreach ($parishes as $parish) { ?>
                        <option
                            value="<?= $parish->Id ?>"
                            <?= $parish_id === $parish->Id ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($parish->Name) ?>
                        </option>
                    <?php } ?>
                </select>
                <label for="parish_id">Parrocchia</label>
            </div>
        </div>
    </div>
    <div class="form-check">
        <input
            class="form-check-input"
            type="checkbox"
            value="1"
            <?= $admin ? 'checked' : '' ?>
            id="admin"
            name="admin"
        >
        <label
            class="form-check-label"
            for="admin"
        >
            Utente amministratore
        </label>
    </div>

    <div class="border-top mt-4 pt-3">
        <button
            class="btn btn-primary"
            type="submit"
            title="Crea il nuovo utente"
        >
            Crea utente
        </button>
    </div>
</form>
