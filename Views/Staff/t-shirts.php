<?php
use Amichiamoci\Models\User;

assert(isset($editions) && is_array($editions), 'var $editions not valid');
assert(isset($year) && is_int($year), 'var $year not valid');
assert(isset($user) && ($user instanceof User), 'var $user not valid');

assert(isset($summary) && is_array($summary), 'var $summary not valid');
assert(isset($full_list) && is_array($full_list), 'var $full_list not valid');
?>

<?php if ($user->Admin) { ?>
    <div class="input-group mb-2">
        <select
            id="anno-selector"
            class="form-control"
        >
            <?php foreach ($editions as $e) { ?>
                <option
                    value="<?= $e->Year ?>"
                    <?= ($e->Year === $year) ? 'selected' : '' ?>
                >
                    <?= $e->Year ?>
                </option>
            <?php } ?>
        </select>
    </div>
    <script>
        (() => {
            const $select_year = $('#anno-selector');
            const f = () => {
                const a = Number($select_year.val());
                $select_year.off('change', f);
                window.location.replace(`?year=${a}`);
            };
            $select_year.on('change', f);
        })();
    </script>
<?php } ?>

<h1>
    Lista delle maglie <?= $year ?>
</h1>
<p class="ps-1 pe-1">
    La lista è indicativa solo delle iscrizioni pervenute ad ora, non tiene quindi conto di eventuali 
    maglie "aggiuntive" che potrebbero essere necessarie.
</p>
<?php
    function canonical_columns(): array
    {
        return [
            "surname",
            "name",
            "parish",
            "color",
            "size",
            'xxs',
            'xs', 
            's', 
            'm',
            'l',
            'xl',
            'xxl',
            '3xl'
        ];
    }

    function column_score(string $str): int
    {
        if ($index = array_search(needle: strtolower(string: $str), haystack: canonical_columns()))
            return (int)$index;
        return -strlen(string: $str) - 1;
    }
    function render_table(array $data): void { ?>    
    <table class="table table-striped border border-1">
        <thead>
            <?php 
                $columns = [];
                if (count(value: $data) > 0)
                { 
                    $columns = array_keys($data[0]);
                    uasort(array: $columns, callback: function (string|int $left, string|int $right): int
                    {
                        return column_score(str: (string)$left) - column_score(str: (string)$right);
                    });
                ?>
                    <tr>
                        <?php foreach ($columns as $col) { ?>
                            <th>
                                <?= htmlspecialchars(string: $col) ?>
                            </th>
                        <?php } ?>
                    </tr>
                <?php
                } 
            ?>
        </thead>
        <tbody>
            <?php foreach ($data as $row) { ?>
                <tr>
                    <?php foreach ($columns as $col) { ?>
                        <td spellcheck="false"
                            contenteditable="true"
                            <?= (is_numeric(value: $row[$col])) ? 'pattern="[0-9]+"' : '' ?>
                        >
                            <?= htmlspecialchars(string: $row[$col]) ?>
                        </td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </tbody>
    </table>
<?php }

render_table(data: $summary);
render_table(data: $full_list);