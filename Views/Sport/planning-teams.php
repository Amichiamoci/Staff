<?php

use Amichiamoci\Models\Team;

assert(isset($P, $match) && is_string($P) && is_array($match));
?>
<button
    type="button"
    data-planning-match="<?= $P ?>/sport/match_card?id=<?= (int)$match['id'] ?>"
    class="btn btn-link p-0 border-0 text-start text-reset text-decoration-none"
    aria-controls="planning-match-dialog"
    aria-haspopup="dialog"
    title="Apri la partita <?= htmlspecialchars($match['home'] . ' - ' . $match['away']) ?>"
>
    <?php if (isset($match['icon'])) { ?>
        <span title="<?= htmlspecialchars($match['sport_name']) ?>"><?= htmlspecialchars($match['icon']) ?></span>
    <?php } ?>
<?php foreach (['home', 'away'] as $side) {
    $id = (int)$match[$side . '_id'];
    $won = (int)$match[$side . '_points'] >= 2;
    ?>
    <?= $side === 'away' ? ' - ' : '' ?><span class="<?= $won ? 'fw-bold text-decoration-underline' : '' ?>"><?= htmlspecialchars(Team::planningName($id, $match[$side])) ?></span>
<?php } ?>
</button>
