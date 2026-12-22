<?php

use Amichiamoci\Utils\{Link, Authorization};
use Amichiamoci\Models\{Person, PersonWithParticipation, User};

assert(isset($user) && ($user instanceof User), 'var $user not valid');
assert(isset($person) && ($person instanceof Person), 'var $person not valid');
assert(isset($P) && is_string($P), 'var $P not valid');

?>

<article
    class="card"
    id="anagrafica-<?= $person->Id ?>"
>
    <header
        class="card-header d-flex align-items-center gap-2"
        data-person-sex="<?= htmlspecialchars($person->Sex) ?>"
    >
        <span class="text-break">
            <strong>
                <?= htmlspecialchars($person->Name) ?>
            </strong>
            <span class="user-select-none text-secondary">/</span>
            <strong>
                <?= htmlspecialchars($person->Surname) ?>
            </strong>
        </span>
        <a  href="#anagrafica-<?= $person->Id ?>"
            class="flex-shrink-0 link-underline link-underline-opacity-0"
            download="<?= htmlspecialchars($person->Name . ' ' . $person->Surname) ?>.vcf"
            aria-label="Salva <?= htmlspecialchars($person->Name . ' ' . $person->Surname) ?> nei contatti"
            title="Salva <?= htmlspecialchars($person->Name . ' ' . $person->Surname) ?> nei contatti"
            data-contact-name="<?= htmlspecialchars($person->Name) ?>"
            data-contact-surname="<?= htmlspecialchars($person->Surname) ?>"
            data-contact-birthday="<?= htmlspecialchars($person->AmericanBirthDay()) ?>"
            data-contact-email="<?= htmlspecialchars($person->Email ?? '') ?>"
            data-contact-phone="<?= htmlspecialchars($person->Phone ?? '') ?>"
        >
            <i  class="bi bi-telephone-inbound text-info-emphasis"
                aria-hidden="true"
            ></i>
            <span class="visually-hidden">
                Salva <?= htmlspecialchars($person->Name . ' ' . $person->Surname) ?> come contatto
            </span>
        </a>

        <?php if (in_array($person->Sex, ['M', 'F'], true)) { ?>
            <span class="visually-hidden">
                <?= $person->Sex === 'M' ? 'Maschile' : 'Femminile' ?>
            </span>
        <?php } ?>

        <a  href="<?= $P ?>/staff/edit_anagrafica?id=<?= $person->Id ?>"
            class="ms-auto flex-shrink-0 text-reset link-underline link-underline-opacity-0"
            title="Modifica <?= htmlspecialchars($person->Name . ' ' . $person->Surname) ?>"
        >
            <i  class="bi bi-pencil-square"
                aria-hidden="true"
            ></i>
            <span class="visually-hidden">Modifica <?= htmlspecialchars($person->Name . ' ' . $person->Surname) ?></span>
        </a>
    </header>
    <div class="card-body">
        <?php if ($person instanceof PersonWithParticipation) { ?>
            <div class="card-title">
                <span class="badge bg-secondary">
                    <i class="bi bi-house" aria-hidden="true"></i>
                    <?= htmlspecialchars($person->Participant->Parish->Name) ?>
                </span>
            </div>
        <?php } ?>

        <dl class="row mb-0">
            <?php if ($user->Admin) { ?>
                <dt class="col-sm-4">
                    <i class="bi bi-list-ol" aria-hidden="true"></i>
                    ID
                </dt>
                <dd class="col-sm-8">
                    <button
                        type="button"
                        class="btn p-0"
                        title="Copia l’ID anagrafica"
                        aria-label="Copia l’ID anagrafica <?= $person->Id ?>"
                        data-copy-feedback="ID copiato"
                    >
                        <code class="text-reset">
                            <?= $person->Id ?>
                        </code>
                    </button>
                    <span
                        class="small"
                        role="status"
                    ></span>
                </dd>

                <dt class="col-sm-4">
                    <i class="bi bi-upc-scan" aria-hidden="true"></i>
                    Codice fiscale
                </dt>
                <dd class="col-sm-8">
                    <button
                        type="button"
                        class="btn p-0"
                        title="Copia il codice fiscale"
                        aria-label="Copia il codice fiscale <?= $person->TaxCode ?>"
                        data-copy-feedback="Codice fiscale copiato"
                    >
                        <code class="text-reset">
                            <?= $person->TaxCode ?>
                        </code>
                    </button>
                    <span
                        class="small"
                        role="status"
                    ></span>
                </dd>
            <?php } ?>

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

            <hr class="col-12">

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
                    <span class="text-danger">
                        Non impostata
                    </span>
                <?php } elseif (new DateTime(datetime: $person->DocumentExpiry) < new DateTime()) { ?>
                    <span class="text-danger">
                        <?= (new DateTime(datetime: $person->DocumentExpiry)->format('d/m/Y')) ?>
                        (scaduto)
                    </span>
                <?php } else { ?>
                    <span>
                        <?= (new DateTime(datetime: $person->DocumentExpiry)->format('d/m/Y')) ?>
                    </span>
                <?php } ?>
            </dd>

            <hr class="col-12">

            <dt class="col-sm-4 text-nowrap">
                <i class="bi bi-envelope-at"></i>
                Email
            </dt>
            <dd class="col-sm-8">
                <?php if (empty($person->Email)) { ?>
                    <strong class="text-warning">
                        Mancante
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

        </dl>
    </div>

    <footer class="card-footer d-flex flex-wrap gap-2 <?= ($person instanceof PersonWithParticipation) ? 'justify-content-start' : 'justify-content-end' ?>">
        <?php if ($person instanceof PersonWithParticipation) { ?>
            <a  href="<?= $P ?>/staff/modifica_iscrizione?year=<?= $person->Participant->Year ?>&person_id=<?= $person->Participant->PersonId ?>"
                title="Taglia: <?= htmlspecialchars(string: $person->Participant->ShirtSize->value) ?>"
                class="btn btn-sm btn-secondary"
            >
                <?php if ($person->Sex === 'F') { ?>
                    <i class="bi bi-person-standing-dress" aria-hidden="true"></i>
                <?php } else { ?>
                    <i class="bi bi-person-standing" aria-hidden="true"></i>
                <?php } ?>
                <code class="text-reset">
                    <?= htmlspecialchars(string: $person->Participant->ShirtSize->value) ?>
                </code>
            </a>

            <?php if (isset($person->Participant->Certificate)) { ?>
                <?php if (Authorization::CanAccessPerson($user, $person)) { ?>
                    <a  href="<?= $P ?>/file/certificate?year=<?= $person->Participant->Year ?>&person_id=<?= $person->Participant->PersonId ?>"
                        title="Scarica il certificato medico"
                        class="btn btn-sm btn-success"
                        download
                    >
                        <i class="bi bi-check"></i>
                        Certificato
                    </a>
                <?php } else { ?>
                    <a  href="#"
                        title="Certificato presente"
                        class="btn btn-sm btn-success"
                    >
                        <i class="bi bi-check"></i>
                        Certificato
                    </a>
                <?php } ?>
            <?php } else { ?>
                <a  href="<?= $P ?>/staff/modifica_iscrizione?year=<?= $person->Participant->Year ?>&person_id=<?= $person->Participant->PersonId ?>"
                    title="Certificato mancante, carica il certificato medico"
                    class="btn btn-sm btn-warning"
                >
                    <i class="bi bi-exclamation-triangle"></i>
                    Certificato
                </a>
            <?php } ?>

            <?php if ($person->Age < 18) { ?>
                <?php if (!empty($person->Participant->GuardianId)) { ?>
                    <a  href="<?= $P ?>/staff/modifica_iscrizione?year=<?= $person->Participant->Year ?>&person_id=<?= $person->Participant->PersonId ?>"
                        title="Tutore presente"
                        class="btn btn-sm btn-success"
                    >
                        <i class="bi bi-check"></i>
                        Tutore
                    </a>
                <?php } else { ?>
                    <a  href="<?= $P ?>/staff/modifica_iscrizione?year=<?= $person->Participant->Year ?>&person_id=<?= $person->Participant->PersonId ?>"
                        title="Tutore mancante, indica il tutore"
                        class="btn btn-sm btn-warning"
                    >
                        <i class="bi bi-exclamation-triangle"></i>
                        Tutore
                    </a>
                <?php } ?>
            <?php } ?>

            <?php if (Authorization::CanAccessPerson($user, $person)) { ?>
                <form
                    action="<?= $P ?>/staff/delete_iscrizione"
                    method="post"
                    class="ms-auto"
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
                        class="btn btn-sm btn-secondary"
                        title="Annulla iscrizione"
                        data-color="danger"
                        data-confirm="Vuoi annullare l'iscrizione di <?= htmlspecialchars(string: $person->Name) ?>?"
                        data-confirm-btn="Sì, annulla"
                        data-cancel-btn="No, lascia così"
                    >
                        <i class="bi bi-trash" aria-hidden="true"></i>

                        <span class="visually-hidden">
                            Annulla iscrizione
                        </span>
                    </button>
                </form>
            <?php } ?>

        <?php } else if ($user->Admin || ($participants_enabled ?? false)) { ?>
            <a  href="<?= $P ?>/staff/iscrivi?id=<?= $person->Id ?>"
                title="Iscrivi alla manifestazione"
                class="btn btn-sm btn-primary"
            >
                <i class="bi bi-person-plus" aria-hidden="true"></i>
                Iscrivi per il <?= date('Y') ?>
            </a>
        <?php } ?>
    </footer>
</article>
