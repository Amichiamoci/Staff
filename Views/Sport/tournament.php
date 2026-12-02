<?php
assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($title) && is_string($title), 'var $title not valid');
assert(isset($matches) && is_array($matches), 'var $matches not valid');
?>
<h1>
    <?= htmlspecialchars(string: $title) ?>
</h1>

<?php 
    $hide_edit_icon = 'yes';
    require dirname(path: __DIR__) . '/Shared/Tournament.php';
?>

<?php if (count(value: $matches) === 0) { ?>
    <h2>
        Nessuna partita prevista, per ora.
    </h2>

    <p>
        Attendi che la commissione Tornei generi il calendario
    </p>
<?php } ?>
<div class="row">
    <?php foreach ($matches as $match) { ?>
        <div class="col col-xs-6 col-sm-4 mb-2">
            <?php require dirname(path: __DIR__) . '/Shared/Match.php'; ?>
        </div>
    <?php } ?>
</div>
