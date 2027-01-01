<?php

namespace Amichiamoci\Utils;

use DateTimeImmutable;
use RuntimeException;

use Google\Client as GoogleClient;
use Google\Service\Calendar;
use Google\Service\Calendar\Event as CalendarEvent;
use Google\Service\Exception as GoogleException;
use GuzzleHttp\Client as HttpClient;

/** Invites Google Groups to events from the primary calendar of the configured Google account. */
final class EventCalendar
{
    /** The portal does not store when an event ends, but Google Calendar requires it. */
    private const DURATION = '+2 hours';

    public function __construct(private readonly GoogleClient $client)
    {
    }

    /**
     * Signs in with the GOOGLE_CALENDAR_* credentials, or returns null when any of them is missing.
     * Throws a RuntimeException when Google refuses them.
     */
    public static function FromEnvironment(): ?self
    {
        $id = Security::LoadEnvironmentOrFromFile(var: 'GOOGLE_CALENDAR_CLIENT_ID');
        $secret = Security::LoadEnvironmentOrFromFile(var: 'GOOGLE_CALENDAR_CLIENT_SECRET');
        $refreshToken = Security::LoadEnvironmentOrFromFile(var: 'GOOGLE_CALENDAR_REFRESH_TOKEN');
        if (empty($id) || empty($secret) || empty($refreshToken)) {
            return null;
        }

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

    /** Google always shows its reply buttons, so events with registrations link the form that counts. */
    private static function Description(array $event): string
    {
        $description = $event['description'] ?? '';
        if ($event['registration_label'] === null) {
            return $description;
        }
        $app = rtrim(Security::LoadEnvironmentOrFromFile(var: 'APP_URL', default: 'https://app.amichiamoci.it'), '/');
        return ltrim("$description\n\nPer partecipare iscriviti nell’app: $app/eventi/{$event['id']}/partecipa\n"
            . 'La risposta a questo invito non vale come iscrizione.');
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
