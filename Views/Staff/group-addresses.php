<?php

use Amichiamoci\Models\Edition;

assert(isset($P, $edition, $participants, $staff));
assert(is_string($P) && $edition instanceof Edition && is_array($participants) && is_array($staff));

$lists = [
    'participants' => [
        'Iscritti e tutori',
        'Aggiungili come membri.',
        $participants,
    ],
    'staff' => [
        'Staff',
        'Gli utenti attivi del portale che partecipano come staff a questa edizione. Aggiungili come gestori.',
        $staff,
    ],
];

?>
<h1>Indirizzi per il gruppo Google</h1>
<p>
    Edizione <?= $edition->Year ?>.
    Crea il gruppo, incolla i due elenchi e poi salva l’indirizzo del gruppo nella pagina delle
    <a  href="<?= $P ?>/staff/edizione"
        title="Imposta il gruppo Google dell’edizione"
    >edizioni</a>.
</p>
<p class="text-body-secondary">
    Ogni indirizzo compare una sola volta: chi fa parte dello staff è soltanto nel secondo elenco.
    Nelle impostazioni del gruppo, consenti solo ai gestori di vedere i membri e di pubblicare.
</p>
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
