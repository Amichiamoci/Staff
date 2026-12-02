<?php
namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\NamedEntity;

class TournamentType extends NamedEntity
{
    public static function Table(): string { return "tournament_type"; }

    public static int $RoundRobin = 1;
    public static int $Elimination = 2;
}