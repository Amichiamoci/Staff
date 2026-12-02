<?php

assert(isset($domain) && is_string($domain), 'var $domain not valid');
assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($user) && $user instanceof \Amichiamoci\Models\User, 'var $user not valid');
assert(isset($password) && is_string($password), 'var $password not valid');

?>

<h3>Benvenuto/a</h3>
<h5>
    È sempre bello accogliere nuovi membri dello staff!
</h5>
<p>
    È stato appena creato un profilo utente sul portale per questo indirizzo email.
    Accedi al portale
    <a  href="https://<?= htmlspecialchars(string: $domain) ?><?= $P ?>"
        class="link"
        title="Accedi al portale"
    >Amichiamoci</a>
    con l’indirizzo email:
    <code style="font-family: monospace;"><?= htmlspecialchars(string: $user->Name) ?></code>
    e la <strong>password: </strong>
    <code style="font-family: monospace;"><?= htmlspecialchars(string: $password) ?></code>
</p>
<p>
    Dopo l’accesso potrai cambiare la password e aggiornare la parrocchia associata al tuo profilo.
    L’indirizzo email non può essere modificato.
    <br>
    Se non riesci ad accedere con le credenziali appena fornite,
    prova a eliminare i cookie e ripeti il tentativo dopo qualche minuto.
    <br>
    Se il problema persiste, contatta un amministratore.
</p>
<hr>
<p>
    Dal portale potrai consultare i tuoi dati anagrafici e partecipare alle attività dello staff per l’edizione corrente.
</p>
<p>
    In caso di problemi, contatta gli amministratori del portale.
</p>
<br>
<p style="font-size: smaller; user-select: none;">
    Ecco alcune informazioni tecniche:
</p>
<ul>
    <li>
        Il tuo identificativo utente è <output style="user-select:none;"><?= $user->Id ?></output>
    </li>
</ul>
