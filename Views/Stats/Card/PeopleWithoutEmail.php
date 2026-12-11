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
            title: `Correggi i dati`,
        }).addClass('link-underline link-underline-opacity-0 link-underline-opacity-75-hover text-reset');

        if (i.sex === 'F') {
            $link.html('<i class="bi bi-gender-female me-1 text-secondary" aria-hidden="true"></i>');
        } else if(i.sex === 'M') {
            $link.html('<i class="bi bi-gender-male me-1 text-secondary" aria-hidden="true"></i>');
        }

        $link.append(
            document.createTextNode(`${i.surname} `),
            $('<em>').text(i.name),
            document.createTextNode(` (${i.age})`)
        );
        
        return $('<li>').addClass('list-group-item').append($link);
    }
</script>