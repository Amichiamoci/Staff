<?php

assert(isset($page, $route, $P) && is_int($page) && is_string($route) && is_string($P));
assert(!isset($next) || is_int($next));
assert(!isset($email) || is_string($email));
$url = $P . '/api/' . $route . '?' . (isset($email) ? 'email=' . rawurlencode($email) . '&' : '') . 'page=';

?>
<?php if ($page > 1 || isset($next)) { ?>
    <nav
        class="d-flex gap-2"
        aria-label="Pagine del registro"
    >
        <?php if ($page > 1) { ?>
            <a  href="<?= htmlspecialchars($url) . ($page - 1) ?>"
                class="btn btn-outline-primary"
                title="Vai alla pagina precedente"
            >
                Precedente
            </a>
        <?php } ?>
        <?php if (isset($next)) { ?>
            <a  href="<?= htmlspecialchars($url) . $next ?>"
                class="btn btn-outline-primary"
                title="Vai alla pagina successiva"
            >
                Successiva
            </a>
        <?php } ?>
    </nav>
<?php } ?>
