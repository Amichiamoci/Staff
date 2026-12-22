<?php

use Amichiamoci\Models\{Team, User};

if (!isset($year) || !is_int(value: $year)) {
    $year = (int) date(format: 'Y');
}

assert(isset($user) && ($user instanceof User), 'var $user not valid');
assert(isset($team) && ($team instanceof Team), 'var $team not valid');
assert(isset($P)    && is_string($P),           'var $P not valid');

$sport_icon = $team->Sport->getIcon();
?>

<article
    class="card"
    id="squadra-<?= $team->Id ?>"
>
    <header class="card-header d-flex align-items-start gap-2 user-select-none">
        <?php if ($sport_icon !== '') { ?>
            <span aria-hidden="true"><?= htmlspecialchars($sport_icon) ?></span>
        <?php } ?>
        <div class="flex-grow-1 text-break">
            <a  href="<?= $P ?>/teams/details?id=<?= $team->Id ?>"
                class="fw-semibold text-reset link-underline link-underline-opacity-0"
                title="Vedi la distinta di <?= htmlspecialchars($team->Name) ?>"
            >
                <?= htmlspecialchars($team->Name) ?>
                <i  class="bi bi-clipboard2-pulse"
                    aria-hidden="true"
                ></i>
            </a>
            <div class="small text-body-secondary">
                <?= htmlspecialchars($team->Sport->Name) ?>
            </div>
        </div>
        <?php if ($user->Admin) { ?>
            <div class="d-flex align-items-center flex-shrink-0 gap-1">
                <a  href="<?= $P ?>/teams/edit?id=<?= $team->Id ?>"
                    class="btn btn-sm btn-link link-primary"
                    title="Modifica <?= htmlspecialchars($team->Name) ?>"
                    aria-label="Modifica <?= htmlspecialchars($team->Name) ?>"
                >
                    <i  class="bi bi-pencil-square"
                        aria-hidden="true"
                    ></i>
                </a>
                <form
                    action="<?= $P ?>/teams/delete"
                    method="post"
                >
                    <input
                        type="hidden"
                        name="id"
                        value="<?= $team->Id ?>"
                    >
                    <input
                        type="hidden"
                        name="year"
                        value="<?= $year ?>"
                    >
                    <input
                        type="hidden"
                        name="parish"
                        value="<?= $team->Parish->Id ?>"
                    >
                    <button
                        type="submit"
                        class="btn btn-sm btn-link link-danger"
                        title="Elimina <?= htmlspecialchars($team->Name) ?>"
                        aria-label="Elimina <?= htmlspecialchars($team->Name) ?>"
                        data-confirm="Sicuro di voler cancellare la squadra?"
                        data-confirm-btn="Sì, cancella"
                        data-cancel-btn="Annulla"
                    >
                        <i  class="bi bi-trash"
                            aria-hidden="true"
                        ></i>
                    </button>
                </form>
            </div>
        <?php } ?>
    </header>
    <div class="card-body p-1">
        <?php
        $contact_list = [];
        if (is_string(value: $team->Coaches)) {
            $contact_list = explode(
                separator: ',',
                string: str_replace(
                    search: ["\n", "\r", "\t", ";", ],
                    replace: ',',
                    subject: $team->Coaches,
                ),
            );
            $contact_list = array_filter($contact_list,
                                                    callback: function ($contact) {
                return trim(string: $contact) !== '';
            });
        }
        ?>

        <h4 class="ms-1">
            Referenti
            <?php if (count(value: $contact_list) > 0) { ?>
                <small>(esterni allo staff)</small>
            <?php } ?>
        </h4>

        <p class="ms-2">
            <?php if (count(value: $contact_list) === 0) { ?>
                Nessun referente esterno allo staff indicato
            <?php } else { ?>
                <?php foreach ($contact_list as $contact) { ?>
                    <?= htmlspecialchars(string: trim(string: $contact)) ?><br>
                <?php } ?>
            <?php } ?>
        </p>

        <h4 class="ms-1">
            Membri
        </h4>
        <ul class="list-group list-group-flush">
            <?php foreach ($team->FullMembers() as $person_id => $name) { ?>
                <li class="list-group-item pt-0 border-0">
                    <a  href="<?= $P ?>/staff/edit_anagrafica?id=<?= $person_id ?>"
                        class="text-reset link-underline link-underline-opacity-0"
                        title="Modifica i dati"
                    >
                        <?= htmlspecialchars(string: $name) ?>
                    </a>
                </li>
            <?php } ?>
            <?php if (count(value: $team->PersonIds) === 0) { ?>
                <li class="list-group-item user-select-none text-warning">
                    Nessun membro!
                </li>
            <?php } ?>
        </ul>
    </div>
</article>
