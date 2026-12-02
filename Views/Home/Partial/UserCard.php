<?php

use Amichiamoci\Models\User;

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($user) && $user instanceof User, 'var $user not valid');

?>
<div class="card" id="user-<?= $user->Id ?>">
    <div class="card-body">
        <div class="card-title d-flex justify-content-between">
            <strong><?= htmlspecialchars($user->Label()) ?></strong>
            <a  href="<?= $P ?>/user/me"
                title="Apri il tuo profilo"
            >
                <i class="bi bi-pencil-square" aria-hidden="true"></i>
            </a>
        </div>
        <dl class="row">
            <dt class="col-sm-4">Parrocchia</dt>
            <dd class="col-sm-8"><?= htmlspecialchars($user->Parish->Name) ?></dd>
            <?php if ($user->ShirtSize !== null) { ?>
                <dt class="col-sm-4">Taglia</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($user->ShirtSize->value) ?></dd>
                <dt class="col-sm-4">Commissioni</dt>
                <dd class="col-sm-8"><?= htmlspecialchars(implode(', ', $user->Committees) ?: 'Nessuna') ?></dd>
            <?php } ?>
        </dl>
        <?php if ($user->ShirtSize === null) { ?>
            <p>Non ti sei ancora registrato per <?= htmlspecialchars(SITE_NAME) ?> <?= date('Y') ?>.</p>
            <a  href="<?= $P ?>/staff/get_involved"
                class="btn btn-primary"
                title="Partecipa all’edizione corrente"
            >
                Partecipa all’edizione corrente
            </a>
        <?php } ?>
    </div>
</div>
