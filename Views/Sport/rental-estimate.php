<?php

assert(isset($year, $editions, $estimate) && is_int($year) && is_array($editions) && is_array($estimate));
?>
<h1>Preventivo affitto campi</h1>
<?php require __DIR__ . '/planning-controls.php'; ?>
<p>Ogni ora intera iniziata conta una volta per ciascuna partita in contemporanea sul campo.</p>
<?php if ($estimate['unscheduled']) { ?>
    <p class="alert alert-warning">Partite escluse per campo, data o orario da definire: <?= $estimate['unscheduled'] ?>.</p>
<?php } ?>
<?php if (!$estimate['rows']) { ?>
    <p>Nessun affitto calcolabile per questa edizione.</p>
<?php } else { ?>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th scope="col">Campo</th>
                    <th scope="col">Tariffa oraria</th>
                    <th scope="col">Ore fatturate</th>
                    <th scope="col">Costo stimato</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($estimate['rows'] as $row) { ?>
                    <tr>
                        <th scope="row"><?= htmlspecialchars($row['field']->normalizedName()) ?></th>
                        <td><?= $row['field']->hourly_cost === null ? 'Da definire' : number_format((float)$row['field']->hourly_cost, 2, ',', '.') . ' €' ?></td>
                        <td><?= $row['hours'] ?></td>
                        <td><?= $row['cost'] === null ? 'Da definire' : number_format($row['cost'] / 100, 2, ',', '.') . ' €' ?></td>
                    </tr>
                <?php } ?>
            </tbody>
            <tfoot>
                <tr>
                    <th
                        scope="row"
                        colspan="3"
                    ><?= $estimate['missingRates'] || $estimate['unscheduled'] ? 'Totale parziale' : 'Totale' ?></th>
                    <td><?= number_format($estimate['totalCents'] / 100, 2, ',', '.') ?> €</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php } ?>
