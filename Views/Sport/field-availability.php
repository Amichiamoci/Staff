<?php

use Amichiamoci\Models\Sport;

assert(isset($P, $selectedDate, $fields, $matches));
assert(is_string($P) && is_string($selectedDate) && is_array($fields) && is_array($matches));

$fieldNames = [];
foreach ($fields as $venue) {
    $fieldNames[$venue->Id] = $venue->normalizedName();
}
$days = [];
foreach ($matches as $match) {
    if (!isset($match['date'], $match['time'])) {
        continue;
    }
    $day = $match['date'];
    $field = $match['field_id'] ?? '';
    $sportModel = new Sport(null, $match['sport_name'], $match['sport_area']);
    $match['icon'] = $sportModel->getIcon();
    [$hour, $minute, $second] = array_map('intval', explode(':', $match['time']));
    $start = $hour * 3600 + $minute * 60 + $second;
    $end = $start + $sportModel->planningMinutes() * 60;
    while ($start < $end) {
        $first = intdiv($start, 900);
        $limit = min($end, 86400);
        $last = intdiv($limit - 1, 900);
        foreach (range($first, $last) as $slot) {
            $days[$day]['occupied'][$slot] = true;
        }
        $days[$day]['first'] = min($days[$day]['first'] ?? $first, $first);
        $days[$day]['last'] = max($days[$day]['last'] ?? $last, $last);
        $lanes = &$days[$day]['fields'][$field];
        $lane = 0;
        while (isset($lanes[$lane]) && array_key_last($lanes[$lane]) + end($lanes[$lane])['span'] > $first) {
            $lane++;
        }
        $lanes[$lane][$first] = [
            'span' => $last - $first + 1,
            'match' => $match,
        ];
        unset($lanes);
        if ($limit === $end) {
            break;
        }
        $day = (new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d');
        $start = 0;
        $end -= 86400;
    }
}
$date = $selectedDate;
$dates = array_keys($days + [$date => true]);
sort($dates, SORT_STRING);
$index = array_search($date, $dates, true);
$day = $days[$date] ?? [];
?>
<h1>Disponibilità campi</h1>
<nav
    class="d-flex justify-content-center align-items-center gap-3 mb-3"
    aria-label="Giorno del calendario"
>
    <?php if (isset($dates[$index - 1])) { ?>
        <a  class="btn btn-outline-secondary"
            href="?date=<?= $dates[$index - 1] ?>"
            title="Giorno precedente"
            aria-label="Giorno precedente"
        >&lt;</a>
    <?php } ?>
    <form
        method="get"
        action="<?= $P ?>/sport/field_availability"
        class="input-group w-auto"
    >
        <div class="form-floating">
            <input
                type="date"
                id="field-date"
                name="date"
                class="form-control"
                value="<?= htmlspecialchars($date) ?>"
                required
            >
            <label for="field-date">Data</label>
        </div>
    </form>
    <?php if (isset($dates[$index + 1])) { ?>
        <a  class="btn btn-outline-secondary"
            href="?date=<?= $dates[$index + 1] ?>"
            title="Giorno successivo"
            aria-label="Giorno successivo"
        >&gt;</a>
    <?php } ?>
</nav>
<div id="planning-schedule">
    <?php if (!$day) { ?>
        <p>Nessuna partita per questa data.</p>
    <?php } else {
        $names = $fieldNames;
        if (isset($day['fields'][''])) {
            $names[''] = 'Campo da definire';
        }
        $names = array_intersect_key($names, $day['fields']);
        $first = $day['first'] ?? 0;
        $last = $day['last'] ?? -1;
        $gaps = [];
        for ($slot = $first; $slot <= $last; $slot++) {
            if (isset($day['occupied'][$slot])) {
                continue;
            }
            $start = $slot;
            while ($slot < $last && !isset($day['occupied'][$slot + 1])) {
                $slot++;
            }
            if ($slot - $start >= 2) {
                $gaps[$start] = $slot;
            }
        }
        ?>
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle">
                <thead>
                    <tr>
                        <th scope="col">Campo</th>
                        <?php for ($slot = $first; $slot <= $last; $slot++) { ?>
                            <?php if (isset($gaps[$slot])) { ?>
                                <th
                                    scope="col"
                                    class="text-center px-1"
                                    style="width: 1%"
                                    title="Intervallo senza partite"
                                >...</th>
                                <?php $slot = $gaps[$slot]; ?>
                            <?php } else { ?>
                                <th scope="col"><?= sprintf('%02d:%02d', intdiv($slot, 4) % 24, ($slot % 4) * 15) ?></th>
                            <?php } ?>
                        <?php } ?>
                    </tr>
                </thead>
                <?php foreach ($names as $field => $name) {
                    $lanes = $day['fields'][$field] ?? [[]];
                    ?>
                    <tbody>
                        <?php foreach ($lanes as $index => $lane) { ?>
                            <tr>
                                <?php if ($index === 0) { ?>
                                    <th
                                        scope="rowgroup"
                                        rowspan="<?= count($lanes) ?>"
                                    ><?= htmlspecialchars($name) ?></th>
                                <?php } ?>
                                <?php for ($slot = $first; $slot <= $last; $slot++) { ?>
                                    <?php if (isset($lane[$slot])) {
                                        $match = $lane[$slot]['match'];
                                        $span = $lane[$slot]['span'];
                                        ?>
                                        <td colspan="<?= $span ?>">
                                            <?php require __DIR__ . '/planning-teams.php'; ?>
                                        </td>
                                        <?php $slot += $span - 1; ?>
                                    <?php } else { ?>
                                        <td class="table-secondary"></td>
                                        <?php $slot = $gaps[$slot] ?? $slot; ?>
                                    <?php } ?>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    </tbody>
                <?php } ?>
            </table>
        </div>
    <?php } ?>
</div>
<?php require __DIR__ . '/planning-dialog.php'; ?>
