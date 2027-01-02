<?php
use Amichiamoci\Models\User;

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($user) && ($user instanceof User), 'var $user not valid');

assert(isset($participants) && is_array($participants), 'var $participants not valid');
assert(isset($parish_name, $year) && is_string($parish_name) && is_int($year));

$route = 'staff';
require __DIR__ . '/banner.php';
if ($user->Admin) {
    require __DIR__ . '/filters.php';
}

?>
<p>
    <?= htmlspecialchars($parish_name) ?> · <?= $year ?> · Partecipanti: <?= count($participants) ?>
</p>

<div class="container m-1">
    <div class="form-floating overflow-hidden">
        <input
            type="search"
            id="anagrafiche-search"
            class="form-control anagrafiche-search-input"
            list="anagrafiche-data-list"
            title="Cerca persona"
        >
        <label for="anagrafiche-search">Cerca nome, cognome, email o numero di telefono</label>
    </div>

    <datalist id="anagrafiche-data-list">
        <?php foreach ($participants as $person) {
            $keywords = explode(separator: ' ', string: $person->KeyWords());
            foreach ($keywords as $keyword) { ?>
                <option>
                    <?= htmlspecialchars(string: $keyword)?>
                </option>
            <?php } ?>
        <?php } ?>
    </datalist>
</div>

<div class="row">
    <?php foreach ($participants as $person) { ?>
        <div
            class="col col-xs-12 col-sm-6 col-lg-4 mb-2"
            data-keywords="<?= htmlspecialchars($person->KeyWords()) ?>"
        >
            <?php require dirname(path: __DIR__) . "/Shared/Person.php"; ?>
        </div>
    <?php } ?>
</div>

<script>
    (() => {
        const $people = $('[data-keywords]');
        var search_timeout_id = 0;
        function HighLightSearch(str) {
            if (search_timeout_id !== 0) {
                clearTimeout(search_timeout_id);
            }
            search_timeout_id = setTimeout(s => {
                HighLightEntity(s);
                // We reached the end
                search_timeout_id = 0;
            }, 100, str);
        }

        function HighLightEntity(str) {
            if (typeof str !== 'string' || str.length === 0) {
                $people.removeClass('d-none');
                return;
            }

            function filter_term(s) {
                return s.length > 0 && s !== '/' && s !== '\\' && s !== '|';
            }

            const search_terms = str.toLowerCase().split(' ').filter(filter_term);
            if (search_terms.length === 0) {
                $people.removeClass('d-none');
                return;
            }

            $people.each(function () {
                const $person = $(this);
                const keywords = $person.attr('data-keywords').toLowerCase().split(' ').filter(filter_term);
                if (keywords.length === 0) {
                    $person.addClass('d-none');
                    return;
                }

                const active_search_terms = search_terms.filter(term => keywords.some(keyword => keyword.includes(term)));

                if (active_search_terms.length < search_terms.length) {
                    $person.addClass('d-none');
                } else {
                    $person.removeClass('d-none');
                }
            });
        }

        $('input.anagrafiche-search-input').on('input change paste', function () {
            HighLightSearch($(this).val());
        });
    })();
</script>
