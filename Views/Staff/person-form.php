<?php

use Amichiamoci\Models\Person;
use Amichiamoci\Utils\Link;

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($document_types) && is_array($document_types), 'var $document_types not valid');
assert(isset($csrf_token) && is_string($csrf_token), 'var $csrf_token not valid');
assert(!isset($email) || is_string($email), 'var $email not valid');

$is_editing = isset($person) && ($person instanceof Person);

if ($is_editing) {
?>
    <h1>
        Modifica dati
    </h1>
    <h4 class="user-select-none">
        Aggiorna le generalità di <?= htmlspecialchars(string: $person->Name) ?>
    </h4>
<?php } else { ?>
    <h1>
        Aggiungi persona
    </h1>
<?php } ?>

<form
    method="post"
    id="anagrafica-form"
    enctype="multipart/form-data"
    action="<?= $P ?>/staff/new_anagrafica"
>

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

    <?php if ($is_editing) { ?>
        <input
            type="hidden"
            name="id"
            required
            value="<?= $person->Id?> "
        >
    <?php } ?>

    <div class="form-floating mb-3">
        <input
            required
            type="text"
            class="form-control"
            id="nome"
            name="nome"
            value="<?= $is_editing ? htmlspecialchars(string: $person->Name) : '' ?>"
        >
        <label for="nome">Nome</label>
        <div class="invalid-feedback">
            Per favore, immetti un nome
        </div>
    </div>
    <div class="form-floating mb-3">
        <input
            required
            type="text"
            class="form-control"
            id="cognome"
            name="cognome"
            value="<?= $is_editing ? htmlspecialchars(string: $person->Surname) : '' ?>"
        >
        <label for="cognome">Cognome</label>
        <div class="invalid-feedback">
            Per favore, immetti un cognome
        </div>
    </div>
    <div class="form-floating mb-3">
        <input
            required
            type="text"
            class="form-control"
            id="cf"
            name="cf"
            pattern="[A-Za-z]{6}[0-9]{2}[ABCDEHLMPRSTabcdehlmprst]{1}[0-9]{2}[A-Za-z]{1}[0-9LMNPQRSTUVlmnpqrstuv]{3}[A-Za-z]{1}"
            value="<?= $is_editing ? htmlspecialchars(string: $person->TaxCode) : '' ?>"
        >
        <label for="cf">Codice Fiscale</label>
        <div class="invalid-feedback">
            Per favore, immetti un codice fiscale
        </div>
    </div>

    <div
        class="alert alert-warning d-none"
        role="alert"
    >
        <strong class="user-select-none">
            <i class="bi bi-exclamation-triangle"></i>
        </strong>
        <p id="error-body"></p>
    </div>

    <div class="form-floating mb-3">
        <input
            required
            type="date"
            class="form-control"
            id="compleanno"
            name="compleanno"
            value="<?= $is_editing ? htmlspecialchars(string: $person->AmericanBirthDay()) : '' ?>"
            max="<?= date(format: "Y-m-d") ?>"
        >
        <label for="compleanno">Data di nascita</label>
        <div class="invalid-feedback">
            Per favore, immetti una data di nascita
        </div>
    </div>
    <div class="form-floating mb-3">
        <input
            required
            type="text"
            class="form-control"
            id="provenienza"
            name="provenienza"
            value="<?= $is_editing ? htmlspecialchars(string: $person->BirthPlace) : '' ?>"
        >
        <label for="provenienza">Luogo di nascita</label>
        <div class="invalid-feedback">
            Per favore, immetti un luogo di nascita
        </div>
    </div>
    <div class="form-floating mb-3">
        <input
            required
            type="email"
            class="form-control"
            id="email"
            name="email"
            value="<?= ($is_editing && !empty($person->Email)) ? htmlspecialchars(string: $person->Email) : '' ?>"
        >
        <label for="email">Email</label>
        <div class="invalid-feedback">
            Per favore, immetti un'email
        </div>
    </div>
    <div class="form-floating mb-3">
        <input
            type="tel"
            class="form-control"
            id="telefono"
            name="telefono"
            value="<?= ($is_editing && !empty($person->Phone)) ? htmlspecialchars(string: $person->Phone) : '' ?>"
        >
        <label for="telefono">Numero di telefono <small>(facoltativo)</small></label>
        <div class="invalid-feedback">
            Per favore, immetti un numero di telefono
        </div>
    </div>
    <div class="form-floating mb-3">
        <select
            required
            class="form-control"
            id="doc_type"
            name="doc_type"
        >
            <?php foreach ($document_types as $type) { ?>
                <option
                    value="<?= $type->Id ?>"
                    <?= (($is_editing && $person->DocumentType === $type->Id) || $type->Id === 1) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(string: $type->Name) ?>
                </option>
            <?php } ?>
        </select>
        <label for="doc_type">Tipo documento</label>
        <div class="invalid-feedback">
            Per favore, scegli un tipo di documento
        </div>
    </div>
    <div class="form-floating mb-3">
        <input
            required
            type="date"
            class="form-control"
            id="doc_expires"
            name="doc_expires"
            value="<?= $is_editing ? htmlspecialchars(string: $person->DocumentExpiry) : '' ?>"
            <?= (!$is_editing) ? 'min="' . date(format: "Y-m-d") . '"' : '' ?>
        >
        <label for="doc_expires">Scadenza Documento</label>
        <div class="invalid-feedback">
            Per favore, immetti la scadenza del documento
        </div>
    </div>
    <div class="form-floating mb-3">
        <input
            <?= (!$is_editing) ? 'required' : '' ?>
            type="file"
            multiple
            class="form-control"
            id="doc"
            name="doc[]"
            accept=".jpg,.jpeg,.png,.webp,.pdf"
        >
        <label for="doc">Documento</label>
        <div class="invalid-feedback">
            Per favore, immetti una o più foto del documento
        </div>
        <div class="form-text user-select-none ms-2">
            Allegare foto sia del fronte che del retro del documento. Possibilmente in un unico file
        </div>
    </div>

    <div class="col-12 mt-2">
        <button
            class="btn btn-primary"
            type="submit"
            id="submit"
            title="Salva anagrafica"
        >
            <?php if ($is_editing) { ?>
                Modifica
                <i class="bi bi-pencil"></i>
            <?php } else { ?>
                Aggiungi
                <i class="bi bi-person-add"></i>
            <?php } ?>
        </button>
    </div>
</form>

<script
    src="<?= $P ?>/js/codicefiscale.js"
    defer
></script>
<script
    src="<?= $P ?>/js/anagrafica.js?v=<?= Link::AssetVersion() ?>"
    defer
></script>
