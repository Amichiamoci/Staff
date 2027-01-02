<?php

namespace Amichiamoci\Utils;

use DateTimeImmutable;
use RuntimeException;

use Google\Client as GoogleClient;
use Google\Service\Calendar;
use Google\Service\Calendar\{Event as CalendarEvent, EventAttendee, EventDateTime};
use Google\Service\Exception as GoogleException;
use GuzzleHttp\Client as HttpClient;

/** Sends invitations to events and matches from the primary calendar of the configured Google account. */
final class EventCalendar
{
    /** The portal does not store when an event ends, but Google Calendar requires it. */
    private const DURATION = '+2 hours';

    public function __construct(private readonly GoogleClient $client)
    {
    }

    /** Tells whether all GOOGLE_CALENDAR_* credentials are set, without checking them with Google. */
    public static function IsConfigured(): bool
    {
        return self::Credentials() !== null;
    }

    /** @return ?list<string> The client ID, its secret and the refresh token, or null when any of them is missing. */
    private static function Credentials(): ?array
    {
        $credentials = array_map(
            static fn(string $name): ?string => Security::LoadEnvironmentOrFromFile(var: "GOOGLE_CALENDAR_$name"),
            ['CLIENT_ID', 'CLIENT_SECRET', 'REFRESH_TOKEN'],
        );
        return count(array_filter($credentials)) === 3 ? $credentials : null;
    }

    /**
     * Signs in with the GOOGLE_CALENDAR_* credentials, or returns null when any of them is missing.
     * Throws a RuntimeException when Google refuses them.
     */
    public static function FromEnvironment(): ?self
    {
        $credentials = self::Credentials();
        if ($credentials === null) {
            return null;
        }
        [$id, $secret, $refreshToken] = $credentials;

        $client = new GoogleClient();
        $client->setHttpClient(new HttpClient([
            'timeout' => 20,
        ]));
        $client->setClientId($id);
        $client->setClientSecret($secret);
        $token = $client->fetchAccessTokenWithRefreshToken($refreshToken);
        if (isset($token['error'])) {
            throw new RuntimeException('Google Calendar authorization failed: ' . $token['error']);
        }
        return new self($client);
    }

    /**
     * Creates the calendar entry with the group as its only guest, and lets Google notify the members.
     * Repeating the call for the same group, event and start time never creates a second entry.
     * @param array $event A row returned by Event::PendingInvitations()
     */
    public function Invite(array $event, string $group): void
    {
        $start = new DateTimeImmutable($event['starts_at']);
        $entry = new CalendarEvent([
            // Google accepts only the digits and the letters from a to v, which include hexadecimal ones.
            'id' => hash('sha256', implode('|', [$group, $event['edition_year'], $event['id'], $event['starts_at']])),
            'summary' => $event['name'],
            'description' => self::Description($event),
            'location' => $event['location'],
            'start' => self::Time($start),
            'end' => self::Time($start->modify(self::DURATION)),
            'attendees' => [
                [
                    'email' => $group,
                ],
            ],
            'guestsCanSeeOtherGuests' => false,
            'guestsCanInviteOthers' => false,
            'guestsCanModify' => false,
        ]);
        try {
            new Calendar($this->client)->events->insert('primary', $entry, [
                'sendUpdates' => 'all',
            ]);
        } catch (GoogleException $error) {
            // A previous run created this entry but stopped before recording it.
            if ($error->getCode() !== 409) {
                throw $error;
            }
        }
    }

    /**
     * Creates the entry of a match with its players as guests, who cannot see each other.
     * If a previous run already created it, brings it up to date instead.
     * @param array $match A match prepared by MatchInvitations
     */
    public function InviteToMatch(string $id, array $match): void
    {
        $entry = new CalendarEvent([
            'id' => $id,
            'guestsCanSeeOtherGuests' => false,
            'guestsCanInviteOthers' => false,
            'guestsCanModify' => false,
        ]);
        self::DescribeMatch($entry, $match);
        try {
            new Calendar($this->client)->events->insert('primary', $entry, [
                'sendUpdates' => 'all',
            ]);
        } catch (GoogleException $error) {
            if ($error->getCode() !== 409 || !$this->UpdateMatch($id, $match)) {
                throw $error;
            }
        }
    }

    /**
     * Updates the entry of a match and lets Google notify the players, including added and removed ones.
     * Returns false when the entry was deleted from the calendar.
     */
    public function UpdateMatch(string $id, array $match): bool
    {
        $events = new Calendar($this->client)->events;
        try {
            $entry = $events->get('primary', $id);
            if ($entry->getStatus() === 'cancelled') {
                return false;
            }
            self::DescribeMatch($entry, $match);
            $events->update('primary', $id, $entry, [
                'sendUpdates' => 'all',
            ]);
            return true;
        } catch (GoogleException $error) {
            if (in_array($error->getCode(), [404, 410], true)) {
                return false;
            }
            throw $error;
        }
    }

    /** Deletes the entry of a match, if it still exists, and lets Google notify the players. */
    public function CancelMatch(string $id): void
    {
        try {
            new Calendar($this->client)->events->delete('primary', $id, [
                'sendUpdates' => 'all',
            ]);
        } catch (GoogleException $error) {
            if (!in_array($error->getCode(), [404, 410], true)) {
                throw $error;
            }
        }
    }

    /** Links the exact point of the field, or returns an empty text when the portal has no coordinates for it. */
    private static function MapsLink(?string $latitude, ?string $longitude): string
    {
        return $latitude === null || $longitude === null
            ? ''
            : "https://www.google.com/maps/search/?api=1&query=$latitude,$longitude";
    }

    private static function DescribeMatch(CalendarEvent $entry, array $match): void
    {
        $start = new DateTimeImmutable($match['starts_at']);
        $entry->setSummary("{$match['icon']} {$match['home']} - {$match['away']}");
        $entry->setDescription(self::MapsLink($match['field_latitude'], $match['field_longitude']));
        $entry->setLocation($match['location']);
        $entry->setStart(new EventDateTime(self::Time($start)));
        $entry->setEnd(new EventDateTime(self::Time($start->modify("+{$match['minutes']} minutes"))));

        // Keep the guests already invited as they are, or Google would discard their replies.
        $guests = [];
        foreach ($entry->getAttendees() ?? [] as $guest) {
            $guests[strtolower($guest->getEmail())] = $guest;
        }
        $entry->setAttendees(array_map(
            static fn(string $email): EventAttendee => $guests[strtolower($email)] ?? new EventAttendee([
                'email' => $email,
            ]),
            $match['guests'],
        ));
    }

    /** Google always shows its reply buttons, so events with registrations link the form that counts. */
    private static function Description(array $event): string
    {
        $description = $event['description'] ?? '';
        if ($event['registration_label'] === null) {
            return $description;
        }
        $app = rtrim(Security::LoadEnvironmentOrFromFile(var: 'APP_URL', default: 'https://app.amichiamoci.it'), '/');
        return ltrim("$description\n\nSe vuoi partecipare faccelo sapere a $app/eventi/{$event['id']}/partecipa");
    }

    /** Keeps the local time of the event, whatever time zone the server uses. */
    private static function Time(DateTimeImmutable $time): array
    {
        return [
            'dateTime' => $time->format('Y-m-d\TH:i:s'),
            'timeZone' => 'Europe/Rome',
        ];
    }
}
