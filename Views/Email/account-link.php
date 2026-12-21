<?php

assert(isset($url, $action) && is_string($url) && is_string($action));
$link = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<table
    role="presentation"
    cellspacing="0"
    cellpadding="0"
    style="margin: 0 auto; border-collapse: separate;"
>
    <tr>
        <td style="background-color: #155e75; border-radius: 8px; text-align: center; mso-padding-alt: 14px 22px;">
            <a  href="<?= $link ?>"
                title="<?= htmlspecialchars($action) ?>"
                style="display: inline-block; padding: 14px 22px; color: #ffffff; font-weight: bold; text-decoration: none; line-height: 1.4;"
            >
                <?= htmlspecialchars($action) ?>
            </a>
        </td>
    </tr>
</table>
<p style="margin: 20px 0; padding: 12px 16px; border-left: 3px solid #155e75; background-color: #edf7fa; color: #173c4a; font-size: 14px;">
    Il link è valido per <strong>2 ore</strong> e può essere usato <strong>una sola volta</strong>.
    Non condividerlo con nessuno.
</p>
<p style="margin: 0 0 6px; color: #475569; font-size: 14px;">
    Se il pulsante non funziona, copia e incolla questo link nel browser.
</p>
<a  href="<?= $link ?>"
    title="<?= htmlspecialchars($action) ?>"
    style="color: #155e75; font-size: 14px; text-decoration: underline; word-break: break-all; overflow-wrap: anywhere;"
><?= $link ?></a>
