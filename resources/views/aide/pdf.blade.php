<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>MG Planner — Guide utilisateur</title>
<style>
    @page { margin: 22mm 16mm 18mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1b2140; line-height: 1.45; }
    header { position: fixed; top: -15mm; left: 0; right: 0; border-bottom: 2px solid #f18f01; padding-bottom: 4px; color: #5d6483; font-size: 8px; }
    header strong { color: #2a3358; font-size: 10px; }
    footer { position: fixed; bottom: -11mm; left: 0; right: 0; color: #5d6483; font-size: 7.5px; text-align: center; }
    h1 { font-size: 22px; color: #2a3358; margin: 0 0 4px; }
    h2 { font-size: 14px; color: #2a3358; border-bottom: 1px solid #e3e6f0; padding-bottom: 3px; margin: 18px 0 8px; }
    h3 { font-size: 11px; color: #4453a3; margin: 12px 0 4px; }
    .intro { color: #5d6483; font-size: 11px; margin-bottom: 10px; }
    .role { margin-bottom: 10px; }
    ul, ol { margin: 0 0 6px; padding-left: 16px; }
    li { margin-bottom: 2px; }
    .q { font-weight: bold; margin-top: 8px; }
    .saut { page-break-before: always; }
</style>
</head>
<body>
<header><strong>MG Planner</strong> · Guide utilisateur · version {{ $version }}</header>
<footer>MG Planner · MG Expertise · document interne</footer>

<h1>Guide utilisateur</h1>
<p class="intro">MG Planner est l'outil de planification des dossiers du cabinet : qui fait quoi, pour quand, et où en est la campagne.</p>

<h2>Guide par rôle</h2>
@foreach ($guides as $g)
    <div class="role">
        <h3>{{ $g['titre'] }}</h3>
        <p>{{ $g['intro'] }}</p>
        <ul>@foreach ($g['points'] as $p)<li>{{ $p }}</li>@endforeach</ul>
    </div>
@endforeach

<h2 class="saut">Gestes clés</h2>
@foreach ($gestes as $g)
    <h3>{{ $g['titre'] }}</h3>
    <ol>@foreach ($g['etapes'] as $e)<li>{{ $e }}</li>@endforeach</ol>
@endforeach

<h2>Questions fréquentes</h2>
@foreach ($faq as $item)
    <p class="q">{{ $item['q'] }}</p>
    <p>{{ $item['r'] }}</p>
@endforeach
</body>
</html>
