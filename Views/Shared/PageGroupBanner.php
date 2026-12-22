<?php

assert(isset($P, $title) && is_string($P) && is_string($title));

$page_group_banner = static function (
    string $section,
    string $navigation,
    string $route,
    array $pages,
    ?string $subtitle = null,
) use ($P, $title): void {
    ?>
    <header class="border rounded-3 mb-4 overflow-hidden">
        <div class="bg-primary-subtle text-primary-emphasis p-3 p-sm-4">
            <h1 class="h2 mb-0 text-break">
                <?= htmlspecialchars($title) ?>
            </h1>
            <?php if (isset($subtitle) && strlen($subtitle) > 0) { ?>
                <p class="mt-2 mb-0 text-break">
                    <?= htmlspecialchars($subtitle) ?>
                </p>
            <?php } ?>
        </div>
        <nav
            class="border-top px-3 px-sm-4"
            aria-label="<?= htmlspecialchars($navigation) ?>"
        >
            <ul class="nav nav-underline gap-3 gap-sm-4">
                <?php foreach ($pages as $path => [$label, $icon, $description]) { ?>
                    <?php $active = $route === explode('?', $path, 2)[0]; ?>
                    <li class="nav-item">
                        <a  href="<?= $P ?>/<?= htmlspecialchars(trim("$section/$path", '/')) ?>"
                            class="nav-link<?= $active ? ' active' : '' ?>"
                            title="<?= htmlspecialchars($description) ?>"
                            <?= $active ? 'aria-current="page"' : '' ?>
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
    <?php
};
