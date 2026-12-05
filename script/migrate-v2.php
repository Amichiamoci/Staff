<?php

declare(strict_types=1);

use Richie314\SimpleVirtualFS\VirtualFilesystem;

use Amichiamoci\Utils\{Database, Security};

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

final class MigrationFailure extends RuntimeException {}

function migrationSql(string $file): string
{
    return file_get_contents(dirname(__DIR__) . "/Database/migration/$file.sql");
}

function installMigrationSchema(mysqli $db): void
{
    // DELIMITER is interpreted by the CLI client, while mysqli sends complete routine definitions.
    $sql = preg_replace('/^DELIMITER .*$/m', '', Database::GetSchema());
    $db->multi_query(preg_replace('/;?\h*\/\/\h*$/m', ';', $sql) . migrationSql('schema'));
    while ($db->more_results()) {
        $db->next_result();
    }
}

function copyTables(mysqli $db, string $file, string $source): void
{
    foreach (explode(';', trim(migrationSql($file), ";\r\n")) as $statement) {
        preg_match('/INSERT INTO `(\w+)`/', $statement, $match);
        echo "Copying {$match[1]}\n";
        $db->query(str_replace('{source}', $source, $statement));
        if ($db->warning_count) {
            throw new MigrationFailure('The database reported a conversion warning.');
        }
    }
}

