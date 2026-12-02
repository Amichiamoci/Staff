<?php

use Amichiamoci\Models\{MatchGame, Score, User};

assert(isset($user) && ($user instanceof User), 'var $user not valid');
assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($match) && ($match instanceof MatchGame), 'var $match not valid');
assert(isset($fields) && is_array($fields), 'var $fields not valid');

$can_edit = $user instanceof User;
if ($can_edit) {
    assert(isset($match_csrf_token) && is_string($match_csrf_token));
}
$sport = $match->getSport();
$today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Y-m-d');
$winner = $match->SquadraVincitriceATavolino();
$missingPastResult = $match->Date !== null && $match->Date < $today && $match->ForfeitWinnerTeamId === null
    && !array_any($match->Scores, static fn(Score $score): bool => $score->Home !== '' && $score->Away !== '');
?>

<article
    class="card<?= $missingPastResult ? ' border-warning' : '' ?>"
    id="match-<?= $match->Id ?>"
    <?php if ($can_edit) { ?>
        data-match-csrf="<?= htmlspecialchars($match_csrf_token) ?>"
        data-match-date="<?= htmlspecialchars($match->Date ?? '') ?>"
        data-match-today="<?= htmlspecialchars($today) ?>"
    <?php } ?>
>
    <header class="card-header d-flex align-items-start gap-2 user-select-none">
        <?php if ($user->Admin) { ?>
            <div class="small text-body-secondary font-monospace pt-1">#<?= $match->Id ?></div>
        <?php } ?>

        <span aria-hidden="true"><?= htmlspecialchars($sport->getIcon()) ?></span>

        <div class="flex-grow-1 text-break">
            <strong>
                <?= htmlspecialchars($sport->Name) ?>
            </strong>
            <?php if ($can_edit) { ?>
                <button
                    type="button"
                    class="btn btn-sm btn-link link-warning px-1 match-forfeit-trigger"
                    title="Gestisci il risultato a tavolino"
                    aria-label="Gestisci il risultato a tavolino"
                    aria-haspopup="dialog"
                    aria-controls="match-forfeit-<?= $match->Id ?>"
                >
                    <i  class="bi bi-flag"
                        aria-hidden="true"
                    ></i>
                </button>
            <?php } ?>
        </div>
        <?php if ($can_edit) { ?>
            <div class="d-flex align-items-center flex-shrink-0 gap-1">
                <a  href="#match-date-<?= $match->Id ?>"
                    class="btn btn-sm btn-link link-primary"
                    title="Vai ai campi di modifica della partita"
                    aria-label="Vai ai campi di modifica della partita"
                >
                    <i  class="bi bi-pencil-square"
                        aria-hidden="true"
                    ></i>
                </a>
                <?php if ($user->Admin) { ?>
                    <form
                        action="<?= $P ?>/sport/match_delete"
                        method="post"
                    >
                        <input
                            type="hidden"
                            name="match"
                            value="<?= $match->Id ?>"
                        >
                        <button
                            type="submit"
                            class="btn btn-sm btn-link link-danger"
                            title="Elimina la partita"
                            aria-label="Elimina la partita"
                            data-confirm="Sei sicuro di voler eliminare la partita? Tutti i risultati andranno persi"
                            data-confirm-btn="Sì, elimina"
                            data-cancel-btn="Annulla"
                        >
                            <i  class="bi bi-trash"
                                aria-hidden="true"
                            ></i>
                        </button>
                    </form>
                <?php } ?>
            </div>
        <?php } ?>
    </header>
    <?php if ($can_edit && $match->ForfeitWinnerTeamId === null) { ?>
        <a  href="<?= $P ?>/sport/match_results?match_id=<?= $match->Id ?>"
            class="btn btn-primary rounded-0 w-100"
            title="Apri il segnapunti"
            data-no-swup
            data-board-open
            aria-haspopup="dialog"
            <?= $match->Date !== $today ? 'hidden' : '' ?>
        >
            <i  class="bi bi-clipboard-plus"
                aria-hidden="true"
            ></i>
            Segnapunti
        </a>
    <?php } ?>
    <div class="card-body">
        <div class="card-title text-center text-break">
            <a  href="<?= $P ?>/teams/details?id=<?= $match->Home->Id ?>"
                class="text-reset fw-semibold link-underline link-underline-opacity-0"
                title="Vedi la distinta di <?= htmlspecialchars($match->Home->Name) ?>"
            >
                <i  class="bi bi-clipboard2-pulse text-primary"
                    aria-hidden="true"
                ></i>
                <?= htmlspecialchars($match->Home->Name) ?>
            </a>
            <span class="text-secondary">–</span>
            <a  href="<?= $P ?>/teams/details?id=<?= $match->Away->Id ?>"
                class="text-reset fw-semibold link-underline link-underline-opacity-0"
                title="Vedi la distinta di <?= htmlspecialchars($match->Away->Name) ?>"
            >
                <?= htmlspecialchars($match->Away->Name) ?>
                <i  class="bi bi-clipboard2-pulse text-primary"
                    aria-hidden="true"
                ></i>
            </a>
        </div>

        <dl class="row">
            <dt
                class="col-sm-4"
                id="match-date-label-<?= $match->Id ?>"
            >
                Data
            </dt>
            <dd class="col-sm-8">
                <?php if ($can_edit) { ?>
                    <input
                        type="date"
                        id="match-date-<?= $match->Id ?>"
                        class="form-control match-date-selector"
                        aria-labelledby="match-date-label-<?= $match->Id ?>"
                        data-match="<?= $match->Id ?>"
                        value="<?= $match->Date ? htmlspecialchars(string: $match->Date) : '' ?>"
                        title="Imposta la data della partita"
                    >
                <?php } else { ?>
                    <?php if (isset($match->Date)) { ?>
                        <?= htmlspecialchars(string: $match->Date) ?>
                    <?php } else { ?>
                        <span class="text-warning">
                            Da definire
                        </span>
                    <?php } ?>
                <?php } ?>
            </dd>

            <dt
                class="col-sm-4"
                id="match-time-label-<?= $match->Id ?>"
            >
                Ora
            </dt>
            <dd class="col-sm-8">
                <?php if ($can_edit) { ?>
                    <input
                        type="time"
                        class="form-control match-time-selector"
                        aria-labelledby="match-time-label-<?= $match->Id ?>"
                        data-match="<?= $match->Id ?>"
                        value="<?= $match->Time ? htmlspecialchars(string: $match->Time) : '' ?>"
                        step="1"
                        title="Imposta l'orario della partita"
                    >
                <?php } else { ?>
                    <?php if (isset($match->Time)) { ?>
                        <?= htmlspecialchars(string: $match->Time) ?>
                    <?php } else { ?>
                        <span class="text-warning">
                            Da definire
                        </span>
                    <?php } ?>
                <?php } ?>
            </dd>

            <dt
                class="col-sm-4"
                id="match-field-label-<?= $match->Id ?>"
            >
                Campo
            </dt>
            <dd class="col-sm-8">
                <?php if ($can_edit) { ?>
                    <select
                        data-match="<?= $match->Id ?>"
                        class="match-field-selector form-select"
                        aria-labelledby="match-field-label-<?= $match->Id ?>"
                        title="Imposta il campo della partita"
                    >
                        <option value="">Nessun campo</option>
                        <?php foreach ($fields as $field) { ?>
                            <option
                                value="<?= $field->Id ?>"
                                <?= (isset($match->Field) && $match->Field->Id === $field->Id) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars(string: $field->Name) ?>
                            </option>
                        <?php } ?>
                    </select>
                <?php } else { ?>
                    <?php if (isset($match->Field)) { ?>
                        <?= htmlspecialchars(string: $match->Field->Name) ?>
                    <?php } else { ?>
                        <span class="text-warning">
                            Non ancora specificato
                        </span>
                    <?php } ?>
                <?php } ?>
            </dd>

            <dt class="col-sm-4">
                Risultato
            </dt>
            <dd
                class="col-sm-8"
                data-match-results
            >
                <?php if ($match->ForfeitWinnerTeamId !== null) { ?>
                    <p class="fw-semibold mb-2">
                        A tavolino
                        <?php if ($winner !== null) { ?>
                            · Vince <?= htmlspecialchars($winner->Name) ?>
                        <?php } ?>
                    </p>
                <?php } else { ?>
                    <ul class="list-group-flush m-0 p-0"
                        data-match="<?= $match->Id ?>"
                    >
                        <?php foreach ($match->Scores as $score) { ?>
                            <li class="list-group-item"
                                data-result="<?= $score->Id ?>"
                                <?= $score->Home !== '' && $score->Away !== '' ? 'data-saved-score' : '' ?>
                            >
                                <?php if ($can_edit) { ?>
                                    <div class="input-group mb-2">
                                        <input
                                            type="text"
                                            data-result="<?= $score->Id ?>"
                                            class="form-control match-result-edit"
                                            pattern="[0-9]{1,8}\s{0,}-\s{0,}[0-9]{1,8}"
                                            aria-label="Punteggio casa e ospiti"
                                            placeholder="0 - 0"
                                            value="<?= htmlspecialchars(string: (string)$score) ?>"
                                        >
                                        <button
                                            type="button"
                                            class="btn btn-outline-danger match-result-remove"
                                            data-result="<?= $score->Id ?>"
                                            title="Rimuovi punteggio"
                                            aria-label="Rimuovi punteggio"
                                        >
                                            <i  class="bi bi-trash3"
                                                aria-hidden="true"
                                            ></i>
                                        </button>
                                    </div>
                                <?php } else { ?>
                                    <?= htmlspecialchars((string)$score) ?>
                                <?php } ?>
                            </li>
                        <?php } ?>
                        <?php if ($can_edit) { ?>
                            <li class="list-group-item">
                                <button
                                    type="button"
                                    class="btn btn-primary w-100 match-result-add"
                                    title="Aggiungi risultato"
                                    data-match="<?= $match->Id ?>"
                                    <?= $sport->singleResult() ? 'data-single-result' : '' ?>
                                    <?= $sport->singleResult() && $match->Scores !== [] ? 'disabled' : '' ?>
                                >
                                    <i  class="bi bi-plus"
                                        aria-hidden="true"
                                    ></i>
                                    Aggiungi risultato
                                </button>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
                <?php if ($can_edit && $match->ForfeitWinnerTeamId === null && $match->Date === $today) { ?>
                    <template data-board-template>
                        <?php require dirname(__DIR__) . '/Sport/match_results.php'; ?>
                    </template>
                <?php } ?>
            </dd>
        </dl>
    </div>
    <?php if ($can_edit) { ?>
        <?php require __DIR__ . '/ForfeitMatch.php'; ?>
    <?php } ?>
</article>
