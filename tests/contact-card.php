<?php

declare(strict_types=1);

use Amichiamoci\Models\{DocumentType, Person, User};

require __DIR__ . '/fixture.php';

$person = new Person(7, 'Zoë', 'Fixture, Jr.; Rossi', 30);
$person->DocumentType = new DocumentType(1, 'Fixture');
$user = new User(1, 'Fixture', time());
$P = '';
foreach ([false, true] as $hasDetails) {
    $person->BirthDate = $hasDetails ? '29/02/2000' : '';
    $person->Email = $hasDetails ? 'fixture@example.invalid' : null;
    $person->Phone = $hasDetails ? '+39 000 0000000' : null;
    ob_start();
    require dirname(__DIR__) . '/Views/Shared/Person.php';
    $page = Dom\HTMLDocument::createFromString(ob_get_clean(), LIBXML_NOERROR);
    $link = $page->querySelector('header a[download$=".vcf"]');
    check($link?->getAttribute('download') === 'Zoë Fixture, Jr.; Rossi.vcf', 'Expected a named contact download.');
    check($link->getAttribute('data-contact-name') === $person->Name
        && $link->getAttribute('data-contact-surname') === $person->Surname
        && $link->getAttribute('data-contact-birthday') === ($hasDetails ? '2000-02-29' : '')
        && $link->getAttribute('data-contact-email') === ($person->Email ?? '')
        && $link->getAttribute('data-contact-phone') === ($person->Phone ?? ''),
        'The name link must provide the displayed person’s contact details to the download handler.');
}
echo "Contact download checks passed.\n";
