<?php
use Amichiamoci\Models\{ParticipationIssue, User};

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($user) && ($user instanceof User), 'var $user not valid');

assert(isset($participant_issues) && is_array($participant_issues));
assert(isset($participant_count) && is_int($participant_count));
assert(isset($parish_name, $year) && is_string($parish_name) && is_int($year));

$route = 'staff/problems';
require __DIR__ . '/banner.php';
if ($user->Admin) {
    require __DIR__ . '/filters.php';
}

?>
<p>
    <?= htmlspecialchars($parish_name) ?> · <?= $year ?> · Iscrizioni con problemi: <?= count($participant_issues) ?>/<?= $participant_count ?>
</p>
<?php if (!$participant_issues) { ?>
    <p class="text-body-secondary">Nessun problema con le iscrizioni.</p>
<?php } else { ?>
    <div class="row">
        <?php foreach ($participant_issues as $issue) {
            if (!($issue instanceof ParticipationIssue))
                continue;
        ?>
            <div class="col col-xs-12 col-sm-6 col-lg-4 mb-2">
                <div class="card">
                    <div class="card-header">
                        <strong>
                            <?= htmlspecialchars(string: $issue->Name) ?>
                        </strong>

                        <?php if ($issue->Sex === 'M') { ?>
                            <i class="bi bi-gender-male text-end"></i>
                        <?php } elseif ($issue->Sex === 'F') { ?>
                            <i class="bi bi-gender-female text-end"></i>
                        <?php } ?>

                        <a  href="<?= $P ?>/staff/edit_anagrafica?id=<?= $issue->PersonId ?>"
                            class="link-underline link-underline-opacity-0 text-end"
                            title="Modifica <?= htmlspecialchars(string: $issue->Name) ?>"
                        >
                            <i class="bi bi-pencil-square"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        <dl class="row">
                            <?php if (isset($issue->Document)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Documento
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->Document) ?>
                                    <a  class="link-underline link-underline-opacity-0"
                                        title="Aggiungi documento"
                                        href="<?= $P ?>/staff/edit_anagrafica?id=<?= $issue->PersonId ?>"
                                    >
                                        Inserisci
                                    </a>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->DocumentExpiry)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Scadenza
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->DocumentExpiry) ?>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Guardian)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Tutore
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->Guardian) ?>
                                    <?php if ($user->Admin) { ?>
                                        <a  class="link-underline link-underline-opacity-0"
                                            title="Aggiungi tutore"
                                            href="<?= $P ?>/staff/modifica_iscrizione?year=<?= $issue->Year ?>&amp;person_id=<?= $issue->PersonId ?>"
                                        >
                                            Inserisci
                                        </a>
                                    <?php } ?>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Age)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Età
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->Age) ?>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Certificate)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Certificato
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->Certificate) ?>
                                    <?php if ($user->Admin) { ?>
                                        <a  class="link-underline link-underline-opacity-0"
                                            title="Aggiungi certificato"
                                            href="<?= $P ?>/staff/modifica_iscrizione?year=<?= $issue->Year ?>&amp;person_id=<?= $issue->PersonId ?>"
                                        >
                                            Inserisci
                                        </a>
                                    <?php } ?>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Email)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Email
                                </dt>
                                <dd class="col-sm-8 text-warning">
                                    <?= htmlspecialchars(string: $issue->Email) ?>
                                    <br>
                                    <a  class="link-underline link-underline-opacity-0"
                                        title="Aggiungi email"
                                        href="<?= $P ?>/staff/edit_anagrafica?id=<?= $issue->PersonId ?>"
                                    >
                                        Aggiungi
                                    </a>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Phone)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Telefono
                                </dt>
                                <dd class="col-sm-8 text-warning">
                                    <?= htmlspecialchars(string: $issue->Phone) ?>
                                </dd>
                            <?php } ?>
                        </dl>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
<?php } ?>
