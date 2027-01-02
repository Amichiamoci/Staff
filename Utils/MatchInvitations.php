<?php

namespace Amichiamoci\Utils;

use mysqli;

use Google\Service\Exception as GoogleException;
use Psr\Log\LoggerInterface;

use Amichiamoci\Models\{MatchInvitation, Sport};

/** Keeps one calendar entry for each match about to be played, with its players as hidden guests. */
final class MatchInvitations
{
    /** Spreads the invitations over the day, because Google limits them without publishing the limit. */
    private const NEW_ENTRIES_PER_RUN = 9;

    /** @var array<int, string> Calendar identifiers to cancel, by match. */
    private array $cancelled = [];

    /** @var list<array> Matches whose entry no longer corresponds to the portal. */
    private array $changed = [];

    /** @var list<array> Matches without an entry, from the first one to start. */
    private array $new = [];

    /**
     * Compares the matches with the entries recorded so far, without contacting Google.
     * A test address replaces every player, and leaves alone the entries that already invited real ones.
     */
    public function __construct(
        private readonly mysqli $db,
        private readonly LoggerInterface $logger,
        ?string $testAddress = null,
    ) {
        $test = !empty($testAddress);
        foreach (MatchInvitation::Obsolete($db) as $entry) {
            if ((bool)$entry['is_test'] === $test) {
                $this->cancelled[(int)$entry['match_id']] = $entry['calendar_id'];
            }
        }
        foreach (MatchInvitation::Upcoming($db) as $match) {
            $match['id'] = (int)$match['id'];
            $match['is_test'] = $match['calendar_id'] === null ? null : (bool)$match['is_test'];
            if ($test && $match['is_test'] === false) {
                continue;
            }
            if ($match['is_test'] !== $test) {
                $match['calendar_id'] = $match['fingerprint'] = null;
            }
            $match['is_test'] = $test;

            $match['guests'] = MatchInvitation::Recipients($db, $match['id']);
            if (!$match['guests']) {
                if ($match['calendar_id'] !== null) {
                    $this->cancelled[$match['id']] = $match['calendar_id'];
                }
                continue;
            }
            if ($test) {
                $match['guests'] = [$testAddress];
            }

            $sport = new Sport(null, null, $match['sport_area']);
            $match['icon'] = $sport->getIcon();
            $match['minutes'] = $sport->planningMinutes();
            $fingerprint = hash('sha256', json_encode([
                $match['home'],
                $match['away'],
                $match['tournament_name'],
                $match['icon'],
                $match['starts_at'],
                $match['minutes'],
                $match['location'],
                $match['field_latitude'],
                $match['field_longitude'],
                $match['guests'],
            ], JSON_THROW_ON_ERROR));
            if ($match['fingerprint'] === null) {
                $this->new[] = ['fingerprint' => $fingerprint] + $match;
            } elseif ($match['fingerprint'] !== $fingerprint) {
                $this->changed[] = ['fingerprint' => $fingerprint] + $match;
            }
        }
    }

    /** Tells whether the calendar is already up to date. */
    public function IsEmpty(): bool
    {
        return !$this->cancelled && !$this->changed && !$this->new;
    }

    /**
     * Brings the calendar up to date, starting from the entries that could mislead a player.
     * A failure on one match is logged and retried at the next run.
     * Throws a GoogleException when Google refuses the account or its usage, because every other request would fail too.
     */
    public function Apply(EventCalendar $calendar): void
    {
        foreach ($this->cancelled as $match => $id) {
            $this->Attempt($match, 'cancelled', function () use ($calendar, $match, $id): void {
                $calendar->CancelMatch($id);
                MatchInvitation::Forget($this->db, $match);
            });
        }
        foreach ($this->changed as $match) {
            $this->Attempt($match['id'], 'updated', function () use ($calendar, $match): void {
                if (!$calendar->UpdateMatch($match['calendar_id'], $match)) {
                    // Someone deleted the entry by hand.
                    $match['calendar_id'] = null;
                    $this->Create($calendar, $match);
                    return;
                }
                MatchInvitation::Record($this->db, $match['id'], $match['starts_at'], $match['fingerprint']);
            });
        }
        $created = 0;
        foreach ($this->new as $match) {
            if ($created === self::NEW_ENTRIES_PER_RUN) {
                break;
            }
            $created += (int)$this->Attempt($match['id'], 'created', fn() => $this->Create($calendar, $match));
        }
    }

    private function Create(EventCalendar $calendar, array $match): void
    {
        $id = $match['calendar_id']
            ?? MatchInvitation::Reserve($this->db, $match['id'], $match['starts_at'], $match['is_test']);
        $calendar->InviteToMatch($id, $match);
        MatchInvitation::Record($this->db, $match['id'], $match['starts_at'], $match['fingerprint']);
    }

    private function Attempt(int $match, string $outcome, callable $operation): bool
    {
        try {
            $operation();
            $this->logger->info("Calendar entry of match $match $outcome.");
            return true;
        } catch (GoogleException $error) {
            if (in_array($error->getCode(), [401, 403, 429], true)) {
                throw $error;
            }
            $this->logger->error("Calendar entry of match $match not $outcome: " . $error->getMessage());
        } catch (\Throwable $error) {
            $this->logger->error("Calendar entry of match $match not $outcome: " . $error->getMessage());
        }
        return false;
    }
}
