/*
 * Bagian Chart.js yang dipakai grafik mood saja (tree-shaking). Dimuat dinamis oleh mood-chart.js,
 * jadi hanya diunduh di halaman yang punya grafik.
 */
import {
    CategoryScale,
    Chart,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip);

export { Chart };
