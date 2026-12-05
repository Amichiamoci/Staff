<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($activity) && is_array($activity), 'var $activity not valid');

?>

<header class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <h1 class="mb-0">Ultimi accessi</h1>
    <div class="d-flex flex-wrap gap-2">
        <a  href="<?= $P ?>/user/all"
            class="btn btn-outline-secondary"
            title="Apri la lista degli utenti"
        >
            <i  class="bi bi-people me-2"
                aria-hidden="true"
            ></i>
            Tutti gli utenti
        </a>
        <?php if ($activity !== []) {
            $tableId = 'activity';
            $sheetName = 'Accessi';
            require __DIR__ . '/ExportTable.php';
        } ?>
    </div>
</header>
<?php
$show_accounts = true;
require __DIR__ . '/LoginRender.php';
?>
