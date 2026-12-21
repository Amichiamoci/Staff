<?php

declare(strict_types=1);

namespace Amichiamoci\Models;

use DomainException;
use InvalidArgumentException;
use mysqli;

final class WebAppUser
{
    /** Validates new credentials before hashing, including the bcrypt byte limit. */
    public static function hashPassword(#[\SensitiveParameter] ?string $password): string
    {
        if ($password === null || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new InvalidArgumentException('La password deve contenere da 8 a 72 byte senza caratteri nulli.');
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /** Locks the account until commit, creating a pending account when a hash is supplied. */
    public static function lock(mysqli $db, string $email, ?string $hash = null): ?array
    {
        if ($hash !== null) {
            $db->execute_query(
                'INSERT INTO `web_app_user` (`email`, `password`)
                 VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE `email` = `email`',
                [$email, $hash],
            );
        }
        return $db->execute_query(
            'SELECT `password`, `email_verified`
             FROM `web_app_user`
             WHERE `email` = ?
             FOR UPDATE',
            [$email],
        )->fetch_assoc();
    }

    /** Requires a verified account and correct password while holding the account lock. */
    public static function authenticate(mysqli $db, string $email, #[\SensitiveParameter] string $password): void
    {
        $user = self::lock($db, $email);
        if (!$user || !$user['email_verified'] || strlen($password) > 72 || str_contains($password, "\0")
            || !password_verify($password, $user['password'])) {
            throw new DomainException('Credenziali non valide o email non verificata.');
        }
    }

    /** Marks the locked account verified after a successful registration claim. */
    public static function verify(mysqli $db, string $email): void
    {
        $db->execute_query(
            'UPDATE `web_app_user`
             SET `email_verified` = TRUE
             WHERE `email` = ?',
            [$email],
        );
    }

    /** Replaces credentials under lock and invalidates outstanding sessions and links. */
    public static function replace(mysqli $db, string $email, string $hash, bool $verified = true): void
    {
        $db->execute_query(
            'UPDATE `web_app_user`
             SET `password` = ?, `email_verified` = ?
             WHERE `email` = ?',
            [$hash, (int)$verified, $email],
        );
        WebAppVerificationToken::revoke($db, $email);
        if (!$verified) {
            return;
        }
        $db->execute_query(
            'UPDATE `web_app_login`
             SET `revoked_at` = CURRENT_TIMESTAMP(6)
             WHERE `email` = ? AND CAST(`email` AS BINARY) = ? AND `revoked_at` IS NULL',
            [$email, $email],
        );
    }

    /** Lists account status without exposing password hashes. */
    public static function page(mysqli $db, int $offset, int $limit): array
    {
        return $db->execute_query(
            'SELECT `email`, `email_verified`
             FROM `web_app_user`
             ORDER BY `email`
             LIMIT ? OFFSET ?',
            [$limit, $offset],
        )->fetch_all(MYSQLI_ASSOC);
    }
}
