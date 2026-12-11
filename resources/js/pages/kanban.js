// Kanban par statut : glisser-déposer natif, transitions contrôlées côté client ET serveur.
const tableau = document.getElementById('kanban');
if (tableau) {
    const transitions = JSON.parse(tableau.dataset.transitions);
    const encadrement = tableau.dataset.encadrement === '1';
    const reservees = (de, vers) => (vers === 'revue_associe' && de === 'revue_en_cours') || vers === 'liasse_envoyee' || de === 'liasse_envoyee';
    const autorisee = (de, vers) => (transitions[de] || []).includes(vers) && (encadrement || !reservees(de, vers));
    let carteEnCours = null;

    const compter = () => tableau.querySelectorAll('.kanban__colonne').forEach((c) => {
        c.querySelector('[data-compteur]').textContent = c.querySelectorAll('.kanban__carte').length;
    });

    async function deplacer(carte, colonne) {
        const de = carte.dataset.statut;
        const vers = colonne.dataset.statut;
        if (de === vers) return;
        if (!autorisee(de, vers)) {
            window.mgp.notifier('Transition non autorisée depuis ce statut.', 'erreur');
            return;
        }
        const origine = carte.parentElement;
        colonne.querySelector('.kanban__liste').prepend(carte);
        carte.dataset.statut = vers;
        compter();
        try {
            const r = await window.mgp.requete(carte.dataset.url, { methode: 'PATCH', donnees: { statut: vers } });
            window.mgp.notifier(`${carte.querySelector('.code').textContent} : ${r.libelle}`);
        } catch (e) {
            origine.prepend(carte);
            carte.dataset.statut = de;
            compter();
            window.mgp.notifier(e.message, 'erreur');
        }
    }

    tableau.addEventListener('dragstart', (e) => {
        const carte = e.target.closest('.kanban__carte');
        if (!carte) return;
        carteEnCours = carte;
        carte.classList.add('en-deplacement');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', carte.dataset.id);
        tableau.querySelectorAll('.kanban__colonne').forEach((c) => {
            if (c.dataset.statut === carte.dataset.statut) return;
            c.classList.add(autorisee(carte.dataset.statut, c.dataset.statut) ? 'cible-ok' : 'cible-interdite');
        });
    });
    tableau.addEventListener('dragend', () => {
        carteEnCours?.classList.remove('en-deplacement');
        carteEnCours = null;
        tableau.querySelectorAll('.kanban__colonne').forEach((c) => c.classList.remove('cible-ok', 'cible-interdite'));
    });
    tableau.addEventListener('dragover', (e) => {
        const colonne = e.target.closest('.kanban__colonne');
        if (colonne && carteEnCours && autorisee(carteEnCours.dataset.statut, colonne.dataset.statut)) e.preventDefault();
    });
    tableau.addEventListener('drop', (e) => {
        e.preventDefault();
        const colonne = e.target.closest('.kanban__colonne');
        if (colonne && carteEnCours) deplacer(carteEnCours, colonne);
    });

    // Alternative clavier : menu « Déplacer vers » sur chaque carte.
    tableau.addEventListener('click', (e) => {
        const option = e.target.closest('[data-deplacer-vers]');
        if (!option) return;
        e.preventDefault();
        const carte = option.closest('.kanban__carte');
        const colonne = tableau.querySelector(`.kanban__colonne[data-statut="${option.dataset.deplacerVers}"]`);
        if (carte && colonne) deplacer(carte, colonne);
    });
    tableau.addEventListener('show.bs.dropdown', (e) => {
        const carte = e.target.closest('.kanban__carte');
        carte?.querySelectorAll('[data-deplacer-vers]').forEach((o) => {
            const ok = autorisee(carte.dataset.statut, o.dataset.deplacerVers);
            o.classList.toggle('disabled', !ok);
            o.setAttribute('aria-disabled', ok ? 'false' : 'true');
            o.closest('li').hidden = o.dataset.deplacerVers === carte.dataset.statut;
        });
    });
}
