<?php

assert(isset($P) && is_string($P));
assert(isset($groups) && is_array($groups));
assert(isset($csrf_token) && is_string($csrf_token));
?>
<header class="bg-primary-subtle text-primary-emphasis rounded-4 p-4 mb-4">
    <h1 class="h2">Email condivise</h1>
    <p>Per ogni indirizzo scegli chi lo conserva. L’email verrà rimossa dalle altre anagrafiche del gruppo.</p>
    <a  href="<?= $P ?>/settings"
        class="btn btn-outline-primary"
        title="Torna alla configurazione generale"
    >
        Configurazione generale
    </a>
</header>
<?php if ($groups === []) { ?>
    <p class="alert alert-success">Nessun indirizzo email condiviso.</p>
<?php } ?>
<div class="row g-3">
    <?php foreach ($groups as $email => $people) {
        $count = count($people);
        $border = match (true) {
            $count >= 5 => ' border-danger border-2',
            $count >= 3 => ' border-warning border-2',
            default => '',
        };
    ?>
        <div class="col-12 col-lg-6">
            <form
                method="post"
                action="<?= $P ?>/duplicate_emails"
                class="card card-body shadow-sm<?= $border ?>"
            >
                <input
                    type="hidden"
                    name="email"
                    value="<?= htmlspecialchars((string)$email) ?>"
                >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrf_token) ?>"
                >
                <input
                    type="hidden"
                    name="members"
                    value="<?= htmlspecialchars(implode(',', array_column($people, 'id'))) ?>"
                >
                <fieldset class="mb-3">
                    <legend class="h5 text-break">
                        <?= htmlspecialchars((string)$email) ?>
                        <small class="text-body-secondary">(<?= $count ?> persone)</small>
                    </legend>
                    <?php foreach ($people as $person) {
                        $id = (int)$person['id'];
                    ?>
                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="radio"
                                name="keeper"
                                id="keeper-<?= $id ?>"
                                value="<?= $id ?>"
                                required
                            >
                            <label
                                class="form-check-label"
                                for="keeper-<?= $id ?>"
                            >
                                <?= htmlspecialchars($person['name'] . ' ' . $person['surname']) ?>
                                <small class="text-body-secondary">
                                    <?= htmlspecialchars($person['birth_date']) ?> · ID <?= $id ?>
                                </small>
                            </label>
                        </div>
                    <?php } ?>
                </fieldset>
                <button
                    class="btn btn-primary align-self-start"
                    type="submit"
                    title="Conserva l’indirizzo solo per la persona selezionata"
                >
                    Conferma scelta
                </button>
            </form>
        </div>
    <?php } ?>
</div>
