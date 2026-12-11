<?php
use Amichiamoci\Models\Field;

assert(isset($P) && is_string($P));
assert(isset($csrf_token) && is_string($csrf_token));
assert(!isset($field) || ($field instanceof Field));
?>

<h1><?= !isset($field) ? 'Nuovo campo' : 'Modifica campo' ?></h1>

<form
    id="campo-form"
    action="<?= $P ?>/sport/campo_edit"
    method="post"
>
    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrf_token) ?>"
    >
    <?php if (isset($field)) { ?>
        <input
            type="hidden"
            name="id"
            value="<?= $field->Id ?>"
        >
    <?php } ?>
    <div class="form-floating mb-3">
        <input
            type="text"
            id="campo-nome"
            name="nome"
            class="form-control"
            placeholder="Nome"
            value="<?= htmlspecialchars($field->Name ?? '') ?>"
            maxlength="128"
            required
        >
        <label for="campo-nome">Nome</label>
    </div>
    <div class="form-floating mb-3">
        <input
            type="text"
            id="campo-indirizzo"
            name="indirizzo"
            class="form-control"
            placeholder="Indirizzo"
            value="<?= htmlspecialchars($field->Address ?? '') ?>"
            autocomplete="street-address"
            maxlength="256"
            required
        >
        <label for="campo-indirizzo">Indirizzo</label>
    </div>
    <div class="form-floating mb-3">
        <input
            type="number"
            id="campo-tariffa"
            name="hourly_cost"
            class="form-control"
            placeholder="Tariffa oraria"
            value="<?= htmlspecialchars($field->hourly_cost ?? '') ?>"
            min="0"
            max="9999999.99"
            step="0.01"
        >
        <label for="campo-tariffa">Tariffa oraria (€)</label>
    </div>
    <fieldset>
        <legend>Posizione</legend>
        <p id="campo-coordinate-help">
            Inserisci entrambe le coordinate oppure lascia entrambi i campi vuoti.
        </p>
        <div class="row g-3 mb-3">
            <?php foreach ([
                'latitudine' => ['Latitudine', 90, $field->Latitude ?? null],
                'longitudine' => ['Longitudine', 180, $field->Longitude ?? null],
            ] as $name => [$label, $limit, $value]) { ?>
                <div class="col-sm-6">
                    <div class="form-floating">
                        <input
                            type="number"
                            id="campo-<?= $name ?>"
                            name="<?= $name ?>"
                            class="form-control"
                            placeholder="<?= $label ?>"
                            value="<?= htmlspecialchars((string)$value) ?>"
                            min="<?= -$limit ?>"
                            max="<?= $limit ?>"
                            step="any"
                            aria-describedby="campo-coordinate-help"
                        >
                        <label for="campo-<?= $name ?>"><?= $label ?></label>
                    </div>
                </div>
            <?php } ?>
        </div>
        <?php require __DIR__ . '/fields-map.php'; ?>
    </fieldset>
    <button
        type="submit"
        class="btn btn-primary"
        title="Salva il campo sportivo"
    >
        Salva
    </button>
    <a  href="<?= $P ?>/sport/campi"
        class="btn btn-outline-secondary"
        title="Torna all’elenco dei campi"
    >
        Annulla
    </a>
</form>
