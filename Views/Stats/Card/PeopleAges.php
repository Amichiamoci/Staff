<?php

require_once __DIR__ . '/Card.php'; 

$render_async_card(
    title:            'Età iscritti',
    icon:             'bi bi-person-up text-info-emphasis',
    type:             'chart',
    jsonBase:         '/stats/ages',
    mapperJsName:     'people_ages_render',
    yearSelection:    true,
    parishSelection:  false,
);

?>

<script>
    function people_ages_stats(data, ageTreshold = 17) {
        const entries = Object.entries(data).map(([age, count]) => ({
            age: Number(age),
            count: Number(count),
        }));
        entries.sort((a, b) => a.age - b.age);

        const total = entries.reduce((sum, e) => sum + e.count, 0);
        const avg = total ? entries.reduce((sum, e) => sum + e.age * e.count, 0) / total : 0;
        let median = 0;

        if (total % 2 === 0) {
            for (let i = 0, acc = 0; acc <= total/2 && i < entries.length; acc += entries[i].count, i++)
                median = entries[i].age;
        } else {
            let medianLeft = 0, medianRight = 0;
            for (let i = 0, acc = 0; acc < total/2 && i < entries.length; acc += entries[i].count, i++) 
                medianLeft = entries[i].age;
            for (let i = 0, acc = 0; acc < total/2+1 && i < entries.length; acc += entries[i].count, i++) 
                medianRight = entries[i].age;

            median = (medianLeft + medianRight) / 2;
        }

        const under = entries.filter(e => e.age <= ageTreshold).reduce((sum, e) => sum + e.count, 0);
        const over = total - under;
        const underPercentage = total ? (100 * under / total).toFixed(1) : '0';
        const overPercentage = total ? (100 * over / total).toFixed(1) : '0';

        return [total, avg, median, [under, underPercentage], [over, overPercentage]];
    }

    function people_ages_render(data, $canvas, $status) {

        const ageThreshold = 17;

        const ages = Object.keys(data).map(Number).filter(age => age >= 0);
        if (ages.length === 0) {
            $status.text('Nessun partecipante per questa edizione.');
            return;
        }

        const youngest = Math.min(...ages);
        const oldest = Math.max(...ages);
        const bins = Array.from({length: oldest - youngest + 1}, (_, index) => youngest + index);
        const $theme = $('html');
        const color = ($theme.css('--bs-body-color') ?? '').trim();
        const grid = ($theme.css('--bs-border-color') ?? '').trim();

        const [totalPeople, avg, median, under, over] = people_ages_stats(data);

        const plugins = [
            {
                id: 'age-divider',
                afterDatasetsDraw({ctx, chartArea, scales}) {
                    if (youngest > ageThreshold - 1 || oldest < ageThreshold) {
                        return;
                    }

                    // Category positions use indices into the age bins.
                    const left = scales.x.getPixelForValue(ageThreshold - 1 - youngest);
                    const right = scales.x.getPixelForValue(ageThreshold - youngest);
                    const x = (left + right) / 2;
                    ctx.save();
                    ctx.strokeStyle = '#e87500';
                    ctx.lineWidth = 2;
                    ctx.setLineDash([6, 4]);
                    ctx.beginPath();
                    ctx.moveTo(x, chartArea.top);
                    ctx.lineTo(x, chartArea.bottom);
                    ctx.stroke();
                    ctx.restore();
                },
            }
        ];
        const options = {
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    title: {display: true, text: 'Età (anni)', color},
                    ticks: {color, maxRotation: 0},
                    grid: {display: false},
                },
                y: {
                    beginAtZero: true,
                    title: {display: true, text: 'Partecipanti', color},
                    ticks: {color, precision: 0},
                    grid: {color: grid},
                },
            },
        };

        try {
            const chart = new Chart($canvas[0], {
                type: 'bar',
                plugins,
                data: {
                    labels: bins,
                    datasets: [{
                        label: 'Partecipanti',
                        data: bins.map(age => Number(data[age] ?? 0)),
                        backgroundColor: bins.map(age => {
                            if (age < 13 || age >= 60) {
                                return '#dc3545';
                            }
                            if (age >= 40) {
                                return '#b58100';
                            }
                            return age >= 18 ? '#198754' : '#0d6efd';
                        }),
                        categoryPercentage: 1,
                        barPercentage: 0.92,
                    }],
                },
                options,
            });
            $status.html(`<code class="text-reset">
                Età media: ${avg.toFixed(2)} (${median} mediana)<br />\n
                Under ${ageThreshold}: ${under[0]} (${under[1]}%)<br />\n
                Over   ${ageThreshold}: ${over[0]} (${over[1]}%)<br />\n
                </code>`);
            return chart;
        } catch {
            $status.text('Impossibile caricare la distribuzione per età.');
        }
    }
</script>