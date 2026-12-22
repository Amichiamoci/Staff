<?php

use Amichiamoci\Models\User;

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($user) && $user instanceof User, 'var $user not valid');

?>
<article class="card" id="user-<?= $user->Id ?>">
    <header class="card-header d-flex align-items-center gap-2">

        <i class="bi bi-person-badge text-info-emphasis" aria-hidden="true"></i>

        <strong>
            <?= htmlspecialchars($user->Label()) ?>
        </strong>

        <a  href="<?= $P ?>/user/me"
            class="ms-auto flex-shrink-0 link-underline link-underline-opacity-0"
            title="Apri il tuo profilo"
        >
            <i class="bi bi-pencil-square" aria-hidden="true"></i>
            <span class="visually-hidden">Apri il tuo profilo</span>
        </a>
    </header>
    <div class="card-body">
        <div class="card-title">
            <span class="badge rounded-pill text-bg-secondary">
                <i class="bi bi-house" aria-hidden="true"></i>
                <?= htmlspecialchars($user->Parish->Name) ?>
            </span>
        </div>
        
        <dl class="row">
            <?php if ($user->IsEnrolled()) { ?>
                <dt class="col-sm-4">
                    <?php if ($user->Person->Sex === 'F') { ?>
                        <i class="bi bi-person-standing-dress" aria-hidden="true"></i>
                    <?php } else { ?>
                        <i class="bi bi-person-standing" aria-hidden="true"></i>
                    <?php } ?>

                    Taglia
                </dt>
                <dd class="col-sm-8">
                    <code class="text-reset">
                        <?= htmlspecialchars(string: $user->ShirtSize->value) ?>
                    </code>
                </dd>

                <dt class="col-sm-4">
                    <i class="bi bi-sort-alpha-up me-2" aria-hidden="true"></i>

                    Commissioni
                </dt>
                <dd class="col-sm-8">
                    <?php if (count($user->Committees) === 0) { ?>
                        <strong class="text-danger-emphasis">
                            Nessuna <i class="bi bi-emoji-tear" aria-hidden="true"></i>
                        </strong>
                    <?php } ?>
                    <?= implode('<br />', 
                                array_map(
                                    static fn (string $c) => htmlspecialchars($c), 
                                    $user->Committees)
                                ) 
                    ?>
                </dd>
            <?php } ?>
        </dl>
        <?php if ($user->ShirtSize === null) { ?>
            <p class="text-danger">
                Non ti sei ancora registrato per il <?= date('Y') ?>.
            </p>
            <a  href="<?= $P ?>/staff/get_involved"
                class="btn btn-primary"
                title="Partecipa all’edizione corrente"
            >
                Partecipa all’edizione corrente
            </a>
        <?php } ?>
    </div>
</article>