function copyIdentities(mysqli $db, string $source): void
{
    $users = $db->query(str_replace('{source}', $source, migrationSql('identities')));
    $last = null;
    foreach ($users as $user) {
        $id = (int)$user['id'];
        if ($last === $id) {
            continue;
        }
        $last = $id;
        $reason = match (true) {
            $user['person_id'] === null => 'no associated person',
            (int)$user['staff_links'] !== 1 => 'ambiguous staff link',
            !filter_var($user['email'], FILTER_VALIDATE_EMAIL) => 'missing or invalid person email',
            (int)$user['email_links'] !== 1 => 'shared person or email',
            default => null,
        };
        if ($reason !== null) {
            echo "Skipped v2 user $id ($reason) and dependent account records.\n";
            continue;
        }
        $db->execute_query("INSERT INTO `user` (`id`, `email`, `password`, `is_admin`, `is_blocked`, `person_id`, `parish`)
            SELECT `id`, ?, `password`, `is_admin`, `is_blocked`, ?, ?
            FROM $source.`utenti`
            WHERE `id` = ?", [$user['email'], $user['person_id'], $user['parrocchia'], $id]);
    }
}

function migrateTables(mysqli $db, string $source): void
{
    $db->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_AUTO_VALUE_ON_ZERO,ERROR_FOR_DIVISION_BY_ZERO'");
    $db->query("SET SESSION time_zone = '+00:00'");
    $db->query('SET SESSION foreign_key_checks = 1');
    // Deployed v2 databases allowed 256 characters for the recorded browser.
    // Apply this before the transaction so a retry also upgrades an initialized destination.
    $db->query('ALTER TABLE `token` MODIFY COLUMN `requesting_browser` VARCHAR(256) DEFAULT NULL');
    $db->begin_transaction();
    try {
        // Replace installation seeds with their v2 counterparts, including their original IDs.
        foreach (['document_type', 'parish', 'edition', 'tournament_type'] as $table) {
            $db->query("DELETE FROM `$table`");
        }
        copyTables($db, 'copy', $source);
        // A successor can point forward or form a cycle, so link tournaments after inserting every ID.
        $db->query("UPDATE `tournament` t
            INNER JOIN $source.`tornei` s ON s.`id` = t.`id`
            SET t.`successor` = s.`successore`
            WHERE s.`successore` IS NOT NULL");
        copyIdentities($db, $source);
        copyTables($db, 'accounts', $source);
        foreach ([
            'ruoli_staff' => 'user_role',
            'partecipaz_staff_ediz' => 'user_participation',
        ] as $old => $new) {
            $staff = $new === 'user_role' ? 'staffista' : 'staff';
            $omitted = $db->query("SELECT s.`id_utente`, r.`id`
                FROM $source.`$old` r
                    INNER JOIN $source.`staffisti` s ON s.`id` = r.`$staff`
                    INNER JOIN `user` u              ON u.`id` = s.`id_utente`
                    LEFT OUTER JOIN `$new` n         ON n.`id` = r.`id`
                    INNER JOIN $source.`edizioni` e ON e.`id` = r.`edizione`
                WHERE n.`id` IS NULL");
            foreach ($omitted as $row) {
                echo "User {$row['id_utente']} has duplicate $old record {$row['id']}.\n";
            }
        }
        $db->query('UPDATE `v2_migration` SET `copied` = TRUE');
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function migrateFiles(mysqli $db, VirtualFilesystem $files): int
{
    $missing = 0;
    foreach ([
        'person' => 'document',
        'event_participant' => 'medical_certificate',
    ] as $table => $column) {
        $keys = $table === 'person' ? ['id'] : ['person_id', 'edition_year'];
        $fields = '`' . implode('`, `', $keys) . '`';
        $where = implode(' = ? AND ', array_map(fn($key) => "`$key`", $keys)) . ' = ?';
        $timestamp = $table === 'person' ? ', `update_ts` = `update_ts`' : '';
        $rows = $db->query("SELECT $fields, `$column`
            FROM `$table`
            WHERE BINARY `$column` LIKE 'staff:///%'");
        foreach ($rows as $row) {
            $uri = $row[$column];
            $ids = array_map(fn($key) => (int)$row[$key], $keys);
            $record = "$table " . implode('/', $ids);
            $destination = 'drive:///' . substr($uri, strlen('staff:///'));
            $operation = 'checking the local file';
            try {
                if (!$files->exists($uri)) {
                    echo "Missing local file for $record.\n";
                    ++$missing;
                    continue;
                }
                $operation = 'reading the local file';
                $contents = $files->read($uri);
                $operation = 'checking the Drive destination';
                if (!$files->exists($destination)) {
                    $operation = 'uploading the encrypted file to Drive';
                    $files->write($destination, $contents);
                }
                $operation = 'reading and decrypting the Drive file';
                $verified = $files->read($destination) === $contents;
            } catch (Throwable $error) {
                // Adapter messages can contain private paths, request URLs and response bodies.
                $causes = [];
                do {
                    $detail = $error::class . ' code ' . (int)$error->getCode();
                    if ($error instanceof \Google\Service\Exception) {
                        $reason = $error->getErrors()[0]['reason'] ?? '';
                        if (in_array($reason, ['rateLimitExceeded', 'userRateLimitExceeded', 'dailyLimitExceeded',
                            'storageQuotaExceeded', 'insufficientFilePermissions', 'insufficientPermissions',
                            'notFound', 'authError', 'backendError'], true)) {
                            $detail .= " ($reason)";
                        }
                    }
                    $causes[] = $detail;
                } while ($error = $error->getPrevious());
                throw new MigrationFailure("Failed while $operation for $record. " . implode(' / ', $causes));
            }
            if (!$verified) {
                throw new MigrationFailure("Destination content differs for $record.");
            }
            $db->execute_query("UPDATE `$table`
                SET `$column` = ?$timestamp
                WHERE $where AND BINARY `$column` = ?", [$destination, ...$ids, $uri]);
            if ($db->affected_rows !== 1) {
                throw new MigrationFailure("File reference changed for $record.");
            }
        }
    }
    return $missing;
}

function migrateV2(mysqli $db, VirtualFilesystem $files): int
{
    $name = $db->query('SELECT DATABASE()')->fetch_row()[0];
    $target = $name . '_v3';
    if (strlen($target) > 64) {
        throw new MigrationFailure('The source database name is too long to append _v3.');
    }
    $source = '`' . str_replace('`', '``', $name) . '`';
    $quotedTarget = '`' . str_replace('`', '``', $target) . '`';
    $db->query("SELECT `user_name` FROM $source.`utenti` LIMIT 0");
    $lock = hash('sha256', "portale-v2:$target");
    if ((int)$db->execute_query('SELECT GET_LOCK(?, 0)', [$lock])->fetch_row()[0] !== 1) {
        throw new MigrationFailure('Another migration is running.');
    }
    try {
        $exists = $db->execute_query('SELECT 1 FROM `information_schema`.`schemata`
            WHERE `schema_name` = ?', [$target])->num_rows;
        if (!$exists) {
            $db->query("CREATE DATABASE $quotedTarget CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci");
            $db->select_db($target);
            $db->query(migrationSql('state'));
            $db->execute_query('INSERT INTO `v2_migration` (`source_database`) VALUES (?)', [$name]);
        }
        $db->select_db($target);
        $state = $db->execute_query('SELECT `initialized`, `copied`
            FROM `v2_migration`
            WHERE BINARY `source_database` = ?', [$name])->fetch_row();
        if (!$state) {
            throw new MigrationFailure('Destination does not belong to this migration.');
        }
        if (!(int)$state[0]) {
            installMigrationSchema($db);
            $db->query('UPDATE `v2_migration` SET `initialized` = TRUE');
        }
        if (!(int)$state[1]) {
            migrateTables($db, $source);
        }
        return migrateFiles($db, $files);
    } finally {
        $db->execute_query('SELECT RELEASE_LOCK(?)', [$lock]);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    try {
        require dirname(__DIR__) . '/config.php';
        if (!$connection) {
            throw new MigrationFailure('Cannot connect to the configured v2 database.');
        }
        if (!Security::LoadEnvironmentOrFromFile('VFS_DRIVE_BASE_KEY')
            || !in_array('drive', array_column($files->listMounts(), 'scheme'), true)) {
            throw new MigrationFailure('Configure an authenticated Drive mount and its 32-byte base64 encryption key.');
        }
        $missing = migrateV2($connection, $files);
        echo "Database migrated. Missing local files: $missing.\n";
        exit($missing ? 2 : 0);
    } catch (Throwable $e) {
        // Driver and adapter exceptions can contain credentials, paths or private column values.
        $message = $e instanceof MigrationFailure ? $e->getMessage() : $e::class . ' code ' . $e->getCode();
        fwrite(STDERR, "Migration stopped. $message\n");
        exit(1);
    }
}
