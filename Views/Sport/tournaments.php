<?php

use Amichiamoci\Models\{Tournament, User};

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($user) && ($user instanceof User), 'var $user not valid');

assert(isset($tournaments) && is_array($tournaments), 'var $tournaments not valid');
assert(isset($editions) && is_array($editions), 'var $editions not valid');
assert(isset($year) && is_int($year), 'var $year not valid');
assert(isset($can_manage_tournaments) && is_bool($can_manage_tournaments));

$tournaments_by_sport = array_reduce(
    array: $tournaments,
    callback: function (array $carry, Tournament $t): array {
      $carry[$t->Sport->Id][] = $t;
      return $carry;
    },
    initial: [],
);
?>

<?php if ($user->Admin) { ?>
    <div class="input-group mb-2">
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
            const $select_year = $('#anno-selector');
            const f = () => {
                const a = Number($select_year.val());
                $select_year.off('change', f);
                window.location.replace(`?year=${a}`);
            };
            $select_year.on('change', f);
        })();
    </script>
<?php } ?>

<h1>
    Tornei attivi: <output><?= count(value: $tournaments) ?></output>
</h1>

<?php if ($can_manage_tournaments) { ?>
    <a  href="<?= $P ?>/sport/tournament_create"
        class="btn btn-primary mb-3"
        title="Crea un nuovo torneo"
    >
        Nuovo torneo
    </a>
<?php } ?>

<?php foreach (array_keys($tournaments_by_sport) as $sport_id) { ?>
    <details
        class="mt-1"
        open
    >
        <summary>
            <h4 class="d-inline">
                <?= htmlspecialchars(string: $tournaments_by_sport[$sport_id][0]->Sport->Name) ?>
                (<?= count(value: $tournaments_by_sport[$sport_id]) ?>)
            </h4>
        </summary>
        <div class="row m-0">
            <?php foreach ($tournaments_by_sport[$sport_id] as $tournament) { ?>
                <div class="col col-xs-6 col-sm-4">
                    <?php require dirname(path: __DIR__) . '/Shared/Tournament.php'; ?>
                </div>
            <?php } ?>
        </div>
    </details>
<?php } ?>