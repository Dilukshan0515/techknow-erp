import Chart from 'chart.js/auto';

const data = window.TK_REPORT;

if (data) {
    Chart.defaults.color = '#8c89a8';
    Chart.defaults.borderColor = 'rgba(255, 255, 255, .08)';
    Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";

    const palette = ['#7c5cfc', '#4c8dff', '#35c47c', '#ff9f43', '#ff5c7a', '#b39dff', '#43d68b', '#ffb35c', '#7fb0ff', '#ff8da1'];
    const money = (v) => Number(v).toLocaleString('en-US', { maximumFractionDigits: 0 });
    const base = { responsive: true, maintainAspectRatio: false };
    const make = (id, config) => {
        const el = document.getElementById(id);
        if (el) new Chart(el, config);
    };
    const doughnut = (id, set) => make(id, {
        type: 'doughnut',
        data: { labels: set.labels, datasets: [{ data: set.values, backgroundColor: palette, borderWidth: 0 }] },
        options: {
            ...base,
            cutout: '62%',
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 10, padding: 14 } },
                tooltip: { callbacks: { label: (c) => ` ${c.label}: ${money(c.parsed)}` } },
            },
        },
    });

    if (data.daily) {
        make('chart-daily', {
            type: 'line',
            data: {
                labels: data.daily.labels,
                datasets: [
                    { label: 'Net sales', data: data.daily.sales, borderColor: '#7c5cfc', backgroundColor: 'rgba(124, 92, 252, .18)', fill: true, tension: .35, pointRadius: 2 },
                    { label: 'Collected', data: data.daily.collected, borderColor: '#35c47c', backgroundColor: 'rgba(53, 196, 124, .1)', tension: .35, pointRadius: 2 },
                ],
            },
            options: {
                ...base,
                interaction: { mode: 'index', intersect: false },
                scales: { y: { beginAtZero: true, ticks: { callback: money } } },
            },
        });
    }

    if (data.products) {
        make('chart-products', {
            type: 'bar',
            data: {
                labels: data.products.labels,
                datasets: [
                    { label: 'Revenue', data: data.products.revenue, backgroundColor: '#7c5cfc', borderRadius: 6 },
                    { label: 'Profit', data: data.products.profit, backgroundColor: '#35c47c', borderRadius: 6 },
                ],
            },
            options: { ...base, indexAxis: 'y', scales: { x: { beginAtZero: true, ticks: { callback: money } } } },
        });
    }

    if (data.category) doughnut('chart-category', data.category);
    if (data.methods) doughnut('chart-methods', data.methods);
}
