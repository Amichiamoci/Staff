<?php

declare(strict_types=1);

namespace Amichiamoci\Models;

use DomainException;
use mysqli;

final class WebAppVerificationToken
{
    /** Returns the single-use secret for delivery and stores only its digest. */
    public static function issue(mysqli $db, string $email, int $app, string $purpose): string
    {
        $token = bin2hex(random_bytes(32));
        $db->execute_query(
            'INSERT INTO `web_app_verification_token` (`token_hash`, `email`, `token_id`, `purpose`)
             VALUES (?, ?, ?, ?)',
            [hash('sha256', $token, true), $email, $app, $purpose],
        );
        return $token;
    }

    /** Locks the owner before atomically claiming a live link inside the caller’s transaction. */
    public static function consume(mysqli $db, #[\SensitiveParameter] ?string $token, int $app, string $purpose): string
    {
        $hash = hash('sha256', $token ?? '', true);
        $row = $db->execute_query(
            'SELECT `email`
             FROM `web_app_verification_token`
             WHERE `token_hash` = ? AND `token_id` = ? AND `purpose` = ?',
            [$hash, $app, $purpose],
        )->fetch_row();
        if ($row && WebAppUser::lock($db, $row[0])) {
            $db->execute_query(
                'UPDATE `web_app_verification_token`
                 SET `used_at` = CURRENT_TIMESTAMP(6)
                 WHERE `token_hash` = ? AND `used_at` IS NULL AND `revoked_at` IS NULL
                     AND UNIX_TIMESTAMP(`issued_at`) > UNIX_TIMESTAMP(CURRENT_TIMESTAMP(6)) - 7200',
                [$hash],
            );
            if ($db->affected_rows === 1) {
                return $row[0];
            }
        }
        throw new DomainException('Link non valido o scaduto.');
    }

    /** Cancels all outstanding links for the locked account. */
    public static function revoke(mysqli $db, string $email): void
    {
        $db->execute_query(
            'UPDATE `web_app_verification_token`
             SET `revoked_at` = CURRENT_TIMESTAMP(6)
             WHERE `email` = ? AND `used_at` IS NULL AND `revoked_at` IS NULL',
            [$email],
        );
    }

    /** Lists issue and redemption metadata without disclosing secrets. */
    public static function history(mysqli $db, string $email, int $offset, int $limit): array
    {
        return $db->execute_query(
            'SELECT
                 `purpose`,
                 `token_id`,
                 `issued_at`,
                 `used_at`,
                 `revoked_at`,
                 FROM_UNIXTIME(UNIX_TIMESTAMP(`issued_at`) + 7200)                          AS "expires_at",
                 UNIX_TIMESTAMP(`issued_at`) <= UNIX_TIMESTAMP(CURRENT_TIMESTAMP(6)) - 7200 AS "expired"
             FROM `web_app_verification_token`
             WHERE `email` = ?
             ORDER BY `issued_at` DESC, `token_hash`
             LIMIT ? OFFSET ?',
            [$email, $limit, $offset],
        )->fetch_all(MYSQLI_ASSOC);
    }
}
