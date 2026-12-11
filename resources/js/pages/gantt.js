// Planning en Gantt (frappe-gantt, licence MIT)
import Gantt from 'frappe-gantt';
// Le paquet n'exporte pas sa feuille de style : import par chemin direct
import '../../../node_modules/frappe-gantt/dist/frappe-gantt.css';

const cadre = document.getElementById('gantt');
if (cadre) {
    const formulaire = document.getElementById('filtres-gantt');
    const vide = document.getElementById('gantt-vide');
    const compteur = document.getElementById('gantt-compteur');
    const feries = JSON.parse(cadre.dataset.feries || '[]');
    let gantt = null;
    let vue = 'Week';

    const echapper = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    async function charger() {
        const params = new URLSearchParams(new FormData(formulaire));
        if (cadre.dataset.mien === '1') params.set('mien', '1');
        cadre.setAttribute('aria-busy', 'true');
        try {
            const { taches } = await window.mgp.requete(`${cadre.dataset.url}?${params}`);
            compteur.textContent = `${taches.length} dossier${taches.length > 1 ? 's' : ''}`;
            cadre.innerHTML = '';
            vide.hidden = taches.length > 0;
            if (!taches.length) return;
            gantt = new Gantt(cadre, taches, {
                language: 'fr',
                view_mode: vue,
                readonly: true,
                bar_height: 26,
                padding: 14,
                today_button: false,
                infinite_padding: false,
                holidays: {
                    'var(--g-weekend-highlight-color)': 'weekend',
                    'rgba(241, 143, 1, .16)': feries,
                },
                popup: (ctx) => {
                    const t = ctx.task;
                    ctx.set_title(echapper(t.name));
                    ctx.set_subtitle(echapper(`${t.statut}${t.collaborateur ? ' · ' + t.collaborateur : ''}`));
                    ctx.set_details(
                        `Du ${new Date(t.start).toLocaleDateString('fr-FR')} au ${new Date(t.end).toLocaleDateString('fr-FR')}`
                        + (t.echeance ? `<br>Échéance : ${echapper(t.echeance)}` : '')
                        + `<br>${echapper(t.heures)} h prévues`
                        + (t.url ? `<br><a href="${echapper(t.url)}">Ouvrir la fiche</a>` : ''),
                    );
                },
            });
        } catch (e) {
            window.mgp.notifier(e.message, 'erreur');
        } finally {
            cadre.removeAttribute('aria-busy');
        }
    }

    formulaire.addEventListener('change', charger);
    formulaire.addEventListener('submit', (e) => { e.preventDefault(); charger(); });
    document.querySelectorAll('[data-vue-gantt]').forEach((b) => b.addEventListener('click', () => {
        vue = b.dataset.vueGantt;
        document.querySelectorAll('[data-vue-gantt]').forEach((x) => {
            x.classList.toggle('active', x === b);
            x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
        });
        if (gantt) gantt.change_view_mode(vue);
    }));
    document.getElementById('gantt-aujourdhui')?.addEventListener('click', () => gantt?.scroll_current?.());
    charger();
}
