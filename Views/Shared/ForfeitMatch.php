<?php

use Amichiamoci\Models\MatchGame;

assert(isset($P) && is_string($P));
assert(isset($match) && $match instanceof MatchGame);
assert(isset($match_csrf_token) && is_string($match_csrf_token));

$choices = [
    0 => 'Nessun risultato a tavolino',
    $match->Home->Id => 'Vince ' . $match->Home->Name,
    $match->Away->Id => 'Vince ' . $match->Away->Name,
];

?>

<dialog
    id="match-forfeit-<?= $match->Id ?>"
    class="match-forfeit bg-body text-body border rounded-3 p-3"
    aria-labelledby="match-forfeit-title-<?= $match->Id ?>"
>
    <h1
        class="h5"
        id="match-forfeit-title-<?= $match->Id ?>"
    >
        Risultato a tavolino
    </h1>
    <p class="text-break">
        <?= htmlspecialchars($match->Home->Name) ?> – <?= htmlspecialchars($match->Away->Name) ?>
    </p>
    <form
        method="post"
        action="<?= $P ?>/sport/match_results"
    >
        <input
            type="hidden"
            name="match_id"
            value="<?= $match->Id ?>"
        >
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($match_csrf_token) ?>"
        >
        <?php if (isset($match_forfeit_return)) { ?>
            <input
                type="hidden"
                name="return_calendar"
                value="<?= htmlspecialchars($match_forfeit_return) ?>"
            >
        <?php } ?>
        <div class="form-floating">
            <select
                class="form-select"
                id="match-forfeit-winner-<?= $match->Id ?>"
                name="winner_team_id"
                required
            >
                <?php foreach ($choices as $id => $label) { ?>
                    <option
                        value="<?= $id ?>"
                        <?= ($match->ForfeitWinnerTeamId ?? 0) === $id ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($label) ?>
                    </option>
                <?php } ?>
            </select>
            <label for="match-forfeit-winner-<?= $match->Id ?>">
                Esito
            </label>
        </div>
        <div class="d-flex flex-wrap justify-content-end gap-2 mt-3">
            <button
                type="button"
                class="btn btn-outline-secondary match-forfeit-cancel"
                title="Chiudi senza salvare il risultato a tavolino"
                autofocus
            >
                Annulla
            </button>
            <button
                type="submit"
                class="btn btn-primary"
                title="Salva o revoca il risultato a tavolino"
            >
                Salva esito
            </button>
        </div>
    </form>
</dialog>
