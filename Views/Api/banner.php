<?php

assert(isset($P, $title, $route) && is_string($P) && is_string($title) && is_string($route));
assert(!isset($email) || is_string($email));

?>
<header class="border rounded-3 mb-4 overflow-hidden">
    <div class="bg-primary-subtle text-primary-emphasis p-3 p-sm-4">
        <h1 class="h2 mb-0"><?= htmlspecialchars($title) ?></h1>
        <?php if (isset($email)) { ?>
            <p class="mt-2 mb-0 text-break"><?= htmlspecialchars($email) ?></p>
        <?php } ?>
    </div>
    <nav
        class="border-top px-3 px-sm-4"
        aria-label="Amministrazione API"
    >
        <ul class="nav nav-underline gap-3 gap-sm-4">
            <?php foreach (require __DIR__ . '/pages.php' as $path => [$label, , $icon, $description]) { ?>
                <li class="nav-item">
                    <a  href="<?= $P ?>/api/<?= htmlspecialchars($path) ?>"
                        class="nav-link<?= $route === $path ? ' active' : '' ?>"
                        title="<?= htmlspecialchars($description) ?>"
                        <?= $route === $path ? 'aria-current="page"' : '' ?>
                    >
                        <i  class="bi bi-<?= htmlspecialchars($icon) ?> me-1"
                            aria-hidden="true"
                        ></i>
                        <?= htmlspecialchars($label) ?>
                    </a>
                </li>
            <?php } ?>
        </ul>
    </nav>
</header>
