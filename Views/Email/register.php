<?php

assert(isset($url) && is_string($url));

?>
<p style="margin: 0 0 8px; color: #155e75; font-size: 13px; font-weight: bold; letter-spacing: 1px;">
    REGISTRAZIONE
</p>
<h1 style="margin: 0 0 16px; color: #172f49; font-size: 26px; line-height: 1.25;">
    Benvenuto su Amichiamoci!
</h1>
<p style="margin: 0 0 20px;">
    Conferma il tuo indirizzo email per completare la registrazione.
    Il link ti porterà direttamente nell’app, senza dover inserire di nuovo la password.
</p>
<?php
$action = 'Conferma e accedi';
require __DIR__ . '/account-link.php';
?>
<p style="margin: 20px 0 0; color: #475569; font-size: 14px;">
    Se non hai richiesto la registrazione, ignora questo messaggio.
    L’indirizzo resterà non verificato.
</p>
