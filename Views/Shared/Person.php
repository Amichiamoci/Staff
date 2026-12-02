<?php
use Amichiamoci\Utils\{Link, Authorization};
use Amichiamoci\Models\{Person, PersonWithParticipation, User};

assert(isset($user) && ($user instanceof User), 'var $user not valid');
assert(isset($person) && ($person instanceof Person), 'var $person not valid');
assert(isset($P) && is_string($P), 'var $P not valid');

?>

<div
    class="card"
    id="anagrafica-<?= $person->Id ?>"
>
    <div class="card-header font-monospace user-select-none">
        #<?= $person->Id ?>
    </div>
    <div class="card-body">
        <div class="card-title">
            <strong>
                <?= htmlspecialchars(string: $person->Name) ?>
            </strong>
            <span class="user-select-none text-secondary">/</span>
            <strong>
                <?= htmlspecialchars(string: $person->Surname) ?>
            </strong>

            <?php if ($person->Sex === 'M') { ?>
                <i class="bi bi-gender-male text-end"></i>
            <?php } elseif ($person->Sex === 'F') { ?>
                <i class="bi bi-gender-female text-end"></i>
            <?php } ?>

            <a  href="<?= $P ?>/staff/edit_anagrafica?id=<?= $person->Id ?>"
                class="link-underline link-underline-opacity-0 link-primary text-end"
                title="Modifica <?= htmlspecialchars(string: $person->Name) ?>"
            >
                <i class="bi bi-pencil-square"></i>
            </a>
        </div>

        <?php if ($user->Admin) { ?>
            <h6 class="card-subtitle mb-2 user-select-none text-secondary font-monospace">
                <?= htmlspecialchars(string: $person->TaxCode) ?>
            </h6>
        <?php } ?>

        <dl class="row">
            <dt class="col-sm-4 text-nowrap">
                <i class="bi bi-calendar4-week"></i>
                <?php if ($person->Sex === 'M') { ?>
                    Nato
                <?php } elseif ($person->Sex === 'F') { ?>
                    Nata
                <?php } else { ?>
                    Nat*
                <?php } ?>
                il
            </dt>
            <dd class="col-sm-8">
                <?= htmlspecialchars(string: $person->BirthDate) ?>
                (<?= htmlspecialchars(string: $person->Age) ?> anni)
            </dd>

            <dt class="col-sm-4 text-nowrap">
                <i class="bi bi-geo"></i>
                <?php if ($person->Sex === 'M') { ?>
                    Nato
                <?php } elseif ($person->Sex === 'F') { ?>
                    Nata
                <?php } else { ?>
                    Nat*
                <?php } ?>
                a
            </dt>
            <dd class="col-sm-8">
                <?= htmlspecialchars(string: $person->BirthPlace) ?>
            </dd>

            <dt class="col-sm-4 text-nowrap">
                <i class="bi bi-envelope-at"></i>
                Email
            </dt>
            <dd class="col-sm-8">
                <?php if (empty($person->Email)) { ?>
                    <strong class="text-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        Mancante!
                    </strong>
                <?php } else { ?>
                    <a  href="mailto:<?= htmlspecialchars(string: $person->Email) ?>"
                        class="link-underline link-underline-opacity-0 text-reset text-nowrap overflow-x-auto"
                        title="Scrivi un’email"
                    >
                        <?= htmlspecialchars(string: $person->Email) ?>
                    </a>
                <?php } ?>
            </dd>

            <?php if (!empty($person->Phone) && str_starts_with(haystack: $person->Phone, needle: '0')) { ?>
                <dt class="col-sm-4 text-nowrap">
                    <i class="bi bi-telephone"></i>
                    Telefono
                </dt>
                <dd class="col-sm-8">
                    <a  href="tel:<?= htmlspecialchars(string: $person->Phone) ?>"
                        class="link-underline link-underline-opacity-0 text-reset"
                        title="Chiama il numero"
                    >
                        <?= htmlspecialchars(string: $person->Phone) ?>
                    </a>
                </dd>
            <?php } elseif (!empty($person->Phone)) { ?>
                <dt class="col-sm-4 text-nowrap">
                    <i class="bi bi-whatsapp"></i>
                    WhatsApp
                </dt>
                <dd class="col-sm-8">
                    <a  href="<?= Link::Number2WhatsApp(number: $person->Phone) ?>"
                        class="link-underline link-underline-opacity-0 text-reset"
                        title="Apri WhatsApp"
                    >
                        <?= htmlspecialchars(string: $person->Phone) ?>
                    </a>
                </dd>
            <?php } ?>

            <dt class="col-sm-4">
                <i class="bi bi-person-vcard"></i>
                <?= htmlspecialchars(string: $person->DocumentType->Name) ?>
            </dt>
            <dd class="col-sm-8">
                <?php if (Authorization::CanAccessIdentityDocument($user)) { ?>
                    <a  href="<?= $P ?>/file/document?id=<?= $person->Id ?>"
                        download
                        class="text-reset font-monospace link-underline link-underline-opacity-0"
                        title="Scarica il documento di <?= htmlspecialchars(string: $person->Name) ?>"
                    >
                        Presente
                        <i class="bi bi-download"></i>
                    </a>
                <?php } else { ?>
                    <span class="user-select-none">Presente</span>
                <?php } ?>
            </dd>
            <dt class="col-sm-4 text-nowrap">
                <i class="bi bi-calendar2-x"></i>
                Scadenza
            </dt>
            <dd class="col-sm-8">
                <?php if (empty($person->DocumentExpiry)) { ?>
                    <span class="text-danger">Non trovata</span>
                <?php } else {
                    $date = new \DateTime(datetime: $person->DocumentExpiry);
                    $is_expired = $date < (new \DateTime());
                ?>
                    <span class="<?= $is_expired ? 'text-danger' : '' ?>">
                        <?= $is_expired ? '<i class="bi bi-exclamation-triangle"></i>' : '' ?>
                        <?= htmlspecialchars(string: $date->format(format: 'd/m/Y')) ?>
                        <?= $is_expired ? '(scaduto)' : '' ?>
                    </span>
                <?php } ?>
            </dd>

            <?php if ($person instanceof PersonWithParticipation)  { ?>
                <dt class="col-sm-4 text-nowrap">
                    <i class="bi bi-list-ol"></i>
                    Iscrizione
                </dt>
                <dd class="col-sm-8">
                    <span class="font-monospace">
                        <?= $person->Participant->Year ?> / <?= $person->Participant->PersonId ?>
                    </span>
                    <?php if ($user->Admin) { ?>
                        <form
                            action="<?= $P ?>/staff/delete_iscrizione"
                            method="post"
                            class="d-inline"
                        >
                            <input
                                type="hidden"
                                name="person_id"
                                value="<?= $person->Participant->PersonId ?>"
                            >
                            <input
                                type="hidden"
                                name="year"
                                value="<?= $person->Participant->Year ?>"
                            >
                            <button
                                type="submit"
                                class="btn btn-link btn-underline btn-underline-opacity-0 text-reset p-0"
                                title="Annulla iscrizione"
                                data-confirm="Vuoi annullare l'iscrizione di <?= htmlspecialchars(string: $person->Name) ?>?"
                                data-confirm-btn="Sì, annulla"
                                data-cancel-btn="No, lascia così"
                            >
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </form>
                    <?php } ?>
                </dd>

                <dt class="col-sm-4 text-nowrap">
                    <i class="bi bi-house"></i>
                    Parrocchia
                </dt>
                <dd class="col-sm-8">
                    <?= htmlspecialchars(string: $person->Participant->Parish->Name) ?>
                </dd>

                <dt class="col-sm-4 text-nowrap">
                    <?php if ($person->Sex === 'F') { ?>
                        <i class="bi bi-person-standing-dress"></i>
                    <?php } else { ?>
                        <i class="bi bi-person-standing"></i>
                    <?php } ?>
                    Taglia
                </dt>
                <dd class="col-sm-8">
                    <?= htmlspecialchars(string: $person->Participant->ShirtSize->value) ?>
                </dd>

                <dt class="col-sm-4 text-nowrap">
                    <i class="bi bi-activity"></i>
                    Certificato
                </dt>
                <dd class="col-sm-8">
                    <?php if (isset($person->Participant->Certificate)) { ?>
                        <?php if (Authorization::CanAccessCertificate($user, $person->Participant->Parish)) { ?>
                            <a  href="<?= $P ?>/file/certificate?year=<?= $person->Participant->Year ?>&amp;person_id=<?= $person->Participant->PersonId ?>"
                                download
                                class="link-underline link-underline-opacity-0 text-success"
                                title="Scarica il documento"
                            >
                                <i class="bi bi-check"></i>
                                Presente
                            </a>
                        <?php } else { ?>
                            <span class="text-success">Presente</span>
                        <?php } ?>
                    <?php } else { ?>
                        <strong class="text-danger user-select-none">
                            <i class="bi bi-exclamation-triangle"></i>
                            Mancante!
                        </strong>
                    <?php } ?>
                    <?php if (($certificate_upload_enabled ?? false)
                        && Authorization::CanAccessCertificate($user, $person->Participant->Parish)) { ?>
                        <a  href="<?= $P ?>/staff/modifica_iscrizione?year=<?= $person->Participant->Year ?>&amp;person_id=<?= $person->Participant->PersonId ?>"
                            title="Carica il certificato medico"
                        >
                            Carica certificato
                        </a>
                    <?php } ?>
                </dd>

                <?php if ($person->Age < 18) { ?>
                    <dt class="col-sm-4 text-nowrap">
                        <i class="bi bi-person-lock"></i>
                        Tutore
                    </dt>
                    <dd class="col-sm-8">
                        <?php if (!empty($person->Participant->GuardianId)) { ?>
                            <a  href="<?= $P ?>/staff/edit_anagrafica?id=<?= $person->Participant->GuardianId ?>"
                                class="link-underline link-underline-opacity-0 text-success"
                                title="Vedi il tutore"
                            >
                                <i class="bi bi-check"></i>
                                Presente
                            </a>
                        <?php } else { ?>
                            <strong class="text-danger user-select-none">
                                <i class="bi bi-exclamation-triangle"></i>
                                Mancante!
                            </strong>
                        <?php } ?>
                    </dd>

                <?php } ?>
            <?php } else { ?>
                <?php if ($user->Admin || ($participants_enabled ?? false)) { ?>
                    <dt class="col-sm-4 text-nowrap">
                        <i class="bi bi-person-plus"></i>
                        Iscrivi
                    </dt>
                    <dd class="col-sm-8">
                        <a  href="<?= $P ?>/staff/iscrivi?id=<?= $person->Id ?>"
                            class="btn btn-secondary"
                            title="Iscrivi alla manifestazione"
                        >
                            Clicca qui
                        </a>
                    </dd>
                <?php } ?>
            <?php } ?>
        </dl>
    </div>
</div>