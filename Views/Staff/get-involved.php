<?php

use Amichiamoci\Models\{User, Edition};

assert(isset($user) && ($user instanceof User), 'var $user not valid');
assert(isset($user) && $user instanceof User, 'var $user not valid');

assert(isset($editions) && is_array($editions), 'var $editions not valid');
assert(isset($committees) && is_array($committees), 'var $committees not valid');
assert(isset($shirt_sizes) && is_array($shirt_sizes), 'var $shirt_sizes not valid');
assert(!isset($current_edition) || $current_edition instanceof Edition, 'var $current_edition not valid');
if (!$user->Admin) {
    assert(isset($current_edition), 'var $current_edition not valid');
}

?>

<h1>
    Partecipa all'edizione corrente di <?= htmlspecialchars(SITE_NAME) ?>
</h1>
<form method="post">
    <?php if ($user->Admin) { ?>
        <div class="form-floating mb-3">
            <select
                required
                class="form-control"
                id="edition"
                name="edition"
            >
                <option value="">Scegli un'edizione</option>
                <?php foreach ($editions as $edition) { ?>
                    <option
                        value="<?= $edition->Year ?>"
                        <?= (isset($current_edition) && $edition->Year === $current_edition->Year) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(string: $edition->Motto) ?>
                    </option>
                <?php } ?>
            </select>
            <label for="edition">Edizione</label>
            <div class="invalid-feedback">
                Per favore, scegli un'edizione
            </div>
        </div>
    <?php } else { ?>
        <input
            type="hidden"
            name="edition"
            required
            value="<?= $current_edition->Year ?>"
        >
    <?php } ?>
    
    <div class="form-floating mb-3">
        <select
            required
            class="form-control"
            id="t_shirt"
            name="t_shirt"
        >
            <option value="">Scegli una taglia</option>
            <?php foreach ($shirt_sizes as $shirt_size) { ?>
                <option
                    value="<?= htmlspecialchars(string: $shirt_size) ?>"
                    <?= $user->ShirtSize?->value === $shirt_size ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(string: $shirt_size) ?>
                </option>
            <?php } ?>
        </select>
        <label for="t_shirt">Maglia</label>
        <div class="invalid-feedback">
            Per favore, scegli una taglia
        </div>
    </div>

    <h3>
        Commissioni
    </h3>
    <ul class="list-group overflow-y-scroll mb-3"
        style="max-height: 300px;"
    >
        <?php foreach ($committees as $committee) { ?>
            <li class="list-group-item user-select-none">
                <div class="form-check">
                    <input
                        type="checkbox"
                        class="form-check-input"
                        name="roles[]"
                        id="role-<?= $committee->Id ?>"
                        value="<?= $committee->Id ?>"
                        <?= ($user->Admin && $committee->Name === 'App e sito') ||
                            $user->IsInCommittee(committee: $committee->Name) ?
                            'checked' : ''
                        ?>
                    >
                    <label
                        for="role-<?= $committee->Id ?>"
                        class="form-check-label"
                    >
                        <?= htmlspecialchars(string: $committee->Name) ?>
                    </label>
                </div>
            </li>
        <?php } ?>
    </ul>

    <div class="col-12 mt-2">
        <button
            class="btn btn-primary"
            type="submit"
            id="submit"
            title="Partecipa"
        >
            Partecipa
        </button>
    </div>
</form>