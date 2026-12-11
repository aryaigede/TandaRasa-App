/*
 * Grafik mood 7 hari (FR-15) sebagai komponen Alpine: x-data="moodChart(points)".
 *
 * - points: [{ label: 'Sab', date: 'Sabtu, 5 Desember', moodScore: 3 | null }], urut H-6 ke hari ini.
 * - Hari tanpa entri bernilai null dan tampil sebagai celah (spanGaps: false), bukan nol.
 * - Sumbu Y 1–5. Lebar sumbu Y dikunci 24 px supaya titik sejajar dengan baris hari di bawah grafik.
 * - Instance Chart.js disimpan di luar data Alpine (bukan proxy reaktif) dan dihancurkan sebelum
 *   dibuat ulang serta saat elemennya dilepas.
 */
const Y_AXIS_WIDTH = 24;

document.addEventListener('alpine:init', () => {
    window.Alpine.data('moodChart', (points) => {
        let chart = null;

        return {
            ready: false,
            failed: false,

            async init() {
                try {
                    const { Chart } = await import('./chart-setup.js');

                    chart?.destroy();
                    Chart.getChart(this.$refs.canvas)?.destroy();
                    chart = new Chart(this.$refs.canvas, chartConfig(points));
                    this.ready = true;
                } catch (error) {
                    console.error(error);
                    this.failed = true;
                }
            },

            destroy() {
                chart?.destroy();
                chart = null;
            },
        };
    });
});

function chartConfig(points) {
    const styles = getComputedStyle(document.documentElement);
    const token = (name) => styles.getPropertyValue(name).trim();
    const moodColor = (score) => (score === null ? 'transparent' : token(`--color-mood-${score}`));
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const font = { family: token('--font-sans'), size: 12 };

    return {
        type: 'line',
        data: {
            labels: points.map((point) => point.label),
            datasets: [
                {
                    data: points.map((point) => point.moodScore),
                    spanGaps: false,
                    borderColor: token('--color-brand-500'),
                    borderWidth: 3,
                    tension: 0.35,
                    pointRadius: 7,
                    pointHoverRadius: 9,
                    pointBackgroundColor: points.map((point) => moodColor(point.moodScore)),
                    pointBorderColor: token('--color-white'),
                    pointBorderWidth: 2,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reduceMotion ? false : { duration: 400 },
            layout: { padding: { top: 10, right: 0, bottom: 4, left: 0 } },
            scales: {
                x: {
                    offset: true,
                    ticks: { display: false },
                    grid: { display: false },
                    border: { display: false },
                },
                y: {
                    min: 1,
                    max: 5,
                    ticks: { stepSize: 1, color: token('--color-ink-muted'), font, padding: 6 },
                    grid: { color: token('--color-line') },
                    border: { display: false },
                    afterFit: (scale) => {
                        scale.width = Y_AXIS_WIDTH;
                    },
                },
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    displayColors: false,
                    titleFont: { ...font, weight: 'bold' },
                    bodyFont: font,
                    callbacks: {
                        title: (items) => points[items[0].dataIndex].date,
                        label: (item) => `Mood ${item.raw}`,
                    },
                },
            },
        },
    };
}
