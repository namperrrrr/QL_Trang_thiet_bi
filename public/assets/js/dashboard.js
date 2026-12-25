'use strict';

if (typeof window.Chart === 'function') {
    const format = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 2 });
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#51617c';

    for (const canvas of document.querySelectorAll('[data-report-chart]')) {
        const { type, labels, unit, series } = JSON.parse(canvas.dataset.reportChart);
        const doughnut = type === 'doughnut';
        const horizontal = type === 'bar' && unit !== 'VNĐ';
        new Chart(canvas, {
            type,
            data: {
                labels,
                datasets: series.map(({ label, data, color }) => ({
                    label, data: data.map(Number), borderColor: doughnut ? '#fff' : color, backgroundColor: color,
                    borderWidth: type === 'line' ? 2 : 1, borderRadius: type === 'bar' ? 4 : 0, tension: 0.2,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: horizontal ? 'y' : 'x',
                animation: reducedMotion ? false : { duration: 350 },
                plugins: {
                    legend: { display: doughnut || series.length > 1, position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => (doughnut ? ctx.label : ctx.dataset.label) + ' · ' + format.format(ctx.raw) + ' ' + unit,
                        },
                    },
                },
                scales: doughnut ? {} : {
                    [horizontal ? 'x' : 'y']: { beginAtZero: true, ticks: { precision: unit === 'VNĐ' ? 2 : 0 } },
                },
            },
        });
        const plot = canvas.closest('[data-plot]');
        plot.dataset.ready = 'true';
        plot.querySelector('[data-chart-fallback]').hidden = true;
    }
}
