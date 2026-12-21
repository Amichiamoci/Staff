<?php

require_once __DIR__ . '/Card.php'; 

$render_async_card(
    title:            'Parrocchie',
    icon:             'bi bi-houses text-info-emphasis',
    type:             'chart',
    jsonBase:         '/stats/parishes',
    mapperJsName:     'parishes_render',
    yearSelection:    true,
    parishSelection:  false,
);

?>

<script>
    function parishes_render(dict, $canvas, $status) {

        const data = [];
        for (const [parish, count] of Object.entries(dict))
        {
            data.push({
                parish: parish,
                count: Number(count)
            });
        }
        const sorted = data.sort((a, b) => a.parish.localeCompare(b.parish));

        const options = {
            responsive: true,
            plugins: {
                legend: {
                    display: false,
                },
                title: {
                    display: false,
                    text: ''
                }
            }
        };
        try {
            const chart = new Chart(
                $canvas[0],
                {
                    type: 'pie',
                    data: {
                        labels: sorted.map(row => row.parish),
                        datasets: [
                            { 
                                label: 'Iscritti', 
                                data: sorted.map(row => row.count) 
                            }
                        ]
                    },
                    options,
                }
            );
            $status.text('');
            return chart;
        } catch {
            $status.text('Impossibile caricare la distribuzione per parrocchie.');
        }
    }
</script>