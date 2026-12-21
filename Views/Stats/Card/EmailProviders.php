<?php

require_once __DIR__ . '/Card.php'; 

$render_async_card(
    title:            'Provider di email',
    icon:             'bi bi-envelope-at text-info-emphasis',
    type:             'pie-chart',
    jsonBase:         '/stats/email_providers',
    mapperJsName:     'email_providers_js_decoder',
    yearSelection:    false,
    parishSelection:  false,
);

?>

<script>
    function email_providers_js_decoder(data, canvas) {
        return new Chart(canvas[0],
            {
                type: 'pie',
                data: {
                    labels: data.map(row => row.provider),
                    datasets: [
                        { 
                            label: 'Totale', 
                            data: data.map(row => row.email)
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false,
                        },
                        title: {
                            display: false,
                            text: 'Fornitori di posta delle anagrafiche'
                        }
                    }
                },
            }
        );
    }
</script>