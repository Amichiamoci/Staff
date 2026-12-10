<?php

use Amichiamoci\Models\User;

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($user) && $user instanceof User, 'var $user not valid');
if (!isset($editions))
    $editions = [];
if (!isset($parishes))
    $parishes = [];

$render_async_card =function (
    string $title,
    string $jsonBase,
    string $mapperJsName,
    string $nothingFoundHTML = '',
    ?string $icon = null,
    string $type = 'list',
    ?string $cardLink = null,
    bool $parishSelection = false,
    bool $yearSelection = true,
) use ($user, $P, $editions, $parishes) {

    if ($parishSelection)
        assert(count($parishes) > 0, 'var $parishes not set or empty');
    if ($yearSelection)
        assert(count($editions) > 0, 'var $editions not set or empty');

    $render = [
        'list' => function (int $id): void {
            ?>
                <ul class="list-group-flush p-0 w-100 h-auto"
                    id="<?= $id ?>-list"
                ></ul>
            <?php
        },
        'pie-chart' => function (int $id): void {
            ?>
                <canvas
                    class="m-auto w-auto h-auto"
                    style="max-height: 100%;"
                    id="<?= $id ?>-canvas"
                    oncontextmenu="return false"
                ></canvas>
            <?php
        },
        'chart' => function (int $id): void {
            ?>
                <canvas
                    class="m-auto w-auto h-auto"
                    style="max-height: 100%;"
                    id="<?= $id ?>-canvas"
                    oncontextmenu="return false"
                ></canvas>
                <p  class="text-body-secondary small mb-0"
                    id="<?= $id ?>-status"
                    role="status"
                ></p>
            <?php
        }
    ];

    $id = crc32($title);
    assert(array_key_exists($type, $render), 'Invalid $type.');
?>

<article class="card shadown-sm">
    <header class="card-header d-flex align-items-center gap-2 mb-0 user-select-none">
        <?php if (!empty($icon)) { ?>
            <i class="<?= $icon ?>" aria-hidden="true"></i>
        <?php } ?>

        <strong>
            <?= htmlspecialchars($title) ?>
        </strong>


        <?php if ($yearSelection) { ?>
            <div class="px-2 m-0">
                <label for="<?= $id ?>-edition" class="visually-hidden">
                    Edizione
                </label>
                <select id="<?= $id ?>-edition" class="form-select form-select-sm">
                    <?php foreach ($editions as $edition) { ?>
                        <option value="<?= $edition->Year ?>">
                            <?= $edition->Year ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
        <?php } ?>

        <?php if (isset($cardLink)) { ?>
            <a  href="<?= $P . $cardLink ?>"
                class="ms-auto flex-shrink-0 link-underline link-underline-opacity-0"
                title="Riepilogo"
            >
                <i class="bi bi-box-arrow-up-right"></i>
                <span class="visually-hidden">Vai ai dettagli</span>
            </a>
        <?php } ?>
    </header>

    <?php if ($parishSelection) { ?>
        <div class="d-flex flex-wrap align-items-left px-2 pt-2 user-select-none">
            <div class="form-floating m-0">
                <select id="<?= $id ?>-parish" class="form-select form-select-sm">
                    <?php foreach ($parishes as $parish) { ?>
                        <option 
                            value="<?= $parish->Id ?>" 
                            <?= ($parish->Id === $user->Parish->Id) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($parish->Name) ?>
                        </option>
                    <?php } ?>
                </select>
                <label for="<?= $id ?>-parish">
                    Parrocchia
                </label>
            </div>
        </div>
    <?php } ?>

    <div 
        class="card-body overflow-x-hidden overflow-y-auto" 
        style="max-height: 250px;"
        id="<?= $id ?>"
    >
        <?php $render[$type]($id); ?>
    </div>

    <?php 
    if ($type === 'chart' || $type === 'pie-chart') {
        require_once dirname(__DIR__, 2) . '/Shared/Chart.js.php';
    } 
    ?>

    <script>
        (async () => {
            const ID = <?= json_encode($id, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
            const $card =    $(`#${ID}`);
            const $list =    $(`#${ID}-list`);
            const $canvas =  $(`#${ID}-canvas`);
            const $status =  $(`#${ID}-status`);
            const $parish =  $(`#${ID}-parish`);
            const $edition = $(`#${ID}-edition`);

            let chart = null;

            async function loadData() {
                const url = new URL(window.location.protocol  + '//' + window.location.host + '<?= $P . $jsonBase ?>');
                <?php if ($parishSelection) { ?>
                    url.searchParams.append('parish', $parish.val());
                <?php } ?>
                <?php if ($yearSelection) { ?>
                    url.searchParams.append('year', $edition.val());
                <?php } ?>

                let data;

                try {
                    data = await $.getJSON(url);
                    if (!data) {
                        throw Error('Load failed');
                    }
                } catch {
                    $card.html('<span class="user-select-none text-danger">Impossibile reperire i dati</span>');
                    chart = null;
                    return;
                }

                <?php if ($type === 'list') { ?>
                    if (data.length === 0) {
                        $list.html('<?= $nothingFoundHTML ?>');
                        return;
                    }

                    $list.empty();
                    for (const item of data) {
                        $list.append(<?= $mapperJsName ?>(item));
                    }
                <?php } elseif ($type === 'pie-chart') { ?>
                    chart?.destroy();
                    chart = <?= $mapperJsName ?>(data, $canvas);
                <?php } else { ?>
                    chart?.destroy();
                    chart = <?= $mapperJsName ?>(data, $canvas, $status);
                <?php } ?>
            }

            <?php if ($parishSelection) { ?>
                $parish.on('change', loadData);
            <?php } ?>
            <?php if ($yearSelection) { ?>
                $edition.on('change', loadData);
            <?php } ?>
            await loadData();
        })();
    </script>
</article>
<?php
};
