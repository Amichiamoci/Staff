<?php

require_once __DIR__ . '/Card.php'; 

$render_async_card(
    title:            'Provenienze',
    icon:             'bi bi-globe-europe-africa-fill text-info-emphasis',
    type:             'pie-chart',
    jsonBase:         '/stats/origins',
    mapperJsName:     'origins_js_decoder',
    yearSelection:    false,
    parishSelection:  false,
);

?>

<script>
    function origins_js_decoder(data, canvas) {
        return new Chart(canvas[0],
            {
                type: 'pie',
                data: {
                    labels: data.map(row => row.place),
                    datasets: [
                        { 
                            label: 'Persone', 
                            data: data.map(row => row.births)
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
                            text: 'Luoghi di nascita'
                        }
                    }
                },
            }
        );
    }
</script>