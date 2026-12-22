<?php

use Amichiamoci\Models\{Participant, User};

assert(isset($parishes)     && is_array($parishes),     'var $parishes not valid');
assert(isset($sport)        && is_array($sport),        'var $sport not valid');
assert(isset($editions)     && is_array($editions),     'var $editions not valid');
assert(isset($members)      && is_array($members),      'var $members not valid');
assert(isset($user)         && ($user instanceof User), 'var $user not valid');
assert(isset($P)            && is_string($P),           'var $P not valid');
assert(isset($title)        && is_string($title),       'var $title not valid');
assert(isset($participants) && is_array($participants), 'var $participants not valid');
assert(isset($parish)       && is_int($parish),         'var $parish not valid');
assert(isset($edition)      && is_int($edition),        'var $edition not valid');

$name ??= '';
$team_sport_id ??= 0;

$participants_by_parish = array_reduce(
    array: $participants,
    callback: function (array $carry, Participant $i): array {
      $carry[$i->Parish->Id][] = $i;
      return $carry;
    },
    initial: [],
);
if (empty($id)) {
    $parish_id = $parish;
    $year = $edition;
    $route = 'teams/new';
    $teams_enabled = true;
    require dirname(__DIR__) . '/Staff/banner.php';
} else { ?>
    <h1>
        <?= htmlspecialchars(string: $title) ?>
    </h1>
<?php } ?>

<form
    method="post"
    action="<?= $P ?>/teams/new"
>
    <?php if (!empty($id)) { ?>
        <input
            type="hidden"
            name="id"
            value="<?= (int)$id ?>"
        >
    <?php } ?>

    <div class="form-floating mb-3">
        <input
            required
            type="text"
            maxlength="128"
            class="form-control"
            id="name"
            name="name"
            value="<?= htmlspecialchars(string: $name) ?>"
        >
        <label for="name">Nome</label>
        <div class="invalid-feedback">
            Per favore, immetti un nome per la squadra
        </div>
        <div class="form-text user-select-none ms-2">
            NON è necessario che includa sport o nome della parrocchia
        </div>
    </div>

    <div class="form-floating mb-3">
        <select
            required
            class="form-control"
            id="parish"
            name="parish"
        >
            <?php foreach ($parishes as $p) { ?>
                <option
                    value="<?= $p->Id ?>"
                    <?= ($p->Id === $parish) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(string: $p->Name) ?>
                </option>
            <?php } ?>
        </select>
        <label for="parish">Parrocchia</label>
        <div class="invalid-feedback">
            Per favore, scegli una tra le parrocchie proposte
        </div>
        <div class="form-text user-select-none ms-2">
            Una squadra appartiene ad UNA SOLA PARROCCHIA.
            Nonostante ciò, è possibile inserire membri iscritti anche per altre parrocchie.
        </div>
    </div>

    <div class="form-floating mb-3">
        <select
            required
            class="form-control"
            id="sport"
            name="sport"
        >
            <option value="">Scegli uno sport</option>
            <?php foreach ($sport as $s) { ?>
                <option
                    value="<?= $s->Id ?>"
                    <?= $s->Id === $team_sport_id ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(string: $s->Name) ?>
                </option>
            <?php } ?>
        </select>
        <label for="sport">Sport</label>
        <div class="invalid-feedback">
            Per favore, scegli uno  sport
        </div>
    </div>

    <?php if ($user->Admin && empty($id)) { ?>
        <div class="form-floating mb-3">
            <select
                required
                class="form-control"
                id="edition"
                name="edition"
            >
                <?php foreach ($editions as $e) { ?>
                    <option
                        value="<?= $e->Year ?>"
                        <?= ($e->Year === $edition) ? 'selected' : '' ?>
                    >
                        <?= $e->Year ?>: <?= htmlspecialchars(string: $e->Motto) ?>
                    </option>
                <?php } ?>
            </select>
            <label for="edition">Edizione</label>
        </div>
    <?php } else { ?>
        <input
            type="hidden"
            name="edition"
            value="<?= $edition ?>"
        >
    <?php } ?>

    <div class="form-floating mb-3">
        <textarea
            class="form-control"
            id="coaches"
            name="coaches"
            style="resize: none;"
            rows="3"
            placeholder="Nome1 Cognome1, Nome2 Cognome2"
        ><?= (isset($coaches) && is_string(value: $coaches)) ? htmlspecialchars(string: $coaches) : '' ?></textarea>
        <label for="coaches">Referenti squadra (elencare separati da virgola o andando a capo)</label>
        <div class="invalid-feedback">
            Per favore, indica dei referenti
        </div>
        <div class="form-text user-select-none ms-2">
            NON è necessario indicare gli STAFF in questa lista.
        </div>
    </div>

    <h3>
        Membri
    </h3>
    <ul class="list-group overflow-y-scroll mb-3"
        style="max-height: 300px;"
    >
        <?php foreach (array_keys(array: $participants_by_parish) as $parish_id) { ?>
            <li class="list-group-item user-select-none"
                id="parish-<?= $parish_id ?>"
            >
                <strong>
                    <?= htmlspecialchars(
                        string: $participants_by_parish[$parish_id][0]->Parish->Name)
                    ?>
                </strong>
            </li>
            <?php foreach ($participants_by_parish[$parish_id] as $participant) { ?>
                <li class="list-group-item user-select-none">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            class="form-check-input"
                            name="members[]"
                            id="member-<?= $participant->PersonId ?>"
                            value="<?= $participant->PersonId ?>"
                            <?= 
                                in_array(needle: $participant->PersonId, haystack: $members) ?
                                'checked' : '' 
                            ?>
                        >
                        <label
                            for="member-<?= $participant->PersonId ?>"
                            class="form-check-label"
                        >
                            <?= htmlspecialchars(string: $participant->Name) ?>
                        </label>
                    </div>
                </li>
            <?php } ?>
        <?php } ?>
    </ul>

    <div class="col-12 mt-2">
        <button
            class="btn btn-primary"
            type="submit"
            title="Salva squadra"
        >
            <?php if (empty($id)) { ?>
                Crea
            <?php } else { ?>
                Aggiorna
            <?php } ?>
        </button>
    </div>
</form>

<script>
    (() => {
        const $group = $('#parish-<?= $parish ?>');
        if ($group.length) {
            $group.parent().scrollTop($group.position().top - $group.parent().position().top);
        }
    })()
</script>
