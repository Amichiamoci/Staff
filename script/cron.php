<?php

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);

require_once dirname(path: __DIR__) . '/config.php';

use Amichiamoci\Models\Settings;

if (PHP_SAPI !== 'cli' && !Settings::Read($connection)['cron_enable_http']) {
    http_response_code(404);
    exit;
}

use Amichiamoci\Utils\{Email, EventCalendar, MatchInvitations, Security};
use Amichiamoci\Models\{Cron, Event};

use Monolog\{Logger, Level};
use Monolog\Handler\StreamHandler;

echo 'CRON job started' . PHP_EOL . PHP_EOL;

if (!$connection)
{
    echo 'Connection to db host failed: all operations aborted.' . PHP_EOL;
    exit;
}

$cron_logger = new Logger(name: 'Cron logger');
$cron_logger->pushHandler(
    handler: new StreamHandler(
        stream: dirname(__DIR__) . '/data/log/cron.log',
        level: Level::Info,
    )
);

function run_daily_operation(Cron $defaultCron): void {
    global $connection, $cron_logger;

    $actualCron = Cron::fetchFromDb(
        connection: $connection,
        name: $defaultCron->Name,
    );

    if ($actualCron === null)
    {
        $defaultCron->createInDB(connection: $connection);
        $actualCron = $defaultCron;
    }

    if (!$actualCron->isDue(expiryMinutes: 25))
    {
        $nextRun = clone $actualCron->LastRun;
        $nextRun->add(interval: $actualCron->Interval);
        $cron_logger->info(message: 
            "Operation '" . $actualCron->Name . "' skipped: " .
            "next run scheduled at " . $nextRun->format(format: 'd/m/Y H:i:s')
        );
        return;
    }
    echo "Running operation '" . $actualCron->Name . "'..." . PHP_EOL;

    $f = $actualCron->FunctionName;
    try {
        $f();
    } catch (\Throwable $e) {
        $cron_logger->error(message: $e->getMessage());
    }

    $actualCron->LastRun = new \DateTime();
    $actualCron->updateLastRunInDb(connection: $connection);
}


function birthday_emails(): void
{
    global $connection, $cron_logger;
    if (!$connection)
    {
        $cron_logger->error(message: 'Connection to db lost');
        return;
    }

    $query = "SELECT `name`, `email`
        FROM `today_birthday`
        WHERE `email` IS NOT NULL";
    $result = $connection->query(query: $query);
    if (!$result)
    {
        $cron_logger->error(message: 'Could not query the db for birthday emails');
        return;
    }
    
    $people_to_write = [];
    while ($row = $result->fetch_assoc())
    {
        $people_to_write[] = [
            'name' => $row["name"],
            'email' => $row["email"],
        ];
    }
    
    $sent_emails = 0;
    $emails_to_send = count(value: $people_to_write);
    
    foreach ($people_to_write as $person)
    {
        $email = $person['email'];
        $subject = "Buon compleanno " . htmlspecialchars(string: $person['name']) . '!';

        $mail_text = Email::Birthday(name: $person['name']);

        // For debugging: we don't want to send real emails when testing
        $email_cron_override = Security::LoadEnvironmentOrFromFile(
            var: 'CRON_CAPTURE_OUTGOING_ADDRESS',
        );
        if (!empty($email_cron_override))
            $email = $email_cron_override;

        if (!Email::Send(
            to: $email, 
            subject: $subject, 
            body: $mail_text, 
            connection: $connection)
        ) {
            $cron_logger->warning(message: "Could not send birthday email to $email");
            continue;
        }
        $sent_emails++;
    }

    $cron_logger->info(message: "Sent $sent_emails/$emails_to_send birthday emails.");
}


function event_invitations(): void
{
    global $connection, $cron_logger;

    $events = Event::PendingInvitations($connection);
    if (empty($events)) {
        return;
    }

    $calendar = EventCalendar::FromEnvironment();
    if ($calendar === null) {
        $cron_logger->warning(message: 'Event invitations are waiting for the GOOGLE_CALENDAR_* settings.');
        return;
    }

    // For debugging: we don't want to invite real people when testing
    $group_override = Security::LoadEnvironmentOrFromFile(
        var: 'CRON_CAPTURE_OUTGOING_ADDRESS',
    );
    foreach ($events as $event) {
        try {
            $calendar->Invite($event, empty($group_override) ? $event['google_group'] : $group_override);
            Event::MarkInvited($connection, (int)$event['id'], (int)$event['edition_year']);
            $cron_logger->info(message: "Invited the Google Group to event {$event['id']}.");
        } catch (\Throwable $error) {
            $cron_logger->error(message: "Could not invite the Google Group to event {$event['id']}: " . $error->getMessage());
        }
    }
}


function match_invitations(): void
{
    global $connection, $cron_logger;

    if (!Settings::Read($connection)['match_invitations_enabled']) {
        return;
    }

    // For debugging: we don't want to invite real people when testing
    $invitations = new MatchInvitations(
        db: $connection,
        logger: $cron_logger,
        testAddress: Security::LoadEnvironmentOrFromFile(var: 'CRON_CAPTURE_OUTGOING_ADDRESS'),
    );
    if ($invitations->IsEmpty()) {
        return;
    }

    $calendar = EventCalendar::FromEnvironment();
    if ($calendar === null) {
        $cron_logger->warning(message: 'Match invitations are waiting for the GOOGLE_CALENDAR_* settings.');
        return;
    }
    $invitations->Apply($calendar);
}


$operations = [
    new Cron(
        name: 'Email compleanni',
        functionName: 'birthday_emails',
        lastRun: new DateTime(datetime: '2025-01-01'),
        interval: new DateInterval(duration: 'P1D'),
    ),
    new Cron(
        name: 'Inviti eventi',
        functionName: 'event_invitations',
        lastRun: new DateTime(datetime: '2025-01-01'),
        interval: new DateInterval(duration: 'PT1H'),
    ),
    new Cron(
        name: 'Inviti partite',
        functionName: 'match_invitations',
        lastRun: new DateTime(datetime: '2025-01-01'),
        // Run every time, because intervals are stored in hours and moved matches cannot wait for one.
        interval: new DateInterval(duration: 'PT0H'),
    ),
];

foreach ($operations as $operation)
{
    try {
        run_daily_operation(defaultCron: $operation);
    } catch (\Throwable $ex) {
        echo "Job interruped by exception: " . $ex->getMessage();
        echo PHP_EOL . PHP_EOL;
    }
}
echo 'Cron ended.' . PHP_EOL;