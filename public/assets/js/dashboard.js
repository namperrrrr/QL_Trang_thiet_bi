'use strict';

if (typeof window.Chart === 'function') {
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#51617c';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const options = {
        responsive: true,
        maintainAspectRatio: false,
        animation: reducedMotion ? false : { duration: 500 },
        plugins: { legend: { display: false } },
    };

    const categoryCanvas = document.getElementById('category-chart');
    if (categoryCanvas) {
        const categories = JSON.parse(categoryCanvas.dataset.chart);

        new Chart(categoryCanvas, {
            type: 'bar',
            data: {
                labels: categories.labels,
                datasets: [{ label: 'Thiết bị', data: categories.counts, backgroundColor: '#285de0', borderRadius: 4 }],
            },
            options: {
                ...options,
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 } },
                    y: {
                        grid: { display: false },
                        ticks: {
                            callback(value) {
                                const label = this.getLabelForValue(value);
                                const max = window.innerWidth < 576 ? 16 : 30;
                                return label.length > max ? label.slice(0, max - 1) + '…' : label;
                            },
                        },
                    },
                },
            },
        });

        const plot = categoryCanvas.closest('[data-plot]');
        plot.dataset.ready = 'true';
        plot.querySelector('[data-chart-fallback]').hidden = true;
    }

    const statusCanvas = document.getElementById('status-chart');
    if (statusCanvas) {
        const statuses = JSON.parse(statusCanvas.dataset.chart);

        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: statuses.labels,
                datasets: [{
                    data: statuses.counts,
                    backgroundColor: statuses.colors,
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    borderRadius: 4,
                }],
            },
            options: { ...options, cutout: '73%' },
        });

        statusCanvas.closest('[data-plot]').dataset.ready = 'true';
    }
}
