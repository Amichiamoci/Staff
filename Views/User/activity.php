<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($activity) && is_array($activity), 'var $activity not valid');

$route = 'activity';
$heading = 'Ultimi accessi';
require __DIR__ . '/banner.php';

?>
<?php if ($activity !== []) { ?>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <?php
        $tableId = 'activity';
        $sheetName = 'Accessi';
        require __DIR__ . '/ExportTable.php';
        ?>
    </div>
<?php } ?>

<?php
$show_accounts = true;
require __DIR__ . '/LoginRender.php';
?>
