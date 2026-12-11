<?php

assert(isset($year, $editions) && is_int($year) && is_array($editions));
$panels = array_column($sports ?? [], 'Name', 'Id');
?>
<div class="input-group mb-3">
    <button
        type="button"
        class="btn dropdown-toggle"
        data-bs-toggle="dropdown"
        aria-expanded="false"
        title="Seleziona l’edizione"
    >
        Edizione <?= $year ?>
    </button>
    <ul class="dropdown-menu">
        <?php foreach ($editions as $edition) { ?>
            <li>
                <a  class="dropdown-item <?= $edition->Year === $year ? 'active' : '' ?>"
                    href="?year=<?= $edition->Year ?><?= !isset($sport) ? '' : '&amp;sport=' . $sport ?>"
                    aria-current="<?= $edition->Year === $year ? 'page' : 'false' ?>"
                    title="Consulta l’edizione <?= $edition->Year ?>"
                >
                    <?= $edition->Year ?>
                </a>
            </li>
        <?php } ?>
    </ul>
    <?php if (isset($sports) && $sports) { ?>
        <button
            type="button"
            class="btn dropdown-toggle"
            data-bs-toggle="dropdown"
            aria-expanded="false"
            title="Seleziona uno sport"
        >
            <?= htmlspecialchars($panels[$sport] ?? 'Sport') ?>
        </button>
        <ul class="dropdown-menu">
            <?php foreach ($panels as $id => $label) { ?>
                <li>
                    <a  class="dropdown-item <?= $id === ($sport ?? '') ? 'active' : '' ?>"
                        href="?year=<?= $year ?>&amp;sport=<?= $id ?>"
                        aria-current="<?= $id === ($sport ?? '') ? 'page' : 'false' ?>"
                        title="Mostra <?= htmlspecialchars($label) ?>"
                    >
                        <?= htmlspecialchars($label) ?>
                    </a>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>
