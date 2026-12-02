<?php
use Amichiamoci\Models\{ParticipationIssue, User};

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($user) && ($user instanceof User), 'var $user not valid');

assert(isset($participants) && is_array($participants), 'var $participants not valid');
assert(isset($participant_issues) && is_array($participant_issues), 'var $participant_issues not valid');

?>

<?php if ($user->Admin) { ?>
    <div class="input-group mb-2">
        <select
            id="parrocchia-selector"
            class="form-control"
        >
            <?php foreach ($parishes as $parish) { ?>
                <option
                    value="<?= $parish->Id ?>"
                    <?= ($parish->Id === $parish_id) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(string: $parish->Name) ?>
                </option>
            <?php } ?>
        </select>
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
            const $select_parish = $('#parrocchia-selector');
            const $select_year = $('#anno-selector');
            const f = () => {
                const p = Number($select_parish.val());
                const a = Number($select_year.val());
                $select_parish.off('change', f);
                $select_year.off('change', f);
                window.location.replace(`?church=${p}&year=${a}`);
            };
            $select_parish.on('change', f);
            $select_year.on('change', f);
        })();
    </script>
<?php } ?>

<?php if (count(value: $participant_issues) > 0) { ?>
    <h2 class="h1 text-warning">
        Problemi iscrizioni (<?= count(value: $participant_issues) ?>/<?= count(value: $participants) ?>)
    </h2>
    <div class="row">
        <?php foreach ($participant_issues as $issue) {
            if (!($issue instanceof ParticipationIssue))
                continue;    
        ?>
            <div class="col col-xs-12 col-sm-6 col-lg-4 mb-2">
                <div class="card">
                    <div class="card-header">
                        <strong>
                            <?= htmlspecialchars(string: $issue->Name) ?>
                        </strong>

                        <?php if ($issue->Sex === 'M') { ?>
                            <i class="bi bi-gender-male text-end"></i>
                        <?php } elseif ($issue->Sex === 'F') { ?>
                            <i class="bi bi-gender-female text-end"></i>
                        <?php } ?>

                        <a  href="<?= $P ?>/staff/edit_anagrafica?id=<?= $issue->PersonId ?>"
                            class="link-underline link-underline-opacity-0 link-primary text-end"
                            title="Modifica <?= htmlspecialchars(string: $issue->Name) ?>"
                        >
                            <i class="bi bi-pencil-square"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        <dl class="row">
                            <?php if (isset($issue->Document)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Documento
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->Document) ?>
                                    <a  class="link-primary link-underline link-underline-opacity-0"
                                        title="Aggiungi documento"
                                        href="<?= $P ?>/staff/edit_anagrafica?id=<?= $issue->PersonId ?>"
                                    >
                                        Inserisci
                                    </a>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->DocumentExpiry)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Scadenza
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->DocumentExpiry) ?>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Guardian)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Tutore
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->Guardian) ?>
                                    <?php if ($user->Admin) { ?>
                                        <a  class="link-primary link-underline link-underline-opacity-0"
                                            title="Aggiungi certificato"
                                            href="<?= $P ?>/staff/modifica_iscrizione?year=<?= $issue->Year ?>&amp;person_id=<?= $issue->PersonId ?>"
                                        >
                                            Inserisci
                                        </a>
                                    <?php } ?>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Age)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Età
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->Age) ?>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Certificate)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Certificato
                                </dt>
                                <dd class="col-sm-8 text-danger">
                                    <?= htmlspecialchars(string: $issue->Certificate) ?>
                                    <?php if ($user->Admin) { ?>
                                        <a  class="link-primary link-underline link-underline-opacity-0"
                                            title="Aggiungi certificato"
                                            href="<?= $P ?>/staff/modifica_iscrizione?year=<?= $issue->Year ?>&amp;person_id=<?= $issue->PersonId ?>"
                                        >
                                            Inserisci
                                        </a>
                                    <?php } ?>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Email)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Email
                                </dt>
                                <dd class="col-sm-8 text-warning">
                                    <?= htmlspecialchars(string: $issue->Email) ?>
                                    <br>
                                    <a  class="link-primary link-underline link-underline-opacity-0"
                                        title="Aggiungi email"
                                        href="<?= $P ?>/staff/edit_anagrafica?id=<?= $issue->PersonId ?>"
                                    >
                                        Aggiungi
                                    </a>
                                </dd>
                            <?php } ?>
                            <?php if (isset($issue->Phone)) { ?>
                                <dt class="col-sm-4 text-nowrap">
                                    Telefono
                                </dt>
                                <dd class="col-sm-8 text-warning">
                                    <?= htmlspecialchars(string: $issue->Phone) ?>
                                </dd>
                            <?php } ?>
                        </dl>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
<?php } ?>

<h1>
    <?= count(value: $participants) ?> iscritti per il <?= date(format: 'Y') ?>
</h1>

<div class="container m-1">
    <div class="form-floating overflow-hidden">
        <input
            type="search"
            id="anagrafiche-search"
            class="form-control anagrafiche-search-input"
            list="anagrafiche-data-list"
            title="Cerca persona"
        >
        <label for="search">Cerca nome, cognome, email o numero di telefono</label>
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
            data-keywords="<?= $person->KeyWords() ?>"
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
