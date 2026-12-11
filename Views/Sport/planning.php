<?php

assert(isset($P, $year, $editions, $sports, $matches));
assert(is_string($P) && is_int($year) && is_array($editions) && is_array($sports) && is_array($matches));
?>
<h1>Pianificazione tornei</h1>
<?php require __DIR__ . '/planning-controls.php'; ?>
<div id="planning-schedule">
    <?php if ($matches) {
        require __DIR__ . '/planning-weeks.php';
    } else { ?>
        <p>Nessuna partita per questa selezione.</p>
    <?php } ?>
</div>
<?php require __DIR__ . '/planning-dialog.php'; ?>
