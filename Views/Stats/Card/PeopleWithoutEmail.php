<?php

require_once __DIR__ . '/Card.php'; 

$render_async_card(
    title:            'Persone senza email',
    icon:             'bi bi-envelope-exclamation text-warning',
    jsonBase:         '/stats/people_without_email',
    mapperJsName:     'no_email_js_decoder',
    nothingFoundHTML: '<li class="list-group-item user-select-none text-success">Nessuna anagrafica senza email!</li>',
    yearSelection:    false,
    parishSelection:  false,
);

?>

<script>
    function no_email_js_decoder(i) {
        const $link = $('<a>').attr({
            href: `${BasePath}/staff/edit_anagrafica?id=${i.id}`,
            title: `Modifica i dati di ${i.full_name}`,
        }).addClass('link-underline link-underline-opacity-0 link-underline-opacity-hover-75 text-reset').text(`${i.full_name} (${i.age})`);
        return $('<li>').addClass('list-group-item').append($link);
    }
</script>