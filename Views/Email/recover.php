<?php

assert(isset($url) && is_string($url));

?>
<p style="margin: 0 0 8px; color: #155e75; font-size: 13px; font-weight: bold; letter-spacing: 1px;">
    SICUREZZA DELL’ACCOUNT
</p>
<h1 style="margin: 0 0 16px; color: #172f49; font-size: 26px; line-height: 1.25;">
    Reimposta la password
</h1>
<p style="margin: 0 0 20px;">
    Abbiamo ricevuto una richiesta di recupero per il tuo account Amichiamoci.
    Apri l’app per scegliere una nuova password.
    Dopo la modifica dovrai accedere di nuovo su tutti i dispositivi.
</p>
<?php
$action = 'Scegli una nuova password';
require __DIR__ . '/account-link.php';
?>
<p style="margin: 20px 0 0; color: #475569; font-size: 14px;">
    Se non hai richiesto il recupero, ignora questo messaggio.
    La tua password resterà invariata.
</p>
