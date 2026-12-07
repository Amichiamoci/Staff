<?php
namespace Amichiamoci\Utils;

use Amichiamoci\Models\{User, Parish, Person, PersonWithParticipation};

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

    public static function CanAccessPerson(
        User $user,
        Person|PersonWithParticipation $person,
    ): bool
    {

        return $user->Admin || (
            $user->IsEnrolled()
            && $person instanceof PersonWithParticipation
            && $user->Parish->Id === $person->Participant->Parish->Id
        );
    }
}
