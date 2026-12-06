import {
    Chart,
    DoughnutController,
    BarController,
    ArcElement,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
} from 'chart.js';

Chart.register(
    DoughnutController,
    BarController,
    ArcElement,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend
);

const dataEl = document.getElementById('reports-data');

if (dataEl) {
    const taskData = JSON.parse(dataEl.dataset.tasks);
    const departmentData = JSON.parse(dataEl.dataset.departments);

    const isDark = () => document.documentElement.classList.contains('dark');
    const textColor = () => (isDark() ? '#e5e7eb' : '#374151');
    const gridColor = () => (isDark() ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.08)');

    const charts = [];

    // 1) Tasks by status
    const statusCanvas = document.getElementById('task-status-chart');

    if (statusCanvas) {
        charts.push(new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: taskData.labels,
                datasets: [{
                    data: taskData.values,
                    backgroundColor: ['#94a3b8', '#3b82f6', '#f59e0b', '#10b981'],
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { position: 'bottom', labels: { color: textColor() } },
                },
            },
        }));
    }

    // 2) Tasks by department
    const departmentCanvas = document.getElementById('department-chart');

    if (departmentCanvas) {
        charts.push(new Chart(departmentCanvas, {
            type: 'bar',
            data: {
                labels: departmentData.labels,
                datasets: [
                    { label: 'Done', data: departmentData.done, backgroundColor: '#10b981' },
                    { label: 'Open', data: departmentData.open, backgroundColor: '#3b82f6' },
                    { label: 'Overdue', data: departmentData.overdue, backgroundColor: '#f43f5e' },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { stacked: true, ticks: { color: textColor() }, grid: { color: gridColor() } },
                    y: { stacked: true, beginAtZero: true, ticks: { color: textColor(), precision: 0 }, grid: { color: gridColor() } },
                },
                plugins: {
                    legend: { position: 'bottom', labels: { color: textColor() } },
                },
            },
        }));
    }

    // Dark / Light toggle korle chart er rong abar bodlai
    const applyTheme = () => {
        charts.forEach((chart) => {
            if (chart.options.plugins.legend && chart.options.plugins.legend.labels) {
                chart.options.plugins.legend.labels.color = textColor();
            }

            if (chart.options.scales) {
                Object.values(chart.options.scales).forEach((scale) => {
                    scale.ticks.color = textColor();
                    scale.grid.color = gridColor();
                });
            }

            chart.update();
        });
    };

    new MutationObserver(applyTheme).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
}