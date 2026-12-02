<?php
use Amichiamoci\Models\TournamentType;

assert(isset($tournament_csrf_token) && is_string($tournament_csrf_token));
assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($editions) && is_array($editions), 'var $editions not valid');
assert(isset($sport) && is_array($sport), 'var $sport not valid');
assert(isset($tournament_types) && is_array($tournament_types), 'var $tournament_types not valid');
?>

<h1>
    Crea nuovo torneo
</h1>

<form
    action="<?= $P ?>/sport/tournament_create"
    method="post"
>
    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($tournament_csrf_token) ?>"
    >
    <div class="form-floating mb-3">
        <select
            name="edition"
            id="edition"
            class="form-control"
            required
        >
            <?php foreach ($editions as $edition) { ?>
                <option value="<?= $edition->Year ?>">
                    <?= $edition->Year ?>
                </option>
            <?php } ?>
        </select>
        <label for="edition">Edizione</label>
        <div class="invalid-feedback">
            Per favore, seleziona un'edizione
        </div>
    </div>

    <div class="form-floating mb-3">
        <select
            name="sport"
            id="sport"
            class="form-control"
            required
        >
            <option value="">Scegli</option>
            <?php foreach ($sport as $s) { ?>
                <option value="<?= $s->Id ?>">
                    <?= htmlspecialchars(string: $s->Name) ?>
                </option>
            <?php } ?>
        </select>
        <label for="sport">Sport</label>
        <div class="invalid-feedback">
            Per favore, seleziona uno sport
        </div>
    </div>

    <div class="form-floating mb-3">
        <select
            name="type"
            id="type"
            class="form-control"
            required
        >
            <?php foreach ($tournament_types as $type) { ?>
                <option
                    value="<?= $type->Id ?>"
                    <?=($type->Id === TournamentType::$RoundRobin) ? 'selected' : ''?>
                >
                    <?= htmlspecialchars(string: $type->Name) ?>
                </option>
            <?php } ?>
        </select>
        <label for="type">Tipologia</label>
        <div class="invalid-feedback">
            Per favore, seleziona una tipologia
        </div>
    </div>

    <div class="form-floating mb-3">
        <input
            type="text"
            name="name"
            id="name"
            class="form-control"
            required
            maxlength="128"
        >
        <label for="name">Nome</label>
        <div class="invalid-feedback">
            Per favore, indica un nome
        </div>
    </div>

    <button
        type="submit"
        class="btn btn-primary"
        title="Crea"
    >
        Crea
    </button>
</form>