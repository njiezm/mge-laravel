// MG Planner — script commun à toutes les pages
import * as bootstrap from 'bootstrap';
import '@fontsource/manrope/400.css';
import '@fontsource/manrope/500.css';
import '@fontsource/manrope/600.css';
import '@fontsource/manrope/700.css';
import '@fontsource/manrope/800.css';
import '@fontsource/fraunces/600.css';
import '@fontsource/fraunces/700.css';

window.bootstrap = bootstrap;

const html = document.documentElement;
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * Requête JSON avec jeton CSRF. Lève une erreur avec le message du serveur.
 */
export async function requete(url, { methode = 'GET', donnees = null } = {}) {
    const reponse = await fetch(url, {
        method: methode,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: donnees ? JSON.stringify(donnees) : null,
    });
    const json = await reponse.json().catch(() => ({}));
    if (!reponse.ok) {
        const erreurs = json.errors ? Object.values(json.errors).flat().join(' ') : null;
        throw new Error(erreurs || json.message || `Erreur ${reponse.status}`);
    }
    return json;
}

/** Petit message éphémère (toast Bootstrap). */
export function notifier(message, type = 'succes') {
    let zone = document.getElementById('zone-toasts');
    if (!zone) {
        zone = document.createElement('div');
        zone.id = 'zone-toasts';
        zone.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        zone.setAttribute('aria-live', 'polite');
        document.body.appendChild(zone);
    }
    const el = document.createElement('div');
    el.className = `toast align-items-center border-0 text-bg-${type === 'erreur' ? 'danger' : 'dark'}`;
    el.setAttribute('role', type === 'erreur' ? 'alert' : 'status');
    el.innerHTML = `<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button></div>`;
    el.querySelector('.toast-body').textContent = message;
    zone.appendChild(el);
    const toast = new bootstrap.Toast(el, { delay: 4000 });
    el.addEventListener('hidden.bs.toast', () => el.remove());
    toast.show();
}

window.mgp = { requete, notifier };

// ── Thème clair / sombre ────────────────────────────────────────────────
function appliquerTheme(sombre) {
    html.setAttribute('data-bs-theme', sombre ? 'dark' : 'light');
    document.querySelectorAll('[data-action="theme"] i').forEach((i) => {
        i.className = sombre ? 'bi bi-sun' : 'bi bi-moon-stars';
    });
    document.dispatchEvent(new CustomEvent('mgp:theme', { detail: { sombre } }));
}
appliquerTheme(html.getAttribute('data-bs-theme') === 'dark');
document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-action="theme"]')) return;
    const sombre = html.getAttribute('data-bs-theme') !== 'dark';
    try { localStorage.setItem('mgp-theme', sombre ? 'sombre' : 'clair'); } catch (_) { /* stockage indisponible */ }
    appliquerTheme(sombre);
});

// ── Sidebar repliable (bureau) / tiroir (mobile) ────────────────────────
document.addEventListener('click', (e) => {
    const bouton = e.target.closest('[data-action="sidebar"]');
    if (bouton) {
        if (window.matchMedia('(max-width: 991.98px)').matches) {
            html.classList.toggle('sidebar-ouverte');
            bouton.setAttribute('aria-expanded', html.classList.contains('sidebar-ouverte'));
        } else {
            html.classList.toggle('sidebar-repliee');
            try { localStorage.setItem('mgp-sidebar', html.classList.contains('sidebar-repliee') ? 'repliee' : 'ouverte'); } catch (_) { /* */ }
        }
        return;
    }
    if (e.target.closest('.voile-sidebar')) html.classList.remove('sidebar-ouverte');
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') html.classList.remove('sidebar-ouverte');
});

// ── Confirmation des actions sensibles ──────────────────────────────────
document.addEventListener('submit', (e) => {
    const message = e.target.getAttribute('data-confirmer');
    if (message && !window.confirm(message)) { e.preventDefault(); return; }
    // Traitements longs (import) : empêche le double envoi et montre que ça travaille.
    const bouton = e.target.querySelector('[data-desactiver-envoi]');
    if (bouton) {
        setTimeout(() => { bouton.disabled = true; }, 0);
        bouton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Traitement en cours…';
    }
});

// ── Infobulles ──────────────────────────────────────────────────────────
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

// ── Sélecteurs qui soumettent automatiquement leur formulaire ───────────
// ── Lignes cliquables : toute la ligne ouvre la fiche (sauf clic sur un lien, bouton ou champ) ──
document.addEventListener('click', (e) => {
    const ligne = e.target.closest('tr[data-href]');
    if (!ligne || e.target.closest('a, button, input, select, textarea, label')) return;
    if (window.getSelection && String(window.getSelection()).length > 0) return; // l'utilisateur sélectionne du texte
    if (e.ctrlKey || e.metaKey || e.button === 1) window.open(ligne.dataset.href, '_blank');
    else window.location.href = ligne.dataset.href;
});

document.querySelectorAll('[data-soumettre-auto]').forEach((el) => {
    el.addEventListener('change', () => el.form?.requestSubmit());
});

// ── Application installable (PWA) ───────────────────────────────────────
// Le service worker exige HTTPS (ou localhost) : sur http://mg-planner.test, le site marche sans lui.
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => { /* le site reste utilisable sans */ });
    });
}
// « Installer l'application » n'apparaît dans le menu du profil que si le navigateur le propose (Chrome, Edge, Android).
let invitationInstallation = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    invitationInstallation = e;
    document.querySelectorAll('[data-installer]').forEach((el) => { el.hidden = false; });
});
window.addEventListener('appinstalled', () => {
    invitationInstallation = null;
    document.querySelectorAll('[data-installer]').forEach((el) => { el.hidden = true; });
    notifier('MG Planner est installé sur cet appareil.');
});
document.addEventListener('click', async (e) => {
    if (!e.target.closest('[data-action="installer"]') || !invitationInstallation) return;
    invitationInstallation.prompt();
    await invitationInstallation.userChoice.catch(() => null);
    invitationInstallation = null;
    document.querySelectorAll('[data-installer]').forEach((el) => { el.hidden = true; });
});

// ── Visite guidée (première connexion ou « Revoir la visite ») ──────────
import './visite.js';
