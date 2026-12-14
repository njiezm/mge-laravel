<!DOCTYPE html>
{{-- Page servie par le service worker quand le réseau manque. Autonome : aucun fichier compilé, aucune donnée. --}}
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2a3358">
    <title>Hors ligne · MG Planner</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/images/brand/favicon-32.png">
    <style>
        :root { color-scheme: light dark; --fond: #f4f6fb; --carte: #fff; --texte: #1b2140; --doux: #5d6483; --accent: #5868ba; }
        @media (prefers-color-scheme: dark) { :root { --fond: #151a30; --carte: #1f2542; --texte: #e8eaf4; --doux: #a3a9c4; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px;
               background: var(--fond); color: var(--texte); font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { background: var(--carte); max-width: 420px; width: 100%; padding: 32px 28px; border-radius: 16px; text-align: center;
               box-shadow: 0 8px 30px rgba(27, 33, 64, .08); }
        img { border-radius: 14px; }
        h1 { font-size: 1.35rem; margin: 20px 0 8px; }
        p { color: var(--doux); margin: 0 0 24px; }
        button { font: inherit; font-weight: 600; border: 0; border-radius: 10px; padding: 12px 22px; cursor: pointer; background: var(--accent); color: #fff; }
        button:focus-visible { outline: 3px solid #f18f01; outline-offset: 2px; }
    </style>
</head>
<body>
<main>
    <img src="/images/pwa/icon-192.png" alt="" width="64" height="64">
    <h1>Vous êtes hors ligne</h1>
    <p>MG Planner a besoin du réseau pour afficher les dossiers. La page se recharge seule dès que la connexion revient.</p>
    <button type="button" id="reessayer">Réessayer</button>
</main>
<script>
    document.getElementById('reessayer').addEventListener('click', function () { location.reload(); });
    window.addEventListener('online', function () { location.reload(); });
</script>
</body>
</html>
