<x-mail::message>
# {{ $export->nom }}

Veuillez trouver ci-joint l'export « {{ \App\Exports\ServiceExport::JEUX[$export->jeu] ?? $export->jeu }} » au format {{ strtoupper($export->format) }}, généré le {{ now()->format('d/m/Y à H:i') }}.

Ce message est envoyé automatiquement par MG Planner.

<x-mail::button :url="route('tableau-de-bord')">
Ouvrir MG Planner
</x-mail::button>
</x-mail::message>
