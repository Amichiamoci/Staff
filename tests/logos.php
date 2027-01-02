<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$found = 0;
foreach (['Utils', 'Views'] as $directory) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$directory", FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        preg_match_all('~/images/loghi/[\w./-]+~', file_get_contents($file->getPathname()), $matches);
        foreach ($matches[0] as $logo) {
            $found++;
            if (!is_file("$root/Public$logo")) {
                throw new RuntimeException("Missing $logo: run git submodule update --init.");
            }
        }
    }
}
if ($found === 0) {
    throw new RuntimeException('No logo from the submodule is in use.');
}
echo "Logo file checks passed.\n";
