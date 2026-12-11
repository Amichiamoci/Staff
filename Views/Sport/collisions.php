<?php

use Amichiamoci\Utils\Link;

assert(isset($P, $parishes, $selectedParish, $areaMinutes));
assert(is_string($P) && is_array($parishes) && is_int($selectedParish) && is_array($areaMinutes));
assert(isset($currentYear, $editions) && is_int($currentYear) && is_array($editions));
$years = array_unique([$currentYear, ...array_column($editions, 'Year')]);
rsort($years);
?>
<h1>Conflitti partite</h1>
<p>Verifica sovrapposizioni e tempi di trasferimento tra le partite dei giocatori della parrocchia.</p>
<form
    id="collision-search"
    action="<?= $P ?>/sport/collision_results"
    method="get"
>
    <fieldset class="mb-3">
        <div class="input-group mb-3">
            <div class="form-floating">
                <select
                    class="form-select"
                    id="collision-parish"
                    name="parish"
                    required
                >
                    <?php foreach ($parishes as $parish) { ?>
                        <option
                            value="<?= $parish->Id ?>"
                            <?= $parish->Id === $selectedParish ? 'selected' : '' ?>
                        ><?= htmlspecialchars($parish->Name) ?></option>
                    <?php } ?>
                </select>
                <label for="collision-parish">Parrocchia</label>
            </div>
            <div class="form-floating">
                <select
                    class="form-select"
                    id="collision-year"
                    name="year"
                    required
                >
                    <?php foreach ($years as $year) { ?>
                        <option
                            value="<?= $year ?>"
                            <?= $year === $currentYear ? 'selected' : '' ?>
                        ><?= $year ?></option>
                    <?php } ?>
                </select>
                <label for="collision-year">Anno</label>
            </div>
        </div>
        <p class="mb-2">Durata delle partite per area sportiva (minuti)</p>
        <div class="row g-2 mb-3">
            <?php foreach ($areaMinutes as $area => $minutes) { ?>
                <div class="col-6 col-md-3">
                    <div class="form-floating">
                        <input
                            class="form-control"
                            type="number"
                            name="minutes_<?= htmlspecialchars($area) ?>"
                            data-area="<?= htmlspecialchars($area) ?>"
                            id="minutes-<?= htmlspecialchars($area) ?>"
                            min="1"
                            max="1440"
                            step="1"
                            required
                            value="<?= $minutes ?>"
                            placeholder="Minuti"
                        >
                        <label for="minutes-<?= htmlspecialchars($area) ?>"><?= htmlspecialchars($area) ?></label>
                    </div>
                </div>
            <?php } ?>
        </div>
        <button
            class="btn btn-primary"
            type="submit"
            title="Cerca conflitti tra le partite"
            <?= !$areaMinutes || !$parishes ? 'disabled' : '' ?>
        >Cerca problemi</button>
    </fieldset>
</form>
<p
    id="collision-status"
    role="status"
></p>
<div
    id="collision-results"
    class="row row-cols-1 row-cols-lg-2 row-cols-xxl-3 g-3"
    hidden
></div>
<?php require __DIR__ . '/planning-dialog.php'; ?>
<script
    src="<?= $P ?>/js/collisions.js?v=<?= Link::AssetVersion() ?>"
    defer
></script>
