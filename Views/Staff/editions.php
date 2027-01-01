<?php

use Amichiamoci\Models\{Edition, User};

assert(isset($user) && ($user instanceof User), 'var $user not valid');
assert(isset($editions) && is_array($editions), 'var $editions not valid');
assert(isset($P, $csrf_token) && is_string($P) && is_string($csrf_token));

$details = [];
foreach ($editions as $edition) {
    $details[$edition->Year] = [
        'motto' => $edition->Motto ?? '',
        'google_group' => $edition->GoogleGroup ?? '',
    ];
}

?>
<h1>
    Edizioni di <?= htmlspecialchars(SITE_NAME) ?>
</h1>
<ul class="listgroup-flush">
    <?php foreach ($editions as $e) {
        if (!($e instanceof Edition))
            continue;
    ?>
        <li class="list-group-item">
            <strong><?= $e->Year ?></strong>
            "<span class="font-italic">
                <?= htmlspecialchars(string: $e->Motto ?? '') ?>
            </span>"
            <?php if ($user->Admin) { ?>
                <a  class="ms-2"
                    href="<?= $P ?>/staff/group_addresses?year=<?= $e->Year ?>"
                    title="Copia gli indirizzi da aggiungere al gruppo Google dell’edizione <?= $e->Year ?>"
                >Indirizzi per il gruppo Google</a>
                <?php if ($e->GoogleGroup !== null) { ?>
                    <small class="d-block text-body-secondary text-break">
                        Gruppo: <?= htmlspecialchars($e->GoogleGroup) ?>
                    </small>
                <?php } ?>
            <?php } ?>
        </li>
    <?php } ?>
</ul>
<?php if ($user->Admin) { ?>
    <hr>
    <p>
        Aggiungi una nuova edizione o modifica una esistente
    </p>

    <form
        method="post"
        id="edition-form"
        data-editions="<?= htmlspecialchars(json_encode($details, JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT)) ?>"
    >
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrf_token) ?>"
        >

        <div class="form-floating mb-3">
            <select
                required
                class="form-control"
                id="anno"
                name="anno"
            >
                <option value="">Scegli un anno</option>
                <?php
                    $current_year = (int)date(format: "Y");
                    $years = [
                        $current_year - 2, $current_year - 1, $current_year, $current_year + 1, $current_year + 2
                    ];
                    foreach ($years as $year) {
                ?>
                    <option value="<?= $year ?>"><?= $year ?></option>
                <?php } ?>
            </select>
            <label for="anno">Anno</label>
            <div class="invalid-feedback">
                Per favore, indica un anno tra i proposti
            </div>
        </div>

        <div class="form-floating mb-3">
            <input
                type="text"
                required
                class="form-control"
                id="motto"
                name="motto"
                size="35"
                maxlength="256"
            >
            <label for="motto">Motto</label>
            <div class="invalid-feedback">
                Per favore, scrivi un motto di massimo 256 caratteri
            </div>
        </div>

        <div class="form-floating mb-3">
            <input
                type="email"
                class="form-control"
                id="google-group"
                name="google_group"
                maxlength="254"
                placeholder="amichiamoci@googlegroups.com"
                aria-describedby="google-group-help"
            >
            <label for="google-group">Indirizzo del gruppo Google (facoltativo)</label>
            <div
                class="form-text"
                id="google-group-help"
            >
                Quando è impostato, il portale invita il gruppo a ogni evento nei due giorni che lo precedono.
            </div>
        </div>

        <div class="col-12 mt-2">
            <button
                class="btn btn-primary"
                type="submit"
                id="submit"
                title="Invia"
            >
                Invia
            </button>
        </div>
    </form>
    <script>
        (() => {
            const $form = $('#edition-form');
            const editions = $form.data('editions');
            // Saving overwrites both fields, so show the current values of an existing edition.
            $('#anno').on('change', function () {
                const edition = editions[this.value] ?? {};
                $('#motto').val(edition.motto ?? '');
                $('#google-group').val(edition.google_group ?? '');
            });
        })();
    </script>
<?php } ?>
