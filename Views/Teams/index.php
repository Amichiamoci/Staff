<?php

use Amichiamoci\Models\{Team, User};

assert(isset($user) && $user instanceof User, 'var $user not valid');
assert(isset($teams) && is_array($teams), 'var $teams not valid');
assert(isset($editions) && is_array($editions), 'var $editions not valid');
assert(isset($parishes) && is_array($parishes), 'var $parishes not valid');
assert(isset($parish_id) && is_int($parish_id), 'var $parish_id not valid');
assert(isset($year) && is_int($year), 'var $year not valid');

$teams_by_sport = array_reduce(
    array: $teams,
    callback: function (array $carry, Team $s): array {
      $carry[$s->Sport->Id][] = $s;
      return $carry;
    },
    initial: [],
);
?>
<?php if (true) { ?>
    <div class="input-group mb-2">
        <select
            id="parrocchia-selector"
            class="form-control"
        >
            <?php foreach ($parishes as $parish) { ?>
                <option
                    value="<?= $parish->Id ?>"
                    <?= ($parish->Id === $parish_id) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(string: $parish->Name) ?>
                </option>
            <?php } ?>
        </select>
        <select
            id="anno-selector"
            class="form-control"
        >
            <?php foreach ($editions as $e) { ?>
                <option
                    value="<?= $e->Year ?>"
                    <?= ($e->Year === $year) ? 'selected' : '' ?>
                >
                    <?= $e->Year ?>
                </option>
            <?php } ?>
        </select>
    </div>
    <script>
        (() => {
            const $select_parish = $('#parrocchia-selector');
            const $select_year = $('#anno-selector');
            const f = () => {
                const p = Number($select_parish.val());
                const a = Number($select_year.val());
                $select_parish.off('change', f);
                $select_year.off('change', f);
                window.location.replace(`?church=${p}&year=${a}`);
            };
            $select_parish.on('change', f);
            $select_year.on('change', f);
        })();
    </script>
<?php } ?>

<h1>
    Lista squadre (<?=count(value: $teams)?>)
</h1>
<p>
    Le squadre sono raggruppate per lo sport per il quale sono registrate
</p>
<?php foreach (array_keys(array: $teams_by_sport) as $sport_id) { ?>
    <details
        class="mt-1"
        open
    >
        <summary>
            <h4 class="d-inline">
                <?= htmlspecialchars(string: $teams_by_sport[$sport_id][0]->Sport->Name) ?>
                (<?= count(value: $teams_by_sport[$sport_id]) ?>)
            </h4>
        </summary>
        <div class="row">
            <?php foreach ($teams_by_sport[$sport_id] as $team) { ?>
                <div class="col col-xs-6 col-sm-4">
                    <?php require dirname(path: __DIR__) . '/Shared/Team.php'; ?>
                </div>
            <?php } ?>
        </div>
    </details>
<?php } ?>
