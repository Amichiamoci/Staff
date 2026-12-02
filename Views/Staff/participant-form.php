<?php

use Amichiamoci\Models\User;
use Amichiamoci\Models\Templates\Person;

assert(isset($editions) && is_array($editions), 'var $editions not valid');
assert(isset($adults) && is_array($adults), 'var $adults not valid');
assert(isset($user) && ($user instanceof User), 'var $user not valid');
assert(isset($P) && is_string($P), 'var $P not valid');

assert(isset($target) && ($target instanceof Person), 'var $target not valid');
assert(isset($shirt_sizes) && is_array($shirt_sizes), 'var $shirt_sizes not valid');
assert(isset($parishes) && is_array($parishes), 'var $parishes not valid');

if (empty($parish) && isset($user) && $user instanceof User)
    $parish = $user->Parish->Id;

if (empty($shirt_size))
    $shirt_size = 'L';

if (empty($guardian) && !empty($suggested_guardian))
    $guardian = $suggested_guardian;
?>
<h1>
    Iscrivi <?= htmlspecialchars(string: $target->Name . ' ' . $target->Surname) ?>
</h1>
<p>
    Iscrivi <?= htmlspecialchars(string: $target->Name) ?> ad <?= htmlspecialchars(SITE_NAME) ?> <?= $participant_year ?? (int)date('Y') ?>
</p>

<form
    method="post"
    enctype="multipart/form-data"
    action="<?= $P ?>/staff/iscrivi"
>
    <input
        type="hidden"
        name="id"
        required
        value="<?= $target->Id?>"
    >

    <?php if ($user->Admin && empty($participant_year)) { ?>
        <div class="form-floating mb-3">
            <select
                required
                class="form-control"
                id="edizione"
                name="edizione"
            >
                <?php foreach ($editions as $edition) { ?>
                    <option
                        value="<?= $edition->Year ?>"
                        <?= ($edition->Year === (int)date(format: 'Y')) ? 'selected' : ''?>
                    >
                        <?= $edition->Year ?>:
                        <?= htmlspecialchars(string: $edition->Motto) ?>
                    </option>
                <?php } ?>
            </select>
            <label for="edizione">Edizione</label>
            <div class="invalid-feedback">
                Per favore, scegli un'edizione
            </div>
        </div>
    <?php } ?>

    <div class="form-floating mb-3">
        <select
            required
            class="form-control"
            id="parrocchia"
            name="parrocchia"
        >
            <option value="">Scegli una parrocchia</option>
            <?php foreach ($parishes as $p) { ?>
                <option
                    value="<?= $p->Id ?>"
                    <?= ($p->Id === $parish) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(string: $p->Name) ?>
                </option>
            <?php } ?>
        </select>
        <label for="parrocchia">Parrocchia</label>
        <div class="invalid-feedback">
            Per favore, scegli una Parrocchia
        </div>
    </div>

    <div class="form-floating mb-3">
        <select
            required
            class="form-control"
            id="taglia"
            name="taglia"
        >
            <option value="">Scegli una taglia</option>
            <?php foreach ($shirt_sizes as $t) { ?>
                <option
                    value="<?= htmlspecialchars(string: $t) ?>"
                    <?= ($t === $shirt_size) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(string: $t) ?>
                </option>
            <?php } ?>
        </select>
        <label for="taglia">Taglia</label>
        <div class="invalid-feedback">
            Per favore, scegli una Taglia
        </div>
    </div>

    <?php if ($target->Age < 18) { ?>
        <div class="form-floating mb-3">
            <select
                <?php /*required*/ ?>
                class="form-control"
                id="tutore"
                name="tutore"
            >
                <option value="0">Scegli</option>
                <?php foreach ($adults as $a) { ?>
                    <option
                        value="<?= $a->Id ?>"
                        <?= (!empty($guardian) && $a->Id === $guardian) ? 'selected' : '' ?>
                    >
                        <strong>
                            <?= htmlspecialchars(string: $a->Surname) ?>
                        </strong>
                        <?= htmlspecialchars(string: $a->Name) ?>
                    </option>
                <?php } ?>
            </select>
            <label for="tutore">Genitore/Tutore</label>
            <div class="invalid-feedback">
                Per favore, indica un genitore o un tutore per <?= htmlspecialchars($target->Name) ?>
                (l'anagrafica del genitore/tutore deve essere già presente nel sistema)
            </div>
        </div>
    <?php } ?>

    <div class="form-floating mb-3">
        <input
            type="file"
            multiple
            class="form-control"
            id="certificato"
            name="certificato[]"
            accept=".jpg,.jpeg,.png,.webp,.pdf"
        >
        <label for="certificato">Certificato medico</label>
        <div class="invalid-feedback">
            Per favore, immetti una o più foto del certificato
        </div>
        <div class="form-text user-select-none ms-2">
            È possibile omettere adesso questo file, tuttavia l'iscrizione non sarà convalidata fino a che il
            certificato non sarà consegnato.
            <strong>Chi non è in regola col certificato non scende in campo</strong>.<br>
            È richiesto un certificato ALMENO di tipo non agonistico
        </div>
    </div>

    <?php if (!empty($participant_year)) { ?>
        <input
            type="hidden"
            name="participant_year"
            value="<?= $participant_year ?>"
        >
    <?php } ?>

    <div class="col-12 mt-2">
        <button
            class="btn btn-primary"
            type="submit"
            id="submit"
            title="Salva iscrizione"
        >
            <?php if (!empty($participant_year)) { ?>
                Aggiorna iscrizione
                <i class="bi bi-person-fill-up"></i>
            <?php } else { ?>
                Iscrivi
                <i class="bi bi-person-add"></i>
            <?php } ?>
        </button>
    </div>
</form>