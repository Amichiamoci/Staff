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
                    <th scope="col">Parrocchia</th>
                    <th scope="col">Edizione corrente</th>
                    <th scope="col">Commissioni</th>
                    <th scope="col">Maglietta</th>
                    <th scope="col">Ruolo</th>
                    <th scope="col">Stato</th>
                    <th scope="col">Ultima attività</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user_info) { 
                    $link_class = 
                    'link-underline' . 
                        ($user_info->Admin ? '' : ' link-underline-opacity-0') . 
                        ($user_info->IsBanned ? ' text-danger' : '');    
                ?>
                    <tr id="user-<?= $user_info->Id ?>">
                        <th scope="row">
                            <span class="text-body-secondary fw-normal user-select-none">
                                #<?= $user_info->Id ?>
                            </span>
                            <a  href="<?= $P ?>/user/view?id=<?= $user_info->Id ?>"
                                title="<?= htmlspecialchars($user_info->Name) ?>"
                                class="<?= $link_class ?>"
                            >
                                <?= htmlspecialchars($user_info->Person->Name . ' ' . $user_info->Person->Surname) ?>
                            </a>
                        </th>
                        <td>
                            <?= htmlspecialchars($user_info->Parish->Name) ?>
                        </td>
                        <td>
                            <?php if ($user_info->IsEnrolled()) { ?>
                                <span class="text-success">Partecipante</span>
                            <?php } else { ?>
                                <span class="text-warning fw-semibold">Non partecipante</span>
                            <?php } ?>
                        </td>
                        <td><?= htmlspecialchars(implode(', ', $user_info->Committees) ?: '—') ?></td>
                        <td><?= htmlspecialchars($user_info->ShirtSize?->value ?? '—') ?></td>
                        <td>
                            <?php if ($user_info->Admin) { ?>
                                <span class="fw-semibold">
                                    <i class="bi bi-person-gear text-info" aria-hidden="true"></i>
                                    Amministratore
                                </span>
                            <?php } else { ?>
                                <span>
                                    <i class="bi bi-person text-secondary" aria-hidden="true"></i>
                                    Staff
                                </span>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ($user_info->IsBanned) { ?>
                                <span class="fw-semibold">
                                    <i class="bi bi-person-fill-slash text-danger" aria-hidden="true"></i>
                                    Bloccato
                                </span>
                            <?php } else { ?>
                                <i class="bi bi-person-check-fill text-success" aria-hidden="true"></i>
                                <span>Abilitato</span>
                            <?php } ?>
                        </td>
                        <td class="text-nowrap">
                            <?= empty($user_info->LoginTime) ? 'Mai collegato' : htmlspecialchars($user_info->TimeLoggedMessage()) ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
