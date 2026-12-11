$(function () {
    const $form = $('#collision-search');
    const $controls = $form.find('fieldset');
    const $status = $('#collision-status');
    const $results = $('#collision-results');

    // Keep the end date visible when a match crosses midnight.
    function formatMatchTime(start, end) {
        const startDate = start.slice(0, 10);
        const endDate = end.slice(0, 10);
        const endLabel = startDate === endDate ? end.slice(11, 16) : end.slice(0, 16);
        return start.slice(0, 16) + ' – ' + endLabel;
    }

    // The response uses first_ and second_ prefixes for the two matches in each pair.
    function matchDetails(collision, prefix) {
        const time = formatMatchTime(collision[prefix + '_start'], collision[prefix + '_end']);
        const field = collision[prefix + '_field'] ?? 'Campo da definire';
        const location = collision[prefix + '_sport'] + ', ' + field;

        return $('<li>').append(
            collision[prefix + '_button'] ?? $('<strong>').text(collision[prefix + '_teams']),
            $('<small>', {class: 'd-block', text: time}),
            $('<small>', {class: 'd-block', text: location})
        );
    }

    // A negative gap means the matches overlap, even when field coordinates are missing.
    function describeCollision(collision) {
        if (collision.gap_seconds < 0) {
            return 'Sovrapposizione';
        }
        const minutes = Math.floor(collision.gap_seconds / 60);
        const kilometres = (collision.meters / 1000).toLocaleString('it-IT', {maximumFractionDigits: 2});
        return 'Trasferimento: ' + minutes + ' min per ' + kilometres + ' km';
    }

    // Group by ID so participants who share a name still get separate cards.
    function showResults(collisions) {
        const listsByPerson = new Map();
        for (const collision of collisions) {
            if (!listsByPerson.has(collision.person_id)) {
                const $list = $('<ul>', {class: 'list-group list-group-flush'});
                const $card = $('<article>', {class: 'card'}).append(
                    $('<h2>', {class: 'card-header h5 mb-0', text: collision.person}),
                    $list
                );
                $('<div>', {class: 'col'}).append($card).appendTo($results);
                listsByPerson.set(collision.person_id, $list);
            }

            // Mark each pair separately because one participant can have both kinds of conflict.
            const severity = collision.gap_seconds < 0 ? 'danger' : 'warning';
            $('<li>', {class: 'list-group-item'}).append(
                $('<span>', {class: 'badge text-bg-' + severity, text: describeCollision(collision)}),
                $('<ol>', {class: 'mt-2 mb-0 ps-4'}).append(
                    matchDetails(collision, 'first'),
                    matchDetails(collision, 'second')
                )
            ).appendTo(listsByPerson.get(collision.person_id));
        }
        $results.prop('hidden', collisions.length === 0);
        $status.text(collisions.length ? 'Conflitti trovati: ' + collisions.length : 'Nessun conflitto trovato.');
    }

    // Only a valid form with no pending search may start another request.
    $form.validate();
    $form.on('submit', function (event) {
        event.preventDefault();
        if ($controls.prop('disabled') || !$form.valid()) {
            return;
        }

        // Send numeric durations keyed by sport area, as expected by the collision query.
        const minutesByArea = {};
        $form.find('[data-area]').each(function () {
            minutesByArea[this.dataset.area] = Number(this.value);
        });
        const search = {
            year: $form.find('[name=year]').val(),
            parish: $form.find('[name=parish]').val(),
            durations: JSON.stringify(minutesByArea)
        };

        // Clear the previous report and lock the inputs until this request finishes.
        $controls.prop('disabled', true);
        $results.prop('hidden', true).empty();
        $status.text('Ricerca in corso…');

        $.getJSON(this.action, search)
            .done(showResults)
            .fail(function (request) {
                // Another tab can already be running a search for the same user.
                $status.text(request.status === 429 ? 'Ricerca già in corso.' : 'Ricerca non riuscita. Riprova.');
            })
            .always(function () {
                $controls.prop('disabled', false);
            });
    });
});
