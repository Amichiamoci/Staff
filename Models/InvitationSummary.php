<?php

namespace Amichiamoci\Models;

use mysqli;

/** Summarizes the Google Calendar invitations to events and matches that have yet to start. */
final readonly class InvitationSummary
{
    private function __construct(
        public ?string $GoogleGroup,
        public int $InvitedEvents,
        public int $PendingEvents,
        public int $InvitedMatches,
        public int $PendingMatches,
    ) {
    }

    /** Counts sent invitations and those due within two days, and reads the group of the current edition. */
    public static function Read(mysqli $db): self
    {
        $row = $db->query('SELECT *
            FROM `invitation_summary`')->fetch_assoc();
        return new self(
            $row['google_group'],
            (int)$row['invited_events'],
            (int)$row['pending_events'],
            (int)$row['invited_matches'],
            (int)$row['pending_matches'],
        );
    }
}
