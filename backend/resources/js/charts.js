import { ArcElement, BarController, BarElement, CategoryScale, Chart, DoughnutController, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip } from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip);

const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
const fade = (color, from) => ({ chart }) => {
  const { ctx, chartArea } = chart;
  if (!chartArea) return 'transparent';
  const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
  gradient.addColorStop(0, color + from);
  gradient.addColorStop(1, color + '00');
  return gradient;
};

// A thin line that follows the pointer across the days.
const guide = {
  id: 'guide',
  beforeDatasetsDraw(chart) {
    const point = chart.config.type === 'line' && chart.tooltip?.getActiveElements()[0];
    if (!point) return;
    const { ctx, chartArea } = chart;
    ctx.save();
    ctx.strokeStyle = css('--soft');
    ctx.globalAlpha = .5;
    ctx.beginPath();
    ctx.moveTo(point.element.x, chartArea.top);
    ctx.lineTo(point.element.x, chartArea.bottom);
    ctx.stroke();
    ctx.restore();
  },
};

function settings(type, { labels, series }) {
  const colors = [1, 2, 3, 4, 5].map((n) => css(`--c${n}`));
  const [ink, soft, line, card] = ['--ink', '--soft', '--line', '--card'].map(css);
  const spark = type === 'spark';
  const axes = {
    x: { display: !spark, grid: { display: false }, border: { display: false }, ticks: { color: soft, maxRotation: 0, autoSkipPadding: 26 } },
    y: { display: !spark, beginAtZero: true, grace: spark ? '8%' : 0, grid: { color: line }, border: { display: false }, ticks: { color: soft, precision: 0, maxTicksLimit: 6 } },
  };
  const options = {
    responsive: true,
    maintainAspectRatio: false,
    animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 700, easing: 'easeOutQuart' },
    font: { family: 'Mukta' },
    interaction: type === 'donut' ? {} : { mode: 'index', intersect: false },
    plugins: {
      tooltip: {
        enabled: !spark, backgroundColor: ink, titleColor: card, bodyColor: card, padding: 10, cornerRadius: 10, boxPadding: 5, usePointStyle: true,
        titleFont: { family: 'Mukta', weight: 'normal' }, bodyFont: { family: 'Mukta', size: 13, weight: 'bold' },
      },
    },
  };
  const values = Object.entries(series);

  if (type === 'donut') {
    return {
      type: 'doughnut',
      data: { labels, datasets: [{ data: values[0][1], backgroundColor: colors, borderColor: card, borderWidth: 3, borderRadius: 6, hoverOffset: 6 }] },
      options: { ...options, cutout: '70%', layout: { padding: 6 } },
    };
  }
  if (type === 'bar') {
    return {
      type: 'bar',
      data: { labels, datasets: values.map(([label, data], n) => ({ label, data, backgroundColor: colors[n], borderRadius: 6, maxBarThickness: 38 })) },
      options: { ...options, scales: { ...axes, x: { ...axes.x, ticks: { ...axes.x.ticks, autoSkip: false, callback(value) { return this.getLabelForValue(value).split(' and '); } } } } },
    };
  }
  return {
    type: 'line',
    plugins: spark ? [] : [guide],
    data: {
      labels,
      datasets: values.map(([label, data], n) => ({
        label, data, borderColor: colors[n], backgroundColor: fade(colors[n], n ? '14' : '40'), fill: true, borderWidth: spark ? 2 : 2.5, cubicInterpolationMode: 'monotone',
        pointRadius: 0, pointHoverRadius: spark ? 0 : 5, pointBackgroundColor: colors[n], pointBorderColor: card, pointHoverBorderColor: card, pointHoverBorderWidth: 2,
      })),
    },
    options: { ...options, events: spark ? [] : undefined, scales: axes },
  };
}

const drawn = new Map();
export function clear() {
  drawn.forEach((chart) => chart.destroy());
  drawn.clear();
}
export async function draw() {
  await document.fonts.ready;
  clear();
  Chart.defaults.font.family = 'Mukta';
  document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    drawn.set(canvas, new Chart(canvas, settings(canvas.dataset.chart, JSON.parse(canvas.dataset.values))));
  });
}
