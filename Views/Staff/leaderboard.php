<?php
use Amichiamoci\Models\User;

assert(isset($editions) && is_array($editions), 'var $editions not valid');
assert(isset($year) && is_int($year), 'var $year not valid');
assert(isset($user) && ($user instanceof User), 'var $user not valid');

assert(isset($standings) && is_array($standings), 'var $standings not valid');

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

<h2>
    Punteggi per parrocchia <?= $year ?>
</h2>

<table class="table table-striped border border-1">
    <thead>
        <tr>  
            <th>
                Parrocchia
            </th>
            <th>
                Punti
            </th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($standings as $score) { ?>
            <tr>
                <td>
                    <?= htmlspecialchars(string: $score->Parish->Name) ?>
                </td>
                <td>
                    <?php if ($user->Admin) { ?>
                        <input
                            type="number"
                            data-church="<?= $score->Parish->Id ?>"
                            data-edition="<?= $score->Year ?>"
                            value="<?= empty($score->Score) ? '' : htmlspecialchars(string: $score->Score) ?>"
                            class="form-control church-score-update"
                        >
                    <?php } else { ?>
                        <output class="font-monospace">
                            <?= empty($score->Score) ? '' : htmlspecialchars(string: $score->Score) ?>
                        </output>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </tbody>
</table>
<script>
    $('.church-score-update').on('input', function () {
        const $input = $(this);
        const result = $input.val();
        const church = $input.attr('data-church');
        const edition = $input.attr('data-edition');
        
        if ($input.attr('data-timeout') != '')
        {
            clearTimeout($input.attr('data-timeout'));
        }

        const id = setTimeout(function () {
            $input.prop('disabled', true);
            $.ajax({
                method: 'POST',
                url: BasePath + '/staff/church_leaderboard_edit',
                data: {
                    'score': result,
                    'church': church,
                    'edition': edition,
                },
            }).done(function() {
                $input.attr('data-timeout', '');
                $input.prop('disabled', false);

                // Signal the user of the sync ended
                $input.addClass('is-valid');
                $input.removeClass('is-invalid');
                setTimeout(function () {
                    $input.removeClass('is-valid');
                }, 2000);
            }).fail(function(err) {
                $input.attr('data-timeout', '');
                $input.prop('disabled', false);
                console.log(`Something went wrong: ${err.status}`);
                
                const response = err.responseJSON;
                if (response && response.message)
                {
                    alert(response.message);
                }
            });
        }, 500);
        $input.attr('data-timeout', id);
    });
</script>