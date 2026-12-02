<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($users) && is_array($users), 'var $users not valid');

?>

<h1>Utenti (<?= count($users) ?>)</h1>
<p class="d-flex flex-wrap gap-3">
    <a  href="<?= $P ?>/user/new"
        title="Crea un nuovo utente"
    >
        Nuovo utente
    </a>
    <a  href="<?= $P ?>/user/activity"
        title="Apri gli ultimi accessi di tutti gli utenti"
    >
        Ultimi accessi
    </a>
</p>

<?php if ($users === []) { ?>
    <p>Nessun utente disponibile.</p>
<?php } else { ?>
    <div
        class="table-responsive"
        tabindex="0"
        role="region"
        aria-label="Tabella degli utenti"
    >
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th scope="col">Utente</th>
                    <th scope="col">Persona</th>
                    <th scope="col">Parrocchia</th>
                    <th scope="col">Edizione corrente</th>
                    <th scope="col">Commissioni</th>
                    <th scope="col">Taglia maglietta</th>
                    <th scope="col">Ruolo</th>
                    <th scope="col">Stato</th>
                    <th scope="col">Ultima attività</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user_info) { ?>
                    <tr id="user-<?= $user_info->Id ?>">
                        <th scope="row">
                            <a  href="<?= $P ?>/user/view?id=<?= $user_info->Id ?>"
                                title="Apri la scheda utente e le azioni di gestione"
                            >
                                <?= htmlspecialchars($user_info->Name) ?>
                            </a>
                            <span class="text-body-secondary fw-normal">#<?= $user_info->Id ?></span>
                        </th>
                        <td><?= htmlspecialchars($user_info->Person->Name . ' ' . $user_info->Person->Surname) ?></td>
                        <td><?= htmlspecialchars($user_info->Parish->Name) ?></td>
                        <td><?= $user_info->IsEnrolled() ? 'Iscritto' : 'Non iscritto' ?></td>
                        <td><?= htmlspecialchars(implode(', ', $user_info->Committees) ?: '—') ?></td>
                        <td><?= htmlspecialchars($user_info->ShirtSize?->value ?? '—') ?></td>
                        <td><?= $user_info->Admin ? 'Amministratore' : 'Utente' ?></td>
                        <td><?= $user_info->IsBanned ? 'Bloccato' : 'Abilitato' ?></td>
                        <td class="text-nowrap">
                            <?= empty($user_info->LoginTime) ? 'Mai collegato' : htmlspecialchars($user_info->TimeLoggedMessage()) ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
