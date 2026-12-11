<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $d['titre'] }}</title>
<style>
    @page { margin: 22mm 12mm 16mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1b2140; }
    header { position: fixed; top: -16mm; left: 0; right: 0; border-bottom: 2px solid #f18f01; padding-bottom: 4px; }
    header .titre { font-size: 14px; font-weight: bold; color: #2a3358; }
    header .meta { float: right; color: #5d6483; font-size: 8px; margin-top: 4px; }
    footer { position: fixed; bottom: -10mm; left: 0; right: 0; color: #5d6483; font-size: 7.5px; text-align: center; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #2a3358; color: #fff; text-align: left; padding: 4px 5px; font-size: 7.5px; text-transform: uppercase; }
    td { padding: 3.5px 5px; border-bottom: 1px solid #e3e6f0; vertical-align: top; }
    tr:nth-child(even) td { background: #f4f6fb; }
</style>
</head>
<body>
<header><span class="meta">{{ $cabinet }} · {{ now()->format('d/m/Y H:i') }} · {{ count($d['lignes']) }} ligne(s)</span><span class="titre">MG Planner — {{ $d['titre'] }}</span></header>
<footer>MG Planner · document interne et confidentiel</footer>
<table>
    <thead><tr>@foreach ($d['entetes'] as $e)<th>{{ $e }}</th>@endforeach</tr></thead>
    <tbody>
        @forelse ($d['lignes'] as $l)
            <tr>@foreach ($l as $v)<td>{{ is_float($v) ? number_format($v, 1, ',', ' ') : $v }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($d['entetes']) }}">Aucune donnée.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
