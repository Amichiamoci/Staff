<?php

assert(isset($user) && $user instanceof \Amichiamoci\Models\User, 'var $user not valid');
assert(isset($password) && is_string($password), 'var $password not valid');

?>

<h2>Benvenuto/a nello staff!</h2>
<p>Il tuo account sul Portale Staff è pronto.</p>
<p>
    Email di accesso: <strong><?= htmlspecialchars($user->Email) ?></strong><br>
    Password iniziale: <code><?= htmlspecialchars($password) ?></code>
</p>
<?php if (isset($portalUrl)) { ?>
    <?php assert(is_string($portalUrl)); ?>
    <p>
        Accedi al portale:
        <a  href="<?= htmlspecialchars($portalUrl) ?>"
            title="Accedi al Portale Staff"
        ><?= htmlspecialchars($portalUrl) ?></a>
    </p>
<?php } ?>
<p>
    Dopo l’accesso potrai cambiare la password, consultare i tuoi dati e aggiornare la parrocchia associata al profilo.
    L’indirizzo email di accesso non può essere modificato.
</p>
<p>Se hai bisogno di aiuto, contatta un amministratore e indica il tuo identificativo utente (<?= $user->Id ?>).</p>
