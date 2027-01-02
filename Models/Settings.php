<?php

namespace Amichiamoci\Models;

use mysqli;

final class Settings
{
    /** Returns the feature flags seeded by the database schema and editable by administrators. */
    public static function Read(mysqli $connection): array
    {
        $rows = $connection->query('SELECT `name`, `enabled`
            FROM `settings`')->fetch_all(MYSQLI_ASSOC);
        $flags = array_column($rows, 'enabled', 'name');

        return [
            'participants_enabled' => (bool)($flags['participants_enabled']),
            'teams_enabled' => (bool)($flags['teams_enabled']),
            'tournaments_enabled' => (bool)($flags['tournaments_enabled'] ?? false),
            'api_enabled' => (bool)($flags['api_enabled'] ?? false),
            'cron_enable_http' => (bool)($flags['cron_enable_http'] ?? false),
            'match_invitations_enabled' => (bool)($flags['match_invitations_enabled'] ?? false),
            'email_tracking_enabled' => (bool)($flags['email_tracking_enabled'] ?? true),
        ];
    }

    /** Updates one existing feature flag without changing other settings. */
    public static function Save(mysqli $connection, string $name, bool $enabled): void
    {
        $connection->execute_query(
            'UPDATE `settings`
            SET `enabled` = ?
            WHERE `name` = ?',
            [(int)$enabled, $name],
        );
    }
}
