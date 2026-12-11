// Graphiques (Chart.js, licence MIT) — données lues dans les attributs data-*.
import { Chart, ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend, LinearScale, LineController, LineElement, PointElement, Tooltip, Filler } from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend, LinearScale, LineController, LineElement, PointElement, Tooltip, Filler);

const couleurs = () => {
    const s = getComputedStyle(document.documentElement);
    return { texte: s.getPropertyValue('--mg-muted').trim() || '#5d6483', ligne: s.getPropertyValue('--mg-line').trim() || '#e3e6f0', titre: s.getPropertyValue('--mg-titre').trim() };
};

const graphiques = [];

function configurer() {
    const c = couleurs();
    Chart.defaults.font.family = "'Manrope', system-ui, sans-serif";
    Chart.defaults.color = c.texte;
    Chart.defaults.borderColor = c.ligne;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
}

function dessiner() {
    configurer();
    graphiques.forEach((g) => g.destroy());
    graphiques.length = 0;
    document.querySelectorAll('canvas[data-graphique]').forEach((canvas) => {
        const config = JSON.parse(canvas.dataset.graphique);
        if (config.type === 'doughnut') {
            config.options = { cutout: '68%', plugins: { legend: { position: 'bottom' } }, ...(config.options || {}) };
        } else {
            config.options = {
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, grid: { color: couleurs().ligne } }, x: { grid: { display: false } } },
                plugins: { legend: { position: 'bottom' } },
                ...(config.options || {}),
            };
        }
        graphiques.push(new Chart(canvas, config));
    });
}

dessiner();
document.addEventListener('mgp:theme', dessiner);
