<?php

assert(!isset($email) || is_string($email), 'var $email not valid');
assert(isset($admin) && is_bool($admin), 'var $admin not valid');
assert(isset($csrf_token) && is_string($csrf_token), 'var $csrf_token not valid');
assert(isset($people) && is_array($people), 'var $people not valid');
assert(isset($parishes) && is_array($parishes), 'var $parishes not valid');
assert(isset($person_id) && (is_int($person_id) || $person_id === null), 'var $person_id not valid');
assert(isset($parish_id) && (is_int($parish_id) || $parish_id === null), 'var $parish_id not valid');

?>

<h1>
    Crea nuovo utente
</h1>

<form method="post">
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
        >
        <label for="email">Email</label>
        <div class="invalid-feedback">
            Per favore, immetti un'email
        </div>
    </div>

    <div class="form-floating mb-3">
        <select id="person_id" name="person_id" class="form-select" required>
            <option value="">Scegli una persona</option>
            <?php foreach ($people as $person) { ?>
                <option value="<?= $person->Id ?>" <?= $person_id === $person->Id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($person->Name . ' ' . $person->Surname . ($person->Email ? ' · ' . $person->Email : '')) ?>
                </option>
            <?php } ?>
        </select>
        <label for="person_id">Persona</label>
    </div>
    <div class="form-floating mb-3">
        <select id="parish_id" name="parish_id" class="form-select" required>
            <option value="">Scegli una parrocchia</option>
            <?php foreach ($parishes as $parish) { ?>
                <option value="<?= $parish->Id ?>" <?= $parish_id === $parish->Id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($parish->Name) ?>
                </option>
            <?php } ?>
        </select>
        <label for="parish_id">Parrocchia</label>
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

    <div class="col-12 mt-2">
        <button
            class="btn btn-primary"
            type="submit"
            title="Crea"
        >
            Crea
        </button>
    </div>
</form>
