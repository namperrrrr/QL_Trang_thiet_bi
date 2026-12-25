'use strict';

if (typeof window.Chart === 'function') {
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#51617c';

    const activityCanvas = document.getElementById('activity-chart');
    const activity = JSON.parse(activityCanvas.dataset.chart);
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    new Chart(activityCanvas, {
        type: 'line',
        data: {
            labels: activity.months,
            datasets: [
                {
                    label: 'Mượn',
                    data: activity.borrowed,
                    borderColor: '#285de0',
                    backgroundColor: 'rgba(40, 93, 224, 0.08)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 3,
                },
                {
                    label: 'Trả',
                    data: activity.returned,
                    borderColor: '#0d8b6f',
                    backgroundColor: '#0d8b6f',
                    borderDash: [5, 4],
                    tension: 0.3,
                    pointRadius: 3,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 500 },
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#e7edf6' },
                    ticks: { precision: 0, maxTicksLimit: 5 },
                },
            },
        },
    });

    const activityPlot = activityCanvas.closest('[data-plot]');
    activityPlot.dataset.ready = 'true';
    activityPlot.querySelector('[data-chart-fallback]').hidden = true;

    const statusCanvas = document.getElementById('status-chart');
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
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 500 },
            cutout: '73%',
            plugins: { legend: { display: false } },
        },
    });

    statusCanvas.closest('[data-plot]').dataset.ready = 'true';
}
