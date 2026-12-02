<?php

declare(strict_types=1);

namespace Amichiamoci\Api;

use InvalidArgumentException;
use mysqli;

use Richie314\SimpleVirtualFS\VirtualFilesystem;

use Amichiamoci\Models\{Edition, Settings, ShirtSize};
use Amichiamoci\Utils\Security;

final class System
{
    public function __construct(
        private mysqli $db, 
        private VirtualFilesystem $files,
    ) {  }

    /** Returns current edition details and registration choices, fields, and storage settings. */
    public function details(): array
    {
        $edition = Edition::Current($this->db);
        return [
            'edition' => $edition === null ? null : [

                'year' => $edition->Year, 
                'motto' => $edition->Motto,
            ],
            'participantsOpen' => $edition !== null && Settings::Read($this->db)['participants_enabled'],
            'parishes' => $this->parishes(),
            'documentTypes' => $this->rows('SELECT `id`, `label`
                FROM `document_type`
                ORDER BY `id`'),
            'shirtSizes' => ShirtSize::All(),
            'fields' => $this->fields(),
            'storage' => $this->configuration(),
        ];
    }

    private function parishes(): array
    {
        return $this->rows(
            'SELECT
                 `id`,
                 `name`      AS "name",
                 `address` AS "address",
                 `website`
             FROM `parish`
             ORDER BY `name`'
             );
    }

    private function configuration(): array
    {
        $config = [
            'sources' => [
                'app:///' => [
                    'type' => 'built-in'
                ],
            ],
            'preferred' => 'app:///',
        ];
        
        if (in_array('drive', array_column($this->files->listMounts(), 'scheme'), true)) {
            $key = trim(Security::LoadEnvironmentOrFromFile(var: 'VFS_DRIVE_BASE_KEY') ?? '');
            $config['sources']['drive:///'] = [
                'type' => 'google-drive',
                'config' => [
                    'folderId' => Security::LoadEnvironmentOrFromFile(var: 'VFS_DRIVE_FOLDER_ID')
                ],
                'encryptionKey' => $key === '' ? null : $key,
            ];
        }

        return $config;
    }

    /** Lists fields and coordinates for the match calendar. */
    private function fields(): array
    {
        return $this->rows(
            'SELECT
                 `id`,
                 `name`            AS "name",
                 `address`       AS "address",
                 ST_Y(`location`) AS "latitude",
                 ST_X(`location`) AS "longitude"
             FROM `field`
             ORDER BY `name`, `id`'
        );
    }

    private function rows(string $query): array
    {
        return $this->db->execute_query($query)->fetch_all(MYSQLI_ASSOC);
    }
}
