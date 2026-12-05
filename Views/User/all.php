<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($users) && is_array($users), 'var $users not valid');

?>

<header class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <h1 class="mb-0">
        Utenti
        <span class="badge text-bg-secondary"><?= count($users) ?></span>
    </h1>
    <div class="d-flex flex-wrap gap-2">
        <a  href="<?= $P ?>/user/new"
            class="btn btn-primary"
            title="Crea un nuovo utente"
        >
            <i  class="bi bi-person-plus me-1"
                aria-hidden="true"
            ></i>
            Nuovo utente
        </a>
        <a  href="<?= $P ?>/user/activity"
            class="btn btn-secondary"
            title="Apri gli ultimi accessi di tutti gli utenti"
        >
            <i  class="bi bi-clock-history me-1"
                aria-hidden="true"
            ></i>
            Ultimi accessi
        </a>
        <?php if ($users !== []) {
            $tableId = 'users';
            $sheetName = 'Utenti';
            require __DIR__ . '/ExportTable.php';
        } ?>
    </div>
</header>

<?php if ($users === []) { ?>
    <p>Nessun utente disponibile.</p>
<?php } else { ?>
    <div
        class="table-responsive border rounded-3"
        tabindex="0"
        role="region"
        aria-label="Tabella degli utenti"
    >
        <table
            id="users"
            class="table table-hover align-middle mb-0"
        >
            <thead class="table-dark">
                <tr>
                    <th scope="col">Utente</th>
                    <th scope="col">Parrocchia</th>
                    <th scope="col">Edizione corrente</th>
                    <th scope="col">Commissioni</th>
                    <th scope="col">Maglietta</th>
                    <th scope="col">Ruolo</th>
                    <th scope="col">Stato</th>
                    <th scope="col">Ultimo accesso</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user_info) { ?>
                    <tr id="user-<?= $user_info->Id ?>">
                        <th scope="row">
                            <span class="text-body-secondary fw-normal user-select-none">
                                #<?= $user_info->Id ?>
                            </span>
                            <a  href="<?= $P ?>/user/view?id=<?= $user_info->Id ?>"
                                title="<?= htmlspecialchars($user_info->Name) ?>"
                                class="<?= $user_info->IsBanned ? 'link-danger' : 'link-primary' ?><?= $user_info->Admin ? '' : ' text-decoration-none' ?>"
                            >
                                <?= htmlspecialchars($user_info->Person->Name . ' ' . $user_info->Person->Surname) ?>
                            </a>
                        </th>
                        <td>
                            <?= htmlspecialchars($user_info->Parish->Name) ?>
                        </td>
                        <td>
                            <?php if ($user_info->IsEnrolled()) { ?>
                                <span class="badge text-bg-success">Partecipante</span>
                            <?php } else { ?>
                                <span class="badge text-bg-secondary">Non partecipante</span>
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
                            <?= empty($user_info->LoginTime) ? 'Mai collegato' : date('d/m/Y H:i', $user_info->LoginTime) ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
