<?php

assert(isset($usage['byToken']) && is_array($usage['byToken']));

require_once dirname(__DIR__) . '/Stats/Card/Card.php';

$total = array_sum($usage['byToken']);

?>
<section
    class="mb-4"
    aria-labelledby="usage-title"
>
    <h2 id="usage-title"
        class="h5 mb-3"
    >
        Traffico API
        <span class="text-body-secondary fw-normal fs-6">
            <code class="text-reset">
                <?= number_format($total, 0, ',', '.') ?>
            </code>
            richieste totali sui token attivi
        </span>
    </h2>
    <script>
        function usageToken(id) {
            const name = $('#token-' + id).text().trim();
            return $('<span>').addClass('font-monospace text-break').text('#' + id + ' ' + name);
        }

        function usageAddress(ip) {
            const $cell = $('[data-usage-ip]').filter(function () {
                return $(this).attr('data-usage-ip') === ip;
            }).first();
            const $address = $('<div>');
            if (!$cell.length) {
                return $address.text(ip === 'other' ? 'Altri indirizzi (non IPv4)' : ip);
            }
            return $address.append($cell.contents().clone());
        }

        function usageRanking(row) {
            const byToken = row.token_id !== undefined;
            const $label = byToken ? usageToken(row.token_id) : usageAddress(row.ip_address);
            const $count = $('<span>').addClass('text-nowrap fw-semibold').text(row.hits.toLocaleString('it-IT') + ' ');
            $count.append($('<small>').addClass('fw-normal text-body-secondary').text(row.share.toLocaleString('it-IT') + '%'));
            const $bar = $('<div>').addClass('progress-bar ' + (byToken ? 'bg-primary' : 'bg-success'))
                .css('width', row.share + '%');
            return $('<li>').addClass('list-group-item px-0').append(
                $('<div>').addClass('d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1').append($label, $count),
                $('<div>').addClass('progress').height(6).attr('aria-hidden', 'true').append($bar)
            );
        }

        function usageRecent(row) {
            const [date, time] = row.last_usage.split(' ');
            return $('<li>').addClass('list-group-item px-0').append(
                usageToken(row.token_id),
                $('<div>').addClass('d-flex flex-wrap align-items-center justify-content-between gap-1').append(
                    usageAddress(row.ip_address),
                    $('<small>').addClass('text-body-secondary').text(date.split('-').reverse().join('/') + ' ' + time)
                )
            );
        }
    </script>
    <div class="row g-3 dashboard-cards">
        <?php
        $cards = [
            'tokens'    => ['Token più utilizzati',           'bi bi-key text-info-emphasis'],
            'addresses' => ['Origini più attive',             'bi bi-globe2 text-success'],
            'recent'    => ['Ultima attività per token e IP', 'bi bi-clock-history text-info-emphasis'],
        ];
        foreach ($cards as $card => [$heading, $icon]) { ?>
            <div class="col-12 col-md-6 col-xl-4">
                <?php
                $render_async_card(
                    title: $heading,
                    jsonBase: '/api/usage?card=' . $card,
                    mapperJsName: $card === 'recent' ? 'usageRecent' : 'usageRanking',
                    nothingFoundHTML: '<li class="list-group-item text-body-secondary">Nessuna richiesta API registrata.</li>',
                    icon: $icon,
                    type: 'list',
                    yearSelection: false,
                );
                ?>
            </div>
        <?php } ?>
    </div>
</section>
