/* MG Planner : service worker (application installable, page « hors ligne »). */
'use strict';

// Les pages contiennent les dossiers des clients du cabinet : elles ne sont JAMAIS gardées sur l'appareil.
// Seuls les fichiers de l'interface (styles, scripts, polices, images) et la page « hors ligne » le sont.

// À changer quand PRECHARGE change : l'ancien cache est alors effacé.
var VERSION = 'v1';
var CACHE = 'mgp-interface-' + VERSION;
var HORS_LIGNE = '/hors-ligne';
var MAX_FICHIERS = 120;

var PRECHARGE = [
    HORS_LIGNE,
    '/manifest.webmanifest',
    '/images/pwa/icon-192.png',
    '/images/brand/favicon-32.png'
];

// Fichiers compilés par Vite : leur nom contient une empreinte, ils ne changent jamais.
var FIGES = /^\/build\/assets\//;
// Autres fichiers de l'interface : servis du cache, mis à jour en arrière-plan.
var STATIQUES = /^\/(images\/|favicon\.ico$|manifest\.webmanifest$)/;

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(CACHE).then(function (cache) {
        return cache.addAll(PRECHARGE);
    }).then(function () {
        return self.skipWaiting();
    }));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (noms) {
        return Promise.all(noms.filter(function (nom) {
            return nom.indexOf('mgp-') === 0 && nom !== CACHE;
        }).map(function (nom) {
            return caches.delete(nom);
        }));
    }).then(function () {
        return self.clients.claim();
    }));
});

// Les builds successifs ajoutent des fichiers : on retire les plus anciens au-delà de MAX_FICHIERS.
function elaguer(cache) {
    return cache.keys().then(function (cles) {
        var enTrop = cles.length - MAX_FICHIERS;
        return Promise.all(cles.slice(0, Math.max(0, enTrop)).filter(function (requete) {
            return PRECHARGE.indexOf(new URL(requete.url).pathname) === -1;
        }).map(function (requete) {
            return cache.delete(requete);
        }));
    });
}

function garder(requete, reponse) {
    if (!reponse || !reponse.ok || reponse.type !== 'basic') return;
    var copie = reponse.clone();
    caches.open(CACHE).then(function (cache) {
        return cache.put(requete, copie).then(function () { return elaguer(cache); });
    });
}

self.addEventListener('fetch', function (event) {
    var requete = event.request;
    if (requete.method !== 'GET') return;
    var url = new URL(requete.url);
    if (url.origin !== self.location.origin) return;

    // Fichier compilé : le cache d'abord, le réseau s'il manque.
    if (FIGES.test(url.pathname)) {
        event.respondWith(caches.match(requete).then(function (enCache) {
            return enCache || fetch(requete).then(function (reponse) {
                garder(requete, reponse);
                return reponse;
            });
        }));
        return;
    }

    // Image, icône, manifeste : la version gardée tout de suite, rafraîchie en arrière-plan.
    if (STATIQUES.test(url.pathname)) {
        event.respondWith(caches.match(requete).then(function (enCache) {
            var reseau = fetch(requete).then(function (reponse) {
                garder(requete, reponse);
                return reponse;
            });
            if (enCache) {
                event.waitUntil(reseau.catch(function () {}));
                return enCache;
            }
            return reseau;
        }));
        return;
    }

    // Page : toujours le réseau ; sans réseau, la page « hors ligne ».
    if (requete.mode === 'navigate') {
        event.respondWith(fetch(requete).catch(function () {
            return caches.match(HORS_LIGNE);
        }));
    }
});
