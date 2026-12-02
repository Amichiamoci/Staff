<?php

assert(isset($title) && is_string($title), 'var $title not valid');
assert(isset($matches) && is_array($matches), 'var $matches not valid');

$match_forfeit_return = 'matches';

?>
<h1>
    <?= htmlspecialchars(string: $title) ?>
</h1>

<?php if (count(value: $matches) === 0) { ?>
    <h2>
        Nessuna partita prevista, per ora.
    </h2>
<?php } ?>
<div class="row">
    <?php foreach ($matches as $match) { ?>
        <div class="col col-xs-6 col-sm-4 mb-2">
            <?php require dirname(path: __DIR__) . '/Shared/Match.php'; ?>
        </div>
    <?php } ?>
</div>