// Fiche dossier : suggestions de réaffectation et totaux de ventilation.
const fiche = document.getElementById('fiche-dossier');
if (fiche) {
    // Suggestions « planification intelligente » (règles) pour la réaffectation.
    const zone = document.getElementById('suggestions');
    const role = document.getElementById('reaffecter-role');
    const select = document.getElementById('reaffecter-user');
    async function suggerer() {
        if (!zone || !role) return;
        zone.innerHTML = '<span class="text-muted small">Calcul des suggestions…</span>';
        try {
            const r = await window.mgp.requete(`${zone.dataset.url}?role=${encodeURIComponent(role.value)}`);
            zone.innerHTML = '';
            if (!r.suggestions.length) {
                zone.innerHTML = '<span class="text-muted small">Aucun intervenant disponible avec ce rôle.</span>';
                return;
            }
            r.suggestions.forEach((s) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'btn btn-sm btn-doux';
                b.title = s.explication || s.raison;
                b.innerHTML = '<i class="bi bi-stars" aria-hidden="true"></i>';
                b.append(` ${s.nom} · ${s.taux} %`);
                b.addEventListener('click', () => { select.value = String(s.user_id); select.focus(); });
                zone.appendChild(b);
            });
            // Classement expliqué par l'IA (Claude) : une phrase par proposition.
            if (r.fournisseur === 'claude') {
                const liste = document.createElement('ul');
                liste.className = 'suggestions-ia w-100';
                r.suggestions.filter((s) => s.explication).forEach((s) => {
                    const li = document.createElement('li');
                    const nom = document.createElement('strong');
                    nom.textContent = s.nom;
                    li.append(nom, ` : ${s.explication}`);
                    liste.appendChild(li);
                });
                const note = document.createElement('p');
                note.className = 'suggestions-ia w-100 mb-0 ps-0';
                note.innerHTML = '<i class="bi bi-robot" aria-hidden="true"></i>';
                note.append(' Classement expliqué par l\'IA. Charges et capacités calculées par MG Planner.');
                zone.append(liste, note);
            }
        } catch (e) {
            zone.innerHTML = '';
            window.mgp.notifier(e.message, 'erreur');
        }
    }
    role?.addEventListener('change', suggerer);
    document.getElementById('modale-reaffecter')?.addEventListener('shown.bs.modal', suggerer);

    // Totaux de ventilation recalculés à la saisie.
    const table = document.querySelector('.ventilation-table');
    const recalculer = () => {
        if (!table) return;
        let general = 0;
        table.querySelectorAll('tbody tr').forEach((tr) => {
            let total = 0;
            tr.querySelectorAll('input').forEach((i) => { total += parseFloat(String(i.value).replace(',', '.')) || 0; });
            general += total;
            const cellule = tr.querySelector('[data-total-ligne]');
            if (cellule) cellule.textContent = total.toLocaleString('fr-FR', { maximumFractionDigits: 2 });
        });
        const g = table.querySelector('[data-total-general]');
        if (g) g.textContent = general.toLocaleString('fr-FR', { maximumFractionDigits: 2 });
    };
    table?.addEventListener('input', recalculer);
    recalculer();
}
