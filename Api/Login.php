<?php

declare(strict_types=1);

namespace Amichiamoci\Api;

use DomainException;
use mysqli;

final class Login
{
    /** Records a login and returns the new session credential to the issuing application. */
    public static function record(mysqli $db, string $email, int $tokenId, string $ip): string
    {
        $session = bin2hex(random_bytes(32));
        $db->execute_query(
            'INSERT INTO `web_app_login` (`session_hash`, `email`, `token_id`, `ip_address`)
             VALUES (?, ?, ?, ?)',
            [hash('sha256', $session, true), $email, $tokenId, $ip],
        );
        return $session;
    }

    /** Resolves a session issued to this application, denying access after 31 days. */
    public static function email(mysqli $db, int $tokenId, ?string $session): string
    {
        if ($session !== null && preg_match('/\A[a-f0-9]{64}\z/', $session)) {
            $row = $db->execute_query(
                'SELECT `email`
                 FROM `web_app_login`
                 WHERE `session_hash` = ? AND `token_id` = ?
                     AND `revoked_at` IS NULL AND `logged_at` > CURRENT_TIMESTAMP(6) - INTERVAL 31 DAY',
                [hash('sha256', $session, true), $tokenId],
            )->fetch_row();
            if ($row !== null) {
                return $row[0];
            }
        }
        throw new DomainException('Sessione non valida o scaduta.');
    }

    /** Lists the newest login records starting at the given offset, with optional token and profile associations. */
    public static function recent(mysqli $db, int $offset, int $limit, ?string $email = null): array
    {
        return $db->execute_query(
            'SELECT *
             FROM `api_logins`
             WHERE ? IS NULL OR CAST(`email` AS BINARY) = ?
             ORDER BY `logged_at` DESC, `email` DESC, `ip_address` DESC
             LIMIT ? OFFSET ?',
            [$email, $email, $limit, $offset],
        )->fetch_all(MYSQLI_ASSOC);
    }
}
