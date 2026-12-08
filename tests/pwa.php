<?php

declare(strict_types=1);

use Amichiamoci\Utils\Pwa;

require dirname(__DIR__) . '/vendor/autoload.php';

define('SITE_NAME', 'Staff fixture');
unset($_ENV['ANDROID_PACKAGE'], $_ENV['ANDROID_PACKAGE_FILE'], $_ENV['PLAY_URL'], $_ENV['PLAY_URL_FILE']);
$manifest = Pwa::manifest('/staff');
assert($manifest['name'] === 'Portale Staff Staff fixture');
assert($manifest['id'] === '/staff/' && $manifest['start_url'] === '/staff/' && $manifest['scope'] === '/staff/');
assert($manifest['display'] === 'standalone' && $manifest['prefer_related_applications'] === false);
assert(!isset($manifest['related_applications']));
foreach ($manifest['icons'] as $icon) {
    $file = dirname(__DIR__) . '/Public' . substr($icon['src'], strlen('/staff'));
    assert(is_file($file));
    if ($icon['type'] === 'image/png') {
        [$width, $height] = getimagesize($file);
        assert($icon['sizes'] === "{$width}x{$height}");
    }
}
$package = 'org.example.staff';
$store = 'https://play.google.com/store/apps/details?id=org.example.staff';
$_ENV['ANDROID_PACKAGE'] = $package;
assert(!isset(Pwa::manifest('')['related_applications']));
unset($_ENV['ANDROID_PACKAGE']);
$_ENV['PLAY_URL'] = $store;
assert(!isset(Pwa::manifest('')['related_applications']));
$_ENV['ANDROID_PACKAGE'] = $package;
$manifest = Pwa::manifest('/staff');
assert($manifest['related_applications'][0]['id'] === $package);
assert($manifest['related_applications'][0]['url'] === $store);
assert($manifest['prefer_related_applications'] === false);

$P = '/staff';
$title = 'Accesso';
$RenderBody = static fn() => print('Pagina di prova');
ob_start();
require dirname(__DIR__) . '/Views/Shared/Layout.php';
$html = ob_get_clean();
assert(str_contains($html, 'data-worker="/staff/js/worker.js?v='));
assert(str_contains($html, 'data-scope="/staff/"'));
assert(str_contains($html, 'Pagina di prova') && str_contains($html, '/js/pwa.js?v='));
assert(str_contains($html, 'href="/staff/manifest.json"') && substr_count($html, '<pwa-install') === 1);
assert(str_contains($html, 'data-pwa-install') && str_contains($html, 'href="/staff/images/logo/icon-180.png"'));
echo "PWA manifest and layout passed.\n";
