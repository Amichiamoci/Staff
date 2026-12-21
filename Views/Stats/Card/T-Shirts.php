<?php

require_once __DIR__ . '/Card.php'; 

$render_async_card(
    title:            'Magliette',
    icon:             'bi bi-tag text-info-emphasis',
    cardLink:         '/staff/t_shirts',
    jsonBase:         '/stats/t_shirts',
    mapperJsName:     't_shirts_js_decoder',
    nothingFoundHTML: '<li class="list-group-item user-select-none">Nessuna maglia trovata</li>',
    yearSelection:    true,
    parishSelection:  true,
);

?>

<script>
    function t_shirts_js_decoder(i) {
        return $('<li>').addClass('list-group-item').append(
            $('<strong>').text(i.size),
            ': ',
            $('<output>').addClass('font-monospace').text(i.number),
        );
    }
</script>
