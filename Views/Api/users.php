<?php

assert(isset($P, $title, $users) && is_string($P) && is_string($title) && is_array($users));
assert(!isset($email) || is_string($email));

require __DIR__ . '/banner.php';

?>

<?php if (!$users) { ?>
    <p>Nessun risultato.</p>
<?php } else { ?>
    <div
        class="table-responsive"
        role="region"
        tabindex="0"
        aria-label="<?= htmlspecialchars($title) ?>"
    >
        <table class="table table-striped align-middle">
            <?php if (isset($email)) { ?>
                <thead>
                    <tr>
                        <th scope="col">Operazione</th>
                        <th scope="col">ID app</th>
                        <th scope="col">Emissione</th>
                        <th scope="col">Scadenza</th>
                        <th scope="col">Stato</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $link) { ?>
                        <tr>
                            <td><?= $link['purpose'] === 'register' ? 'Registrazione' : 'Recupero' ?></td>
                            <td><?= (int)$link['token_id'] ?></td>
                            <td><?= (new DateTimeImmutable($link['issued_at']))->format('d/m/Y H:i:s') ?></td>
                            <td><?= (new DateTimeImmutable($link['expires_at']))->format('d/m/Y H:i:s') ?></td>
                            <td>
                                <?php if ($link['used_at']) { ?>
                                    Usato il <?= (new DateTimeImmutable($link['used_at']))->format('d/m/Y H:i:s') ?>
                                <?php } elseif ($link['revoked_at']) { ?>
                                    Revocato il <?= (new DateTimeImmutable($link['revoked_at']))->format('d/m/Y H:i:s') ?>
                                <?php } else { ?>
                                    <?= $link['expired'] ? 'Scaduto' : 'Attivo' ?>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            <?php } else { ?>
                <thead>
                    <tr>
                        <th scope="col">Email</th>
                        <th scope="col">Verifica</th>
                        <th scope="col">Cronologia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $account) { ?>
                        <tr>
                            <td><?= htmlspecialchars($account['email']) ?></td>
                            <td><?= $account['email_verified'] ? 'Verificata' : 'In attesa' ?></td>
                            <td>
                                <a  href="<?= $P ?>/api/logins?email=<?= rawurlencode($account['email']) ?>"
                                    class="btn btn-sm btn-outline-primary"
                                    title="Consulta gli accessi dell’utente"
                                >
                                    Accessi
                                </a>
                                <a  href="<?= $P ?>/api/users?email=<?= rawurlencode($account['email']) ?>"
                                    class="btn btn-sm btn-outline-secondary"
                                    title="Consulta i link inviati all’utente"
                                >
                                    Link emessi
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            <?php } ?>
        </table>
    </div>
<?php } ?>
<?php require __DIR__ . '/pagination.php'; ?>
