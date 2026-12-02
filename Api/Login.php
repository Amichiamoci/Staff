<?php

declare(strict_types=1);

namespace Amichiamoci\Api;

use mysqli;

final class Login
{
    /** Records a Web App login. */
    public static function record(mysqli $db, string $email, int $tokenId, string $ip): void
    {
        $db->execute_query(
            'INSERT INTO `web_app_login` (`email`, `token_id`, `ip_address`)
             VALUES (?, ?, ?)',
            [$email, $tokenId, $ip],
        );
    }

    /** Lists the newest login records starting at the given offset, with optional token and profile associations. */
    public static function recent(mysqli $db, int $offset, int $limit): array
    {
        return $db->execute_query(
            'SELECT *
             FROM `api_logins`
             ORDER BY `logged_at` DESC, `email` DESC, `ip_address` DESC
             LIMIT ? OFFSET ?',
            [$limit, $offset],
        )->fetch_all(MYSQLI_ASSOC);
    }
}
