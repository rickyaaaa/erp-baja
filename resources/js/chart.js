import { formatMoney, formatShort } from './format';

const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(`--color-${name}`).trim();

/**
 * Pembungkus Chart.js. Pustakanya baru diunduh ketika ada grafik di halaman.
 * series: [{label, data, kind: 'bar'|'line', color}] dalam satu sumbu Rupiah.
 */
export default (config) => ({
    chart: null,
    async init() {
        const { Chart, BarController, BarElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip } = await import('chart.js');
        Chart.register(BarController, BarElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip);
        Chart.defaults.font.family = "'Inter Variable', sans-serif";
        await document.fonts?.ready;
        if (!this.$refs.canvas) return;
        const horizontal = config.horizontal ?? false;
        const value = {
            beginAtZero: true,
            border: { display: false },
            grid: { color: css('line'), drawTicks: false },
            ticks: { color: css('ink-2'), padding: 8, maxTicksLimit: 5, callback: (v) => formatShort(v) },
        };
        const category = { border: { color: css('line') }, grid: { display: false }, ticks: { color: css('ink-2'), maxRotation: 0, autoSkipPadding: 12 } };

        this.chart = new Chart(this.$refs.canvas, {
            type: 'bar',
            data: {
                labels: config.labels,
                datasets: config.series.map((s) => ({
                    type: s.kind ?? 'bar',
                    label: s.label,
                    data: s.data,
                    order: s.kind === 'line' ? 0 : 1,
                    backgroundColor: s.color,
                    ...(s.kind === 'line'
                        ? { borderColor: s.color, borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, pointHoverBorderColor: '#fff', pointHoverBorderWidth: 2, pointBackgroundColor: s.color, borderCapStyle: 'round', borderJoinStyle: 'round' }
                        : { maxBarThickness: 24, borderRadius: 4, borderSkipped: 'start', categoryPercentage: 0.8, barPercentage: 0.85 }),
                })),
            },
            options: {
                indexAxis: horizontal ? 'y' : 'x',
                maintainAspectRatio: false,
                animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 200 },
                interaction: { mode: 'index', intersect: false, axis: horizontal ? 'y' : 'x' },
                font: { family: 'Inter Variable' },
                scales: horizontal ? { x: value, y: category } : { x: category, y: value },
                plugins: {
                    tooltip: {
                        backgroundColor: css('ink'),
                        padding: 10,
                        cornerRadius: 8,
                        boxWidth: 8,
                        boxHeight: 8,
                        boxPadding: 4,
                        titleFont: { family: 'Inter Variable', weight: 600 },
                        bodyFont: { family: 'Inter Variable' },
                        callbacks: { label: (c) => ` ${c.dataset.label}: ${formatMoney(horizontal ? c.parsed.x : c.parsed.y)}` },
                    },
                },
            },
        });
    },
    destroy() {
        this.chart?.destroy();
    },
});
