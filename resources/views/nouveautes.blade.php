@extends('layouts.app', ['titre' => 'Nouveautés'])

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Version {{ $version }}@if ($dateVersion) · {{ \Illuminate\Support\Carbon::parse($dateVersion)->translatedFormat('j F Y') }}@endif</div>
        <h1>Nouveautés</h1>
        <p class="page-entete__intro">Ce qui arrive avec chaque version de MG Planner, et ce qui change par rapport à l'ancienne application.</p>
    </div>
    <div class="page-entete__actions">
        <a href="{{ route('aide') }}" class="btn btn-light"><i class="bi bi-life-preserver" aria-hidden="true"></i>Aide</a>
    </div>
</div>

<section class="carte mb-3" aria-labelledby="t-comparatif">
    <div class="carte__entete"><div><h2 id="t-comparatif">Ce qui change par rapport à l'ancienne version</h2><p class="sous-titre">Avant : l'ancienne application de planification. Maintenant : MG Planner.</p></div></div>
    <div class="table-responsive">
        <table class="table table-mg comparatif mb-0">
            <caption class="visually-hidden">Comparatif entre l'ancienne application et MG Planner</caption>
            <thead><tr><th scope="col" style="width:16%">Sujet</th><th scope="col" style="width:38%">Avant</th><th scope="col">Maintenant</th></tr></thead>
            <tbody>
                @foreach ($comparatif as $l)
                    <tr>
                        <th scope="row"><i class="bi {{ $l['icone'] }} text-accent me-1" aria-hidden="true"></i>{{ $l['theme'] }}</th>
                        <td class="avant">{{ $l['avant'] }}</td>
                        <td class="maintenant">{{ $l['maintenant'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="carte" aria-labelledby="t-journal">
    <div class="carte__entete"><h2 id="t-journal">Journal des versions</h2></div>
    <div class="carte__corps changelog">
        @if ($changelog)
            {!! $changelog !!}
        @else
            <x-etat-vide titre="Journal indisponible" icone="bi-journal" texte="Le fichier CHANGELOG.md est introuvable sur ce serveur." />
        @endif
    </div>
</section>
@endsection
