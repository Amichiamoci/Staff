<?php

use Amichiamoci\Utils\ExternalAssets;

assert(isset($tableId) && is_string($tableId));
assert(isset($sheetName) && is_string($sheetName));

ExternalAssets::sheetJS();
?>
<button
    type="button"
    class="btn btn-success"
    id="export-table"
    aria-controls="<?= htmlspecialchars($tableId) ?>"
    data-sheet="<?= htmlspecialchars($sheetName) ?>"
    title="Scarica la tabella in formato Excel"
>
    <i  class="bi bi-file-earmark-excel me-1"
        aria-hidden="true"
    ></i>
    Esporta XLSX
</button>
<script>
    $(function () {
        $('#export-table').on('click', function () {
            const table = document.getElementById(this.getAttribute('aria-controls'));
            const sheet = $(this).data('sheet');
            const workbook = XLSX.utils.table_to_book(table, { sheet, raw: true });
            XLSX.writeFile(workbook, sheet + '.xlsx');
        });
    });
</script>
