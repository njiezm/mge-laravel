// MG Planner — visite guidée (script maison, sans dépendance)
// Les étapes viennent du serveur (App\Support\Aide::visite) dans <script id="visite-mgp" type="application/json">.
// Chaque étape : { cible: sélecteur CSS ou null, titre, texte }. Une cible absente ou masquée
// (menu replié sur mobile) donne une bulle centrée.

const MARGE = 8;

function cibleVisible(selecteur) {
    if (!selecteur) return null;
    const el = document.querySelector(selecteur);
    if (!el || el.getClientRects().length === 0) return null;
    const r = el.getBoundingClientRect();
    if (r.width === 0 || r.height === 0 || r.right <= 0 || r.left >= window.innerWidth) return null;
    return el;
}

function creer(tag, classe, attributs = {}) {
    const el = document.createElement(tag);
    if (classe) el.className = classe;
    Object.entries(attributs).forEach(([k, v]) => el.setAttribute(k, v));
    return el;
}

export function demarrerVisite({ etapes, urlVue }) {
    if (!Array.isArray(etapes) || etapes.length === 0) return;

    const precedentFocus = document.activeElement;
    const voile = creer('div', 'visite');
    const halo = creer('div', 'visite__halo', { 'aria-hidden': 'true' });
    const bulle = creer('div', 'visite__bulle', { role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'visite-titre', 'aria-describedby': 'visite-texte', tabindex: '-1' });
    bulle.innerHTML = `
        <div class="visite__progression"><span data-v="compteur"></span><span class="visite__points" aria-hidden="true"></span></div>
        <h2 class="visite__titre" id="visite-titre"></h2>
        <p class="visite__texte" id="visite-texte"></p>
        <div class="visite__actions">
            <button type="button" class="btn btn-link btn-sm px-0 visite__passer" data-v="passer">Passer la visite</button>
            <span class="ms-auto d-flex gap-2">
                <button type="button" class="btn btn-light btn-sm" data-v="precedent">Précédent</button>
                <button type="button" class="btn btn-primary btn-sm" data-v="suivant">Suivant</button>
            </span>
        </div>`;
    voile.append(halo, bulle);
    document.body.appendChild(voile);
    document.documentElement.classList.add('visite-active');

    const points = bulle.querySelector('.visite__points');
    etapes.forEach(() => points.appendChild(creer('i')));
    let index = 0;
    let cible = null;

    function placer() {
        const etape = etapes[index];
        cible = cibleVisible(etape.cible);
        const larg = bulle.offsetWidth;
        const haut = bulle.offsetHeight;
        const vw = window.innerWidth;
        const vh = window.innerHeight;

        if (!cible) {
            voile.classList.add('visite--centre');
            halo.style.cssText = 'display:none';
            bulle.style.left = `${Math.max(MARGE, (vw - larg) / 2)}px`;
            bulle.style.top = `${Math.max(MARGE, (vh - haut) / 2)}px`;
            return;
        }
        voile.classList.remove('visite--centre');
        const r = cible.getBoundingClientRect();
        halo.style.cssText = `display:block;left:${r.left - 6}px;top:${r.top - 6}px;width:${r.width + 12}px;height:${r.height + 12}px`;

        // Sous la cible si la place le permet, sinon au-dessus, sinon à droite (liens du menu).
        let top;
        let left = Math.min(Math.max(MARGE, r.left), vw - larg - MARGE);
        if (r.bottom + 14 + haut < vh) top = r.bottom + 14;
        else if (r.top - 14 - haut > 0) top = r.top - 14 - haut;
        else {
            top = Math.min(Math.max(MARGE, r.top), vh - haut - MARGE);
            left = r.right + 14 + larg < vw ? r.right + 14 : Math.max(MARGE, r.left - 14 - larg);
        }
        bulle.style.left = `${left}px`;
        bulle.style.top = `${Math.max(MARGE, top)}px`;
    }

    function afficher(i) {
        index = i;
        const etape = etapes[index];
        bulle.querySelector('#visite-titre').textContent = etape.titre;
        bulle.querySelector('#visite-texte').textContent = etape.texte;
        bulle.querySelector('[data-v="compteur"]').textContent = `Étape ${index + 1} sur ${etapes.length}`;
        points.querySelectorAll('i').forEach((p, k) => p.classList.toggle('actif', k === index));
        bulle.querySelector('[data-v="precedent"]').hidden = index === 0;
        bulle.querySelector('[data-v="suivant"]').textContent = index === etapes.length - 1 ? 'Terminer' : 'Suivant';

        const el = cibleVisible(etape.cible);
        if (el) {
            const r = el.getBoundingClientRect();
            if (r.top < 70 || r.bottom > window.innerHeight - 40) {
                el.scrollIntoView({ block: 'center', behavior: 'instant' });
            }
        }
        requestAnimationFrame(placer);
        bulle.focus({ preventScroll: true });
    }

    function terminer() {
        window.removeEventListener('resize', placer);
        window.removeEventListener('scroll', placer, true);
        document.removeEventListener('keydown', clavier, true);
        voile.remove();
        document.documentElement.classList.remove('visite-active');
        if (precedentFocus && precedentFocus.focus) precedentFocus.focus({ preventScroll: true });
        // Retire ?visite=1 de l'adresse pour ne pas relancer la visite au rechargement.
        const url = new URL(window.location.href);
        if (url.searchParams.has('visite')) {
            url.searchParams.delete('visite');
            url.searchParams.delete('etape');
            window.history.replaceState({}, '', url);
        }
        if (urlVue && window.mgp) window.mgp.requete(urlVue, { methode: 'POST' }).catch(() => {});
    }

    function clavier(e) {
        if (e.key === 'Escape') { e.preventDefault(); terminer(); return; }
        if (e.key === 'ArrowRight' && index < etapes.length - 1) { e.preventDefault(); afficher(index + 1); return; }
        if (e.key === 'ArrowLeft' && index > 0) { e.preventDefault(); afficher(index - 1); return; }
        if (e.key === 'Tab') {
            // Garde le focus dans la bulle.
            const focusables = [...bulle.querySelectorAll('button:not([hidden])')];
            const premier = focusables[0];
            const dernier = focusables[focusables.length - 1];
            if (e.shiftKey && (document.activeElement === premier || document.activeElement === bulle)) { e.preventDefault(); dernier.focus(); }
            else if (!e.shiftKey && document.activeElement === dernier) { e.preventDefault(); premier.focus(); }
        }
    }

    bulle.addEventListener('click', (e) => {
        const action = e.target.closest('[data-v]')?.dataset.v;
        if (action === 'passer') terminer();
        if (action === 'precedent' && index > 0) afficher(index - 1);
        if (action === 'suivant') {
            if (index < etapes.length - 1) afficher(index + 1);
            else terminer();
        }
    });
    window.addEventListener('resize', placer);
    window.addEventListener('scroll', placer, true);
    document.addEventListener('keydown', clavier, true);

    // ?etape=N (1 à n) : reprend la visite à une étape donnée (lien depuis l'aide).
    const depart = parseInt(new URLSearchParams(window.location.search).get('etape') || '1', 10);
    afficher(Number.isFinite(depart) ? Math.min(Math.max(depart, 1), etapes.length) - 1 : 0);
}

const source = document.getElementById('visite-mgp');
if (source) {
    try {
        demarrerVisite(JSON.parse(source.textContent));
    } catch (_) { /* contenu invalide : pas de visite */ }
}
