<?php
use Amichiamoci\Models\Email;

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($email) && $email instanceof Email, 'var $email not valid');
assert(isset($email_preview) && is_string($email_preview), 'var $email_preview not valid');

$route = '';
require __DIR__ . '/banner.php';

?>

<dl class="row">
    <dt class="col-sm-4">Destinatario</dt>
    <dd class="col-sm-8 text-break">
        <a  href="<?= $P ?>/email/history?recipient=<?= rawurlencode($email->Receiver) ?>"
            class="font-monospace"
            title="Mostra lo storico del destinatario"
        >
            <?= htmlspecialchars($email->Receiver) ?>
        </a>
    </dd>
    <dt class="col-sm-4 text-nowrap">
        Oggetto
    </dt>
    <dd class="col-sm-8">
        <?= htmlspecialchars(string: $email->Subject) ?>
    </dd>

    <dt class="col-sm-4 text-nowrap">
        <?php if ($email->Received) { ?>
            Inviata
        <?php } else { ?>
            Non ricevuta
        <?php } ?>
    </dt>
    <dd class="col-sm-8">
        <?= htmlspecialchars(string: $email->Sent) ?>
    </dd>

    <?php if (!empty($email->Opened)) { ?>
        <dt class="col-sm-4 text-nowrap">
            Aperta
        </dt>
        <dd class="col-sm-8">
            <?= htmlspecialchars(string: $email->Opened) ?>
        </dd>
    <?php } ?>
</dl>

<iframe
    class="email-preview border"
    title="Visualizzazione dell'email"
    sandbox
    srcdoc="<?= htmlspecialchars(
        '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src data:">'
        . $email_preview
    ) ?>"
></iframe>

<h2>Corpo effettivo dell'email</h2>
<pre><code><?= htmlspecialchars($email->Content ?? '') ?></code></pre>
