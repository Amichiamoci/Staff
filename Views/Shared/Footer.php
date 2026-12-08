<?php

assert(isset($P) && is_string($P), 'var $P not valid');

?>

<div class="container text-center w-100 user-select-none">
    &copy; 
    <?= date(format: "Y") ?>
    -
    <?= htmlspecialchars(SITE_NAME) ?>

    <?php if (isset($user)) { ?>
        - Alimentato da
        <a  href="<?= $P ?>/about"
            title="Vai alle informazioni sul Portale Staff"
            class="text-decoration-none text-reset fst-italic"
        >
            Portale Staff Amichiamoci
        </a>
        - 
        <a  href="<?= $P ?>/credits"
            title="Vai alla pagina dei crediti"
            class="text-decoration-none text-reset"
        >
            Crediti
        </a>
    <?php } ?>
    <span class="browser-only">
        -
        <a  href="#install-app"
            class="link-underline link-underline-opacity-0 link-underline-opacity-75-hover"
            data-no-swup
            aria-haspopup="dialog"
            data-pwa-install
            title="Installa il Portale Staff su questo dispositivo"
            hidden
        >
            Installa come app
        </a>
    </span>
</div>