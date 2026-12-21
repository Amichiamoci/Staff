<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($users) && is_array($users), 'var $users not valid');

$route = 'all';
$heading = 'Utenti';
require __DIR__ . '/banner.php';

?>
<div class="d-flex flex-wrap align-items-center gap-3 mb-3">
    <p class="mb-0">
        Numero totale di utenti: <code><?= count($users) ?></code>
        <br />
    </p>

    <?php if ($users !== []) {
        $tableId = 'users';
        $sheetName = 'Utenti';
        require __DIR__ . '/ExportTable.php';
    } ?>
</div>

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
                            <?php require __DIR__ . '/AccountLink.php'; ?>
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
                        <td class="text-nowrap">
                            <?= empty($user_info->LoginTime) ? 'Mai collegato' : date('d/m/Y H:i', $user_info->LoginTime) ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
