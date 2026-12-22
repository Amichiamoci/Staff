<?php

use Amichiamoci\Models\User;

assert(isset($user) && $user instanceof User, 'var $user not valid');

require_once __DIR__ . '/Card.php'; 

$render_async_card(
    title:            'Problemi',
    icon:             'bi bi-person-exclamation text-warning',
    cardLink:         '/staff/problems',
    jsonBase:         '/stats/participants_problems',
    mapperJsName:     'problems_js_decoder',
    nothingFoundHTML: '<li class="list-group-item user-select-none text-success">Nessun problema con le iscrizioni!</li>',
    yearSelection:    true,
    parishSelection:  $user->Admin,
);

?>

<script>
    function problems_js_decoder(i) {
        return $('<li>').addClass('list-group-item')
            .toggleClass('text-warning', Number(i.count) > 1).text(`${i.name}: ${i.count}`);
    }
</script>
