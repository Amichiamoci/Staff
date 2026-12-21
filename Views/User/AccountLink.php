<?php

use Amichiamoci\Models\User;

assert(isset($P, $user_info) && is_string($P) && $user_info instanceof User);

$name = $user_info->Person->Name . ' ' . $user_info->Person->Surname;

?>
<a  href="<?= $P ?>/user/view?id=<?= $user_info->Id ?>"
    title="Apri la scheda di <?= htmlspecialchars($name) ?>"
    class="<?= $user_info->IsBanned ? 'link-danger' : '' ?><?= $user_info->Admin ? '' : ' text-decoration-none' ?>"
>
    <?= htmlspecialchars($name) ?>
    <?php if ($user_info->IsBanned) { ?>
        <span class="visually-hidden">(Bloccato)</span>
    <?php } ?>
</a>
