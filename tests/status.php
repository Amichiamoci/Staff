<?php

declare(strict_types=1);

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{Edition, Participant, Settings, ShirtSize};

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
unset($_ENV['APP_URL'], $_ENV['APP_URL_FILE']);
$year = (int)date('Y');
$status = static fn(): array => json_decode(request($db, '/status', StatusCode::Ok), true, flags: JSON_THROW_ON_ERROR);

$edition = new Edition($year, 'Fixture motto');
$edition->Update($db);
Settings::Save($db, 'participants_enabled', true);
check($status() === [
    'year' => $year,
    'motto' => 'Fixture motto',
    'status' => 'Le iscrizioni sono aperte!',
    'app_url' => 'https://app.amichiamoci.it',
], 'Wrong public status with the default app address.');

$_ENV['APP_URL'] = 'https://app.example.invalid';
check($status()['app_url'] === 'https://app.example.invalid', 'The configured app address is missing.');
$_ENV['APP_URL'] = '';
$response = $status();
check(array_key_exists('app_url', $response) && $response['app_url'] === null, 'An empty app address must be null.');

Settings::Save($db, 'participants_enabled', false);
check($status()['status'] === "Amichiamoci $year è in lavorazione", 'Wrong status for an edition in preparation.');

// Registrations from other years must not count.
Edition::New($db, $year - 1, 'Previous motto');
for ($i = 0; $i < 100; ++$i) {
    $person = fixturePerson($db, "person$i@example.invalid");
    Participant::Create($db, $person, null, null, 1, ShirtSize::M, $year);
    if ($i === 0) {
        Participant::Create($db, $person, null, null, 1, ShirtSize::M, $year - 1);
    }
    if ($i === 98) {
        check($status()['status'] === "Amichiamoci $year è in lavorazione", 'Wrong status for 99 participants.');
    }
}
check($status()['status'] === "100 persone partecipano ad Amichiamoci $year", 'Wrong status after registrations close.');
Settings::Save($db, 'participants_enabled', true);
check($status()['status'] === 'Oltre 100 persone sono già iscritti. Affrettati anche tu!', 'Wrong status for 100 participants.');

foreach ([99 => null, 149 => 100, 150 => 150, 199 => 150, 263 => 250] as $participants => $rounded) {
    check($edition->StatusMessage(true, $participants) === ($rounded === null
        ? 'Le iscrizioni sono aperte!'
        : "Oltre $rounded persone sono già iscritti. Affrettati anche tu!"), "Wrong open status for $participants participants.");
}
check($edition->StatusMessage(false, 163) === "163 persone partecipano ad Amichiamoci $year", 'The closed status must give the exact number.');

$db->query('DELETE FROM `participant`');
$db->query('DELETE FROM `edition`');
check($status() === [
    'year' => $year,
    'motto' => null,
    'status' => "Amichiamoci $year è in lavorazione",
    'app_url' => null,
], 'Wrong status without a current edition.');

echo "Public status checks passed.\n";
