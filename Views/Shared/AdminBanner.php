<?php

assert(isset($P, $section, $route, $heading, $navigation, $pages));
assert(is_string($P) && is_string($section) && is_string($route) && is_string($heading));
assert(is_string($navigation) && is_array($pages));
assert(!isset($subtitle) || is_string($subtitle));

?>
<header class="border rounded-3 mb-4 overflow-hidden">
    <div class="bg-primary-subtle text-primary-emphasis p-3 p-sm-4">
        <h1 class="h2 mb-0 text-break"><?= htmlspecialchars($heading) ?></h1>
        <?php if (isset($subtitle)) { ?>
            <p class="mt-2 mb-0 text-break"><?= htmlspecialchars($subtitle) ?></p>
        <?php } ?>
    </div>
    <nav
        class="border-top px-3 px-sm-4"
        aria-label="<?= htmlspecialchars($navigation) ?>"
    >
        <ul class="nav nav-underline gap-3 gap-sm-4">
            <?php foreach ($pages as $path => [$label, $icon, $description]) { ?>
                <li class="nav-item">
                    <a  href="<?= $P ?>/<?= htmlspecialchars($section) ?>/<?= htmlspecialchars($path) ?>"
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
