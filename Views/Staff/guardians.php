<?php

assert(isset($P, $participants, $csrf_token) && is_string($P) && is_array($participants) && is_string($csrf_token));

$route = 'staff/guardians';
require __DIR__ . '/banner.php';

$missing = 0;
foreach ($participants as $row) {
    if ($row['age'] < 18 && $row['guardian'] === null) {
        ++$missing;
    }
}

?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <p class="mb-0">
        Tutte le parrocchie · <?= $year ?> · <?= count($participants) ?> iscritti
    </p>
    <div class="form-check form-switch">
        <input
            class="form-check-input"
            type="checkbox"
            role="switch"
            id="missing-only"
            checked
        >
        <label
            class="form-check-label"
            for="missing-only"
        >
            Solo minorenni senza tutore
            <span
                class="badge text-bg-secondary"
                id="missing-count"
            ><?= $missing ?></span>
        </label>
    </div>
</div>
<p class="text-body-secondary">
    I suggerimenti si basano sull’indirizzo email o sulle iscrizioni precedenti.
    Verifica l’identità del tutore prima di collegarlo.
    Il collegamento consente al tutore di gestire il profilo del minore nell’app.
</p>
<div
    id="guardian-result"
    role="status"
></div>
<p  id="guardian-empty"
    class="alert alert-success"
    role="status"
    <?= $missing ? 'hidden' : '' ?>
>
    Nessun minorenne senza tutore.
</p>
<div
    class="table-responsive"
    tabindex="0"
    role="region"
    aria-label="Iscritti e tutori"
>
    <table
        id="guardians"
        class="table table-hover align-middle"
        data-url="<?= $P ?>/staff/link_guardian"
        data-csrf="<?= htmlspecialchars($csrf_token) ?>"
    >
        <thead>
            <tr>
                <th scope="col">Iscritto</th>
                <th scope="col">Parrocchia</th>
                <th scope="col">Tutore</th>
                <th scope="col">Azione</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($participants as $row) {
                $needsGuardian = $row['age'] < 18 && $row['guardian'] === null;
                $name = $row['name'] . ' ' . $row['surname'];
                ?>
                <tr
                    data-person="<?= (int)$row['person_id'] ?>"
                    <?= $needsGuardian ? 'data-missing' : 'hidden' ?>
                >
                    <th scope="row">
                        <span class="participant-name"><?= htmlspecialchars($name) ?></span>
                        <span class="badge text-bg-light"><?= (int)$row['age'] ?> anni</span>
                        <small class="d-block fw-normal text-body-secondary text-break"><?= htmlspecialchars($row['email'] ?? '') ?></small>
                    </th>
                    <td><?= htmlspecialchars($row['parish']) ?></td>
                    <td>
                        <?php if ($row['guardian_id'] !== null) { ?>
                            <span class="badge <?= $needsGuardian ? 'text-bg-warning' : 'text-bg-success' ?>">
                                <?= $needsGuardian ? 'Suggerito' : 'Collegato' ?>
                            </span>
                            <?= htmlspecialchars($row['guardian_name']) ?>
                            <small class="d-block text-body-secondary text-break"><?= htmlspecialchars($row['guardian_email'] ?? '') ?></small>
                        <?php } elseif ($needsGuardian) { ?>
                            Nessun suggerimento
                        <?php } elseif ($row['guardian'] !== null) { ?>
                            Da verificare
                        <?php } else { ?>
                            Non richiesto
                        <?php } ?>
                    </td>
                    <td>
                        <?php if ($needsGuardian && $row['guardian_id'] !== null) { ?>
                            <button
                                type="button"
                                class="btn btn-sm btn-primary"
                                data-guardian="<?= (int)$row['guardian_id'] ?>"
                                data-year="<?= (int)$row['edition_year'] ?>"
                                title="Collega <?= htmlspecialchars($row['guardian_name']) ?> a <?= htmlspecialchars($name) ?>"
                            >
                                Collega tutore
                            </button>
                        <?php } elseif ($needsGuardian || ($row['guardian'] !== null && $row['guardian_id'] === null)) { ?>
                            <a  href="<?= $P ?>/staff/modifica_iscrizione?year=<?= (int)$row['edition_year'] ?>&amp;person_id=<?= (int)$row['person_id'] ?>#tutore"
                                title="Modifica il tutore di <?= htmlspecialchars($name) ?>"
                            >
                                Scegli tutore
                            </a>
                        <?php } ?>
                        <span role="status"></span>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<script>
    (() => {
        const $table = $('#guardians');
        const $rows = $table.find('tbody tr');
        const $filter = $('#missing-only');
        $filter.on('change', function () {
            $rows.not('[data-missing]').prop('hidden', this.checked);
            $('#guardian-empty').prop('hidden', !this.checked || $rows.is('[data-missing]'));
        });
        $table.on('click', 'button[data-guardian]', function () {
            const $button = $(this);
            const $row = $button.closest('tr');
            const $status = $button.siblings('[role="status"]');
            $button.prop('disabled', true);
            $status.removeClass('text-danger').text('Salvataggio…');
            $.post($table.attr('data-url'), {
                person_id: $row.data('person'),
                guardian_id: $button.data('guardian'),
                year: $button.data('year'),
                csrf_token: $table.attr('data-csrf')
            }, null, 'json').done(function () {
                $row.removeAttr('data-missing').find('.text-bg-warning')
                    .removeClass('text-bg-warning').addClass('text-bg-success').text('Collegato');
                $button.remove();
                $status.text('Salvato');
                $('#guardian-result').addClass('alert alert-success').text(
                    'Tutore collegato a ' + $row.find('.participant-name').text() + '.'
                );
                $('#missing-count').text($rows.filter('[data-missing]').length);
                $filter.trigger('change');
            }).fail(function (xhr) {
                $button.prop('disabled', false);
                $status.addClass('text-danger').text(xhr.responseJSON?.error ?? 'Salvataggio non riuscito. Riprova.');
            });
        });
    })();
</script>
