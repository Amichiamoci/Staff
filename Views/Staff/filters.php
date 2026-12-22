<?php

assert(isset($parish_id, $year, $parishes, $editions));
assert(is_int($parish_id) && is_int($year) && is_array($parishes) && is_array($editions));

?>
<div class="row g-2 mb-3">
    <div class="col-sm-8">
        <div class="form-floating">
            <select
                id="parrocchia-selector"
                class="form-select"
            >
                <?php foreach ($parishes as $parish) { ?>
                    <option
                        value="<?= $parish->Id ?>"
                        <?= $parish->Id === $parish_id ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($parish->Name) ?>
                    </option>
                <?php } ?>
            </select>
            <label for="parrocchia-selector">Parrocchia</label>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="form-floating">
            <select
                id="anno-selector"
                class="form-select"
            >
                <?php foreach ($editions as $item) { ?>
                    <option
                        value="<?= $item->Year ?>"
                        <?= $item->Year === $year ? 'selected' : '' ?>
                    >
                        <?= $item->Year ?>
                    </option>
                <?php } ?>
            </select>
            <label for="anno-selector">Edizione</label>
        </div>
    </div>
</div>
<script>
    $('#parrocchia-selector, #anno-selector').on('change', function () {
        window.location.replace('?' + $.param({
            parish: $('#parrocchia-selector').val(),
            year: $('#anno-selector').val()
        }));
    });
</script>
