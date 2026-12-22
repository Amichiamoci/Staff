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
$route = 'teams';
require dirname(__DIR__) . '/Staff/banner.php';
require dirname(__DIR__) . '/Staff/filters.php';

?>
<p>Squadre: <?= count($teams) ?>. Le squadre sono raggruppate per sport.</p>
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
