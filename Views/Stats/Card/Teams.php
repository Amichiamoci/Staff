<?php

use Amichiamoci\Models\User;

assert(isset($user) && $user instanceof User, 'var $user not valid');

require_once __DIR__ . '/Card.php'; 

$render_async_card(
    title:            'Squadre',
    icon:             'bi bi-people text-info-emphasis',
    cardLink:         '/teams',
    jsonBase:         '/stats/teams_list',
    mapperJsName:     'team_js_decoder',
    nothingFoundHTML: '<li class="list-group-item user-select-none">Nessuna squadra trovata</li>',
    yearSelection:    true,
    parishSelection:  $user->Admin,
);

?>

<script>
    function team_js_decoder(i) {
        const $link = $('<a>')
            .attr({
                href: `${BasePath}/teams#squadra-${i.id}`,
                title: `Vai alla squadra ${i.name}`,
            })
            .addClass('text-reset link-underline link-underline-opacity-0')
            .text(`${i.name} (${i.sport})`);
        return $('<li>').addClass('list-group-item').append($link).get(0);
    }
</script>
