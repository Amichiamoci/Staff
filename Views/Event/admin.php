<?php

assert(isset($P) && is_string($P));
assert(isset($events, $catalog, $parishes, $csrf));
assert(is_array($events) && is_array($catalog) && is_array($parishes) && is_string($csrf));

?>
<h1>Programma eventi</h1>
<ul class="list-group mb-4">
    <?php foreach ($events as $entry) { ?>
        <li class="list-group-item d-flex justify-content-between align-items-center">
            <a  href="<?= $P ?>/events/details?id=<?= $entry['id'] ?>"
                title="Apri la pagina dell’evento"
            ><?= htmlspecialchars($entry['name']) ?></a>
            <form method="post">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrf) ?>"
                >
                <button
                    class="btn btn-outline-danger btn-sm"
                    name="withdraw"
                    value="<?= $entry['id'] ?>"
                    title="Rimuovi l’evento dal programma di questa edizione"
                >Rimuovi</button>
            </form>
        </li>
    <?php } ?>
</ul>
<h2>Aggiungi al programma</h2>
<form method="post">
    <div class="form-floating mb-3">
        <input
            class="form-control"
            id="event-name"
            name="name"
            list="catalog"
            placeholder="Nome"
            maxlength="256"
            required
        >
        <label for="event-name">Nome evento (esistente o nuovo)</label>
        <datalist id="catalog">
            <?php foreach ($catalog as $item) { ?>
                <option value="<?= htmlspecialchars($item->Name) ?>"></option>
            <?php } ?>
        </datalist>
    </div>
    <?php require __DIR__ . '/schedule.php'; ?>
    <button
        class="btn btn-primary"
        title="Aggiungi l’evento all’edizione corrente"
    >Aggiungi evento</button>
</form>
