<?php
namespace Amichiamoci\Utils;

use Amichiamoci\Models\{User, Parish};

final class Authorization
{
    public static function CanAccessCertificate(
        User $user, 
        Parish $parrocchia,
    ): bool
    {
        return $user->Admin || (
            $user->IsEnrolled()
            && $user->Parish->Id === $parrocchia->Id
        );
    }

    public static function CanAccessIdentityDocument(User $user): bool
    {
        return $user->Admin;
    }
}
