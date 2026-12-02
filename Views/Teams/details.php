<?php

use Amichiamoci\Models\{TeamRoster, User};

assert(isset($user) && $user instanceof User);
assert(isset($P) && is_string(value: $P));
assert(isset($team) && $team instanceof TeamRoster);

$members = $team->RosterMembers;
$coaches = [];
if (is_string(value: $team->Coaches)) {
    $coaches = explode(
        separator: ',',
        string: str_replace(
            search: ["\n", "\r", "\t", ';'],
            replace: ',',
            subject: $team->Coaches,
        ),
    );
    $coaches = array_values(array_filter(array: array_map(
        callback: fn(string $contact): string => trim(string: $contact),
        array: $contacts,
    ), callback: fn(string $contact): bool => $contact !== ''));
}
?>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h2 class="mb-1">
                Distinta squadra: <?= htmlspecialchars(string: $team->Name) ?>
            </h2>
            <small class="text-muted">
                <?= htmlspecialchars(string: $team->Parish->Name) ?> ·
                <?= htmlspecialchars(string: $team->Sport->Name) ?>
            </small>
        </div>
        <?php if ($user->Admin) { ?>
            <a  href="<?= $P ?>/teams/edit?id=<?= $team->Id ?>"
                class="btn btn-outline-primary btn-sm"
                title="Modifica squadra"
            >
                <i class="bi bi-pencil-square"></i>
                Modifica squadra
            </a>
        <?php } ?>
    </div>

    <div class="card">
        <div class="card-header">
            <strong>Referenti</strong>
        </div>
        <ul class="list-group list-group-flush">
            <?php if (count(value: $coaches) === 0) { ?>
                <li class="list-group-item text-muted">Nessun referente esterno allo staff indicato.</li>
            <?php } else { ?>
                <?php foreach ($coaches as $coach) { ?>
                    <li class="list-group-item">
                        <span class="fw-semibold">
                            <?= htmlspecialchars(string: $coach) ?>
                        </span>
                    </li>
                <?php } ?>
            <?php } ?>
        </ul>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <strong>Membri della squadra</strong>
        </div>
        <ul class="list-group list-group-flush">
            <?php if (count(value: $members) === 0) { ?>
                <li class="list-group-item text-muted">Nessun membro associato a questa squadra.</li>
            <?php } else { ?>
                <?php foreach ($members as $member) { ?>
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div class="d-flex align-items-start gap-2">
                                <?php if (!empty($member['HasIssues'])) { ?>
                                    <i  class="bi bi-x-circle-fill text-danger fs-5"
                                        title="Problemi"
                                    ></i>
                                <?php } else { ?>
                                    <i  class="bi bi-check-circle-fill text-success fs-5"
                                        title="Nessun problema"
                                    ></i>
                                <?php } ?>
                                <div>
                                    <div class="fw-semibold">
                                        <?= htmlspecialchars(string: $member['Name']) ?>
                                    </div>
                                    <?php if (!empty($member['Issues'])) { ?>
                                        <ul class="small mb-0 mt-2 ps-3 text-danger">
                                            <?php foreach ($member['Issues'] as $problem) { ?>
                                                <li><?= htmlspecialchars(string: $problem) ?></li>
                                            <?php } ?>
                                        </ul>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </li>
                <?php } ?>
            <?php } ?>
        </ul>
    </div>
</div>
