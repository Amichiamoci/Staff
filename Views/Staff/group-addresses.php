<?php

use Amichiamoci\Models\Edition;

assert(isset($P, $year, $editions, $contacts, $staff) && is_string($P) && is_int($year));
assert(is_array($editions) && is_array($contacts) && is_array($staff));
// Only administrators receive the participants' addresses.
assert(!isset($participants) || is_array($participants));

$lists = [
    'staff' => [
        'Staff',
        'Gli utenti attivi del portale che partecipano come staff a questa edizione.',
        $staff,
    ],
];
if (isset($participants)) {
    $lists['participants'] = [
        'Iscritti e tutori',
        'Chi fa parte dello staff è soltanto nell’elenco precedente.',
        $participants,
    ];
}

?>
<div class="input-group mb-2">
    <select
        id="anno-selector"
        class="form-control"
        aria-label="Anno dell’edizione"
    >
        <?php foreach ($editions as $e) {
            assert($e instanceof Edition);
        ?>
            <option
                value="<?= $e->Year ?>"
                <?= $e->Year === $year ? 'selected' : '' ?>
            >
                <?= $e->Year ?>
            </option>
        <?php } ?>
    </select>
</div>
<script>
    (() => {
        $('#anno-selector').one('change', function () {
            window.location.replace(`?year=${Number(this.value)}`);
        });
    })();
</script>

<h1>Indirizzi email <?= $year ?></h1>
<?php if (isset($participants)) { ?>
    <p>
        Per creare il gruppo Google, aggiungi lo staff come gestori e gli iscritti con i tutori come membri.
        Nelle impostazioni del gruppo, consenti solo ai gestori di vedere i membri e di pubblicare.
        Poi salva l’indirizzo del gruppo nella pagina delle
        <a  href="<?= $P ?>/staff/edizione"
            title="Imposta il gruppo Google dell’edizione"
        >edizioni</a>.
    </p>
<?php } ?>
<?php if ($contacts) { ?>
    <p>
        <a  href="#"
            role="button"
            class="btn btn-primary"
            download="amichiamoci-staff-<?= $year ?>.vcf"
            data-contacts="<?= htmlspecialchars(json_encode($contacts, JSON_THROW_ON_ERROR)) ?>"
            title="Scarica nome, cognome, data di nascita, telefono ed email dello staff <?= $year ?>"
        >
            <i  class="bi bi-person-vcard me-2"
                aria-hidden="true"
            ></i>
            Esporta i contatti dello staff
        </a>
    </p>
<?php } ?>
<?php foreach ($lists as $id => [$title, $help, $addresses]) { ?>
    <section class="card card-body mb-4">
        <h2 class="h4">
            <?= $title ?>
            <span class="badge text-bg-secondary"><?= count($addresses) ?></span>
        </h2>
        <p><?= $help ?></p>
        <div class="form-floating mb-3">
            <textarea
                class="form-control"
                id="<?= $id ?>"
                style="height: 10rem"
                placeholder="<?= $title ?>"
                readonly
            ><?= htmlspecialchars(implode(', ', $addresses)) ?></textarea>
            <label for="<?= $id ?>">Indirizzi separati da virgole</label>
        </div>
        <div>
            <button
                type="button"
                class="btn btn-primary"
                data-copy-from="#<?= $id ?>"
                data-copy-feedback="Indirizzi copiati"
                title="Copia l’elenco «<?= $title ?>» negli appunti"
                <?= $addresses ? '' : 'disabled' ?>
            >
                <i  class="bi bi-clipboard me-2"
                    aria-hidden="true"
                ></i>
                Copia
            </button>
            <span
                class="ms-2"
                role="status"
            ></span>
        </div>
    </section>
<?php } ?>
