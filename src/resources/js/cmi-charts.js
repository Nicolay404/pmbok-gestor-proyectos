import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
);

const prefersReducedMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

function initCmiCharts() {
    const canvases = document.querySelectorAll('canvas[data-cmi-chart]');
    if (canvases.length === 0) {
        return;
    }

    const reduceMotion = prefersReducedMotion();

    canvases.forEach((canvas) => {
        if (!(canvas instanceof HTMLCanvasElement)) {
            return;
        }

        const payloadId = canvas.getAttribute('data-cmi-chart');
        const payloadNode = payloadId ? document.getElementById(payloadId) : null;
        if (!payloadNode) {
            return;
        }

        let config;
        try {
            config = JSON.parse(payloadNode.textContent || '{}');
        } catch {
            return;
        }

        if (!config.type || !config.data) {
            return;
        }

        const isHorizontalBar = config.indexAxis === 'y';
        const hasScales = config.type === 'bar' || config.type === 'line';
        const tickPrecision = typeof config.precision === 'number' ? config.precision : config.type === 'line' ? 2 : 0;

        new Chart(canvas, {
            type: config.type,
            data: config.data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: reduceMotion ? false : { duration: 420 },
                indexAxis: isHorizontalBar ? 'y' : 'x',
                plugins: {
                    legend: {
                        display: Boolean(config.showLegend),
                        position: 'bottom',
                        labels: {
                            color: '#1F1B2E',
                            boxWidth: 12,
                            padding: 14,
                            font: { family: "'Inter Variable', system-ui, sans-serif", size: 12 },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#1F1B2E',
                        titleColor: '#FFFFFF',
                        bodyColor: '#FFFFFF',
                        padding: 10,
                        cornerRadius: 8,
                    },
                },
                scales: hasScales
                    ? {
                          x: {
                              beginAtZero: config.type === 'bar',
                              ticks: {
                                  precision: config.type === 'bar' ? 0 : undefined,
                                  color: '#5E5873',
                                  font: { family: "'JetBrains Mono', monospace", size: 11 },
                              },
                              grid: { color: '#F3EEFF' },
                          },
                          y: {
                              beginAtZero: config.beginAtZero !== false,
                              ticks: {
                                  precision: tickPrecision,
                                  color: '#5E5873',
                                  font: { family: "'Inter Variable', system-ui, sans-serif", size: 12 },
                              },
                              grid: { display: !isHorizontalBar, color: '#F3EEFF' },
                          },
                      }
                    : undefined,
            },
        });
    });
}

document.addEventListener('DOMContentLoaded', initCmiCharts);
