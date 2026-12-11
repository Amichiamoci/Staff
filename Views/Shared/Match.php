<?php

use Amichiamoci\Models\{MatchGame, Score, User};

assert(isset($user) && ($user instanceof User), 'var $user not valid');
assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($match) && ($match instanceof MatchGame), 'var $match not valid');
assert(isset($fields) && is_array($fields), 'var $fields not valid');
assert(isset($match_csrf_token) && is_string($match_csrf_token));

$sport = $match->getSport();
$today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Y-m-d');
$winner = $match->SquadraVincitriceATavolino();
$missingPastResult = $match->Date !== null && $match->Date < $today && $match->ForfeitWinnerTeamId === null
    && !array_any($match->Scores, static fn(Score $score): bool => $score->Home !== '' && $score->Away !== '');
?>

<article
    class="card<?= $missingPastResult ? ' border-warning' : '' ?>"
    id="match-<?= $match->Id ?>"
    data-match-csrf="<?= htmlspecialchars($match_csrf_token) ?>"
    data-match-date="<?= htmlspecialchars($match->Date ?? '') ?>"
    data-match-today="<?= htmlspecialchars($today) ?>"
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
        </div>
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
    </header>
    <?php if ($match->ForfeitWinnerTeamId === null) { ?>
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
                <?= htmlspecialchars($match->Home->normalizedName()) ?>
            </a>
            <span class="text-secondary">–</span>
            <a  href="<?= $P ?>/teams/details?id=<?= $match->Away->Id ?>"
                class="text-reset fw-semibold link-underline link-underline-opacity-0"
                title="Vedi la distinta di <?= htmlspecialchars($match->Away->Name) ?>"
            >
                <?= htmlspecialchars($match->Away->normalizedName()) ?>
                <i  class="bi bi-clipboard2-pulse text-primary"
                    aria-hidden="true"
                ></i>
            </a>
        </div>

        <div class="d-grid gap-2 mb-3">
            <div class="form-floating">
                <input
                    type="date"
                    id="match-date-<?= $match->Id ?>"
                    class="form-control match-date-selector"
                    placeholder="Data"
                    data-match="<?= $match->Id ?>"
                    value="<?= $match->Date ? htmlspecialchars(string: $match->Date) : '' ?>"
                    title="Imposta la data della partita"
                >
                <label for="match-date-<?= $match->Id ?>">Data</label>
            </div>

            <div class="form-floating">
                <input
                    type="time"
                    class="form-control match-time-selector"
                    id="match-time-<?= $match->Id ?>"
                    placeholder="Ora"
                    data-match="<?= $match->Id ?>"
                    value="<?= $match->Time ? htmlspecialchars(string: $match->Time) : '' ?>"
                    step="1"
                    title="Imposta l'orario della partita"
                >
                <label for="match-time-<?= $match->Id ?>">Ora</label>
            </div>

            <div class="form-floating">
                <select
                    data-match="<?= $match->Id ?>"
                    class="match-field-selector form-select"
                    id="match-field-<?= $match->Id ?>"
                    title="Imposta il campo della partita"
                >
                    <option value="">Nessun campo</option>
                    <?php foreach ($fields as $field) { ?>
                        <option
                            value="<?= $field->Id ?>"
                            <?= (isset($match->Field) && $match->Field->Id === $field->Id) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars(string: $field->normalizedName()) ?>
                        </option>
                    <?php } ?>
                </select>
                <label for="match-field-<?= $match->Id ?>">Campo</label>
            </div>
        </div>

        <dl class="row">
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
                            </li>
                        <?php } ?>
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
                    </ul>
                <?php } ?>
                <?php if ($match->ForfeitWinnerTeamId === null && $match->Date === $today) { ?>
                    <template data-board-template>
                        <?php require dirname(__DIR__) . '/Sport/match_results.php'; ?>
                    </template>
                <?php } ?>
            </dd>
        </dl>
    </div>
    <?php require __DIR__ . '/ForfeitMatch.php'; ?>
</article>
