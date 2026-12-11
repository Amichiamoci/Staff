<?php

use Amichiamoci\Models\Field;

assert(isset($P) && is_string($P));
assert(isset($matches) && is_array($matches) && $matches !== []);
$weekdayNames = ['Domenica', 'Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato'];
$weeks = [];
$tournaments = [];
foreach ($matches as $match) {
    $day = $match['date'] ?? '';
    $monday = $day === '' ? '' : (new DateTimeImmutable($day))->modify('monday this week')->format('Y-m-d');
    $minute = substr($match['time'] ?? '', 0, 5);
    $weeks[$monday][$minute][$day][] = $match;
    $tournaments[$match['tournament_id']] = $match['tournament_name'];
}
ksort($tournaments);
$colors = [];
foreach (array_keys($tournaments) as $index => $id) {
    $colors[$id] = 'hsl(' . round($index * 360 / count($tournaments), 3) . ' 70% 85%)';
}
?>
<h2 class="h5">Legenda tornei</h2>
<ul class="list-inline mb-4">
    <?php foreach ($tournaments as $id => $name) { ?>
        <li class="list-inline-item rounded px-2 py-1 mb-1 text-dark"
            style="background-color: <?= $colors[$id] ?>"
            id="planning-tournament-<?= (int)$id ?>"
        >
            <?= htmlspecialchars($name) ?>
        </li>
    <?php } ?>
</ul>
<?php foreach ($weeks as $monday => $slots) {
    $days = [];
    foreach ($slots as $bookings) {
        foreach ($bookings as $day => $fixtures) {
            $days[$day] = true;
        }
    }
    ksort($slots);
    if (isset($slots[''])) {
        $unscheduled = $slots[''];
        unset($slots['']);
        $slots[''] = $unscheduled;
    }
    if ($monday !== '') {
        $weekday = new DateTimeImmutable($monday);
        for ($offset = 0; $offset < 5; $offset++) {
            $days[$weekday->format('Y-m-d')] ??= false;
            $weekday = $weekday->modify('+1 day');
        }
        ksort($days);
    }
    ?>
    <div class="table-responsive mb-4">
        <table class="table table-bordered align-middle">
            <?php foreach ($days as $hasMatches) { ?>
                <colgroup span="<?= $hasMatches ? 3 : 1 ?>"></colgroup>
            <?php } ?>
            <thead>
                <tr class="table-secondary">
                    <?php foreach ($days as $day => $hasMatches) { ?>
                        <th
                            colspan="<?= $hasMatches ? 3 : 1 ?>"
                            scope="<?= $hasMatches ? 'colgroup' : 'col' ?>"
                            class="text-center"
                        >
                            <?php if ($day === '') { ?>
                                Data da definire
                            <?php } else {
                                $date = new DateTimeImmutable($day);
                                ?>
                                <?= $date->format('d/m/Y') ?>
                                <br />
                                <small class="text-secondary">(<?= $weekdayNames[$date->format('w')] ?>)</small>
                            <?php } ?>
                        </th>
                    <?php } ?>
                </tr>
                <tr class="visually-hidden">
                    <?php foreach ($days as $hasMatches) {
                        if (!$hasMatches) { ?>
                            <td class="table-secondary"></td>
                            <?php
                            continue;
                        }
                        ?>
                        <th scope="col">Inizio</th>
                        <th scope="col">Campo</th>
                        <th scope="col">Squadre</th>
                    <?php } ?>
                </tr>
            </thead>
            <?php foreach ($slots as $minute => $bookings) { ?>
                <tbody class="table-group-divider border-dark border-3">
                    <?php $rows = max(array_map('count', $bookings)); ?>
                    <?php for ($row = 0; $row < $rows; $row++) { ?>
                        <tr>
                            <?php foreach ($days as $day => $hasMatches) { ?>
                                <?php if (isset($bookings[$day][$row])) {
                                    $match = $bookings[$day][$row];
                                    $style = '--bs-table-color: #212529; --bs-table-bg: ' . $colors[$match['tournament_id']];
                                    ?>
                                    <td
                                        class="px-1"
                                        style="width: 1%; <?= $style ?>"
                                    ><?= htmlspecialchars($minute !== '' ? $minute : 'Da definire') ?></td>
                                    <td
                                        class="px-1"
                                        style="width: 1%; <?= $style ?>"
                                    ><?= htmlspecialchars(isset($match['field_id']) ? (new Field($match['field_id'], $match['field_name']))->normalizedName() : 'Da definire') ?></td>
                                    <td
                                        style="<?= $style ?>"
                                        aria-describedby="planning-tournament-<?= (int)$match['tournament_id'] ?>"
                                    >
                                        <?php require __DIR__ . '/planning-teams.php'; ?>
                                    </td>
                                <?php } else { ?>
                                    <td
                                        class="table-secondary"
                                        colspan="<?= $hasMatches ? 3 : 1 ?>"
                                    ></td>
                                <?php } ?>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            <?php } ?>
        </table>
    </div>
<?php } ?>
