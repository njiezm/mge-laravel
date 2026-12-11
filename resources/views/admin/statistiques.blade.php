@extends('layouts.app', ['titre' => 'Statistiques'])

@php
    $gStatuts = ['type' => 'doughnut', 'data' => ['labels' => $statuts->pluck('libelle'), 'datasets' => [['data' => $statuts->pluck('valeur'), 'backgroundColor' => $statuts->pluck('couleur'), 'borderWidth' => 0]]]];
    $gCharge = ['type' => 'bar', 'data' => ['labels' => $chargeMois->pluck('libelle'), 'datasets' => [
        ['label' => 'Heures prévues', 'data' => $chargeMois->pluck('charge'), 'backgroundColor' => '#5868ba', 'borderRadius' => 6],
        ['label' => 'Capacité', 'data' => $chargeMois->pluck('capacite'), 'backgroundColor' => 'rgba(241,143,1,.55)', 'borderRadius' => 6],
    ]]];
    $gPf = ['type' => 'bar', 'data' => ['labels' => $parPortefeuille->pluck('libelle'), 'datasets' => [
        ['label' => 'Prévues', 'data' => $parPortefeuille->map(fn ($p) => round((float) $p->prevues, 1)), 'backgroundColor' => '#2a3358', 'borderRadius' => 6],
        ['label' => 'Réalisées', 'data' => $parPortefeuille->map(fn ($p) => round((float) $p->realisees, 1)), 'backgroundColor' => '#5868ba', 'borderRadius' => 6],
    ]], 'options' => ['indexAxis' => 'y']];
    $gCollab = ['type' => 'bar', 'data' => ['labels' => $parCollaborateur->pluck('nom'), 'datasets' => [
        ['label' => 'Liasses envoyées', 'data' => $parCollaborateur->pluck('termines'), 'backgroundColor' => '#2e8b57', 'borderRadius' => 6],
        ['label' => 'Dossiers', 'data' => $parCollaborateur->pluck('total'), 'backgroundColor' => 'rgba(88,104,186,.35)', 'borderRadius' => 6],
    ]]];
    $gTemps = ['type' => 'line', 'data' => ['labels' => $tempsParSemaine->map(fn ($t) => \Illuminate\Support\Carbon::parse($t->semaine)->format('d/m')), 'datasets' => [
        ['label' => 'Heures saisies par semaine', 'data' => $tempsParSemaine->map(fn ($t) => round((float) $t->heures, 1)), 'borderColor' => '#f18f01', 'backgroundColor' => 'rgba(241,143,1,.15)', 'fill' => true, 'tension' => .3],
    ]]];
@endphp

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Administration</div>
        <h1>Statistiques de la campagne</h1>
        <p class="page-entete__intro">{{ $total }} dossiers · avancement {{ round($proj->avancement * 100) }} % · {{ heures($proj->heuresRealisees) }} réalisées sur {{ heures($proj->heuresPrevues) }} prévues.</p>
    </div>
    <div class="page-entete__actions"><a href="{{ route('admin.exports.index') }}" class="btn btn-light"><i class="bi bi-download" aria-hidden="true"></i>Exporter</a></div>
</div>
<div class="row g-3">
    <div class="col-lg-4"><section class="carte h-100"><div class="carte__entete"><h2>Dossiers par statut</h2></div><div class="carte__corps"><div class="anneau"><canvas role="img" aria-label="Dossiers par statut" data-graphique="{{ json_encode($gStatuts) }}"></canvas></div></div></section></div>
    <div class="col-lg-8"><section class="carte h-100"><div class="carte__entete"><h2>Charge prévue et capacité par mois</h2></div><div class="carte__corps" style="height:300px"><canvas role="img" aria-label="Charge et capacité par mois" data-graphique="{{ json_encode($gCharge) }}"></canvas></div></section></div>
    <div class="col-lg-6"><section class="carte h-100"><div class="carte__entete"><h2>Heures par portefeuille</h2></div><div class="carte__corps" style="height:300px"><canvas role="img" aria-label="Heures par portefeuille" data-graphique="{{ json_encode($gPf) }}"></canvas></div></section></div>
    <div class="col-lg-6"><section class="carte h-100"><div class="carte__entete"><h2>Avancement par collaborateur</h2></div><div class="carte__corps" style="height:300px"><canvas role="img" aria-label="Avancement par collaborateur" data-graphique="{{ json_encode($gCollab) }}"></canvas></div></section></div>
    <div class="col-12"><section class="carte"><div class="carte__entete"><h2>Temps réels saisis</h2></div><div class="carte__corps" style="height:260px"><canvas role="img" aria-label="Heures saisies par semaine" data-graphique="{{ json_encode($gTemps) }}"></canvas></div></section></div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/pages/graphiques.js')
@endpush
