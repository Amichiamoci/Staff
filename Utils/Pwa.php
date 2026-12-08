<?php

namespace Amichiamoci\Utils;

final class Pwa
{
    public const APPLE_ICON = '/images/logo/icon-180.png';

    public static function manifest(string $prefix = ''): array
    {
        $root = rtrim($prefix, '/');

        $icons = [
            [
                'src'     => "$root/images/logo/icon-maskable-512.png",
                'sizes'   => '512x512',
                'type'    => 'image/png',
                'purpose' => 'maskable',
            ],
            [
                'src'   => "$root/images/logo/icon.svg",
                'sizes' => 'any',
                'type'  => 'image/svg+xml',
            ],
        ];
        foreach ([32, 64, 96, 128, 180, 192, 256, 512, 1024] as $size) {
            $icons[] = [
                'src'   => "$root/images/logo/icon-$size.png",
                'sizes' => "{$size}x{$size}",
                'type'  => 'image/png',
            ];
        }

        $shortcuts = [
            [
                'name'        => 'Home',
                'short_name'  => 'Home',
                'description' => 'Pagina principale',
                'url'         => "$root/",
            ],
            [
                'name'        => 'La mia parrocchia',
                'short_name'  => 'Parrocchia',
                'description' => 'Panoramica della tua parrocchia',
                'url'         => "$root/staff/",
            ],
            [
                'name'        => 'Le mie squadre',
                'short_name'  => 'Squadre',
                'description' => 'Squadre della tua parrocchia',
                'url'         => "$root/teams",
            ],
            [
                'name'        => 'Partite e risultati',
                'short_name'  => 'Partite',
                'description' => 'Vedi partite e risultati',
                'url'         => "$root/sport/matches",
            ],
        ];
        
        $manifest = [
            'id'          => "$root/",
            'name'        => 'Portale Staff ' . SITE_NAME,
            'short_name'  => 'Portale Staff',
            'description' => 'Portale per staffisti di ' . SITE_NAME,
            'lang'        => 'it',
            'dir'         => 'ltr',
            'start_url'   => "$root/",
            'scope'       => "$root/",
            'shortcuts'   => $shortcuts,

            'display'          => 'standalone',
            'orientation'      => 'any',
            'background_color' => '#ffffff',
            'theme_color'      => '#fb8311',
            'icons'            => $icons,

            'categories' => [
                'sports', 
                'productivity'
            ],
            'prefer_related_applications' => false,
        ];

        $androidPackage = trim(Security::LoadEnvironmentOrFromFile('ANDROID_PACKAGE', ''));
        $playUrl =        trim(Security::LoadEnvironmentOrFromFile('PLAY_URL', ''));
        if ($androidPackage !== '' && $playUrl !== '') {
            $manifest['related_applications'] = [
                [
                    'platform' => 'play',
                    'id'       => $androidPackage,
                    'url'      => $playUrl,
                ]
            ];
        }
        
        return $manifest;
    }

    public static function newInstallOffer(): string
    {
        $offer = bin2hex(random_bytes(8));
        $_SESSION['install_offer'] = $offer;
        return $offer;
    }

    public static function renderInstallOffer(): void
    {
        $install_offer = trim($_SESSION['install_offer'] ?? '');
        if (!is_string($install_offer) || $install_offer === '') {
            return;
        }

        ?> data-install-offer="<?= htmlspecialchars($install_offer) ?>" <?php
    }
}
