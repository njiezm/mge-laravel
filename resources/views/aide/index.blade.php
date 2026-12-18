@extends('layouts.app', ['titre' => 'Aide'])

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Aide et tutoriel</div>
        <h1>Prendre en main MG Planner</h1>
        <p class="page-entete__intro">Un guide par rôle, les gestes du quotidien pas à pas et les réponses aux questions fréquentes.</p>
    </div>
    <div class="page-entete__actions">
        <a href="{{ route('tableau-de-bord', ['visite' => 1]) }}" class="btn btn-light"><i class="bi bi-signpost-split" aria-hidden="true"></i>Revoir la visite</a>
        <a href="{{ route('aide.pdf') }}" class="btn btn-primary"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>Guide PDF</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        {{-- Guides par rôle --}}
        <section class="carte mb-3" aria-labelledby="t-guides">
            <div class="carte__entete"><div><h2 id="t-guides">Guide par rôle</h2><p class="sous-titre">Votre rôle est ouvert par défaut ; les autres restent consultables.</p></div></div>
            <div class="carte__corps">
                <ul class="nav aide-onglets mb-3" role="tablist">
                    @foreach ($guides as $cle => $g)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $cle === $roleActif ? 'active' : '' }}" id="onglet-{{ $cle }}" data-bs-toggle="pill" data-bs-target="#guide-{{ $cle }}" type="button" role="tab" aria-controls="guide-{{ $cle }}" aria-selected="{{ $cle === $roleActif ? 'true' : 'false' }}">
                                <i class="bi {{ $g['icone'] }} me-1" aria-hidden="true"></i>{{ $g['titre'] }}
                            </button>
                        </li>
                    @endforeach
                </ul>
                <div class="tab-content">
                    @foreach ($guides as $cle => $g)
                        <div class="tab-pane fade {{ $cle === $roleActif ? 'show active' : '' }}" id="guide-{{ $cle }}" role="tabpanel" aria-labelledby="onglet-{{ $cle }}" tabindex="0">
                            <p class="fw-semibold">{{ $g['intro'] }}</p>
                            <ul class="mb-0">
                                @foreach ($g['points'] as $p)<li class="mb-1">{{ $p }}</li>@endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Gestes clés --}}
        <section class="carte mb-3" aria-labelledby="t-gestes">
            <div class="carte__entete"><div><h2 id="t-gestes">Gestes clés</h2><p class="sous-titre">Pas à pas, pour les actions de tous les jours.</p></div></div>
            <div class="carte__corps">
                <div class="accordion" id="accordeon-gestes">
                    @foreach ($gestes as $i => $g)
                        <div class="accordion-item aide-geste" id="geste-{{ $g['id'] }}">
                            <h3 class="accordion-header">
                                <button class="accordion-button {{ $i === 0 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#c-{{ $g['id'] }}" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}" aria-controls="c-{{ $g['id'] }}">
                                    <i class="bi {{ $g['icone'] }} me-2 text-accent" aria-hidden="true"></i>{{ $g['titre'] }}
                                </button>
                            </h3>
                            <div id="c-{{ $g['id'] }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#accordeon-gestes">
                                <div class="accordion-body"><ol>@foreach ($g['etapes'] as $e)<li>{{ $e }}</li>@endforeach</ol></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- FAQ --}}
        <section class="carte" aria-labelledby="t-faq" id="faq">
            <div class="carte__entete"><h2 id="t-faq">Questions fréquentes</h2></div>
            <div class="carte__corps">
                @foreach ($faq as $item)
                    <details class="mb-2">
                        <summary class="fw-semibold">{{ $item['q'] }}</summary>
                        <p class="mt-2 mb-3 text-muted">{{ $item['r'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="carte mb-3" aria-labelledby="t-sommaire">
            <div class="carte__entete"><h2 id="t-sommaire">Aller directement à</h2></div>
            <div class="carte__corps aide-sommaire">
                @foreach ($gestes as $g)
                    <a href="#geste-{{ $g['id'] }}"><i class="bi {{ $g['icone'] }} text-accent" aria-hidden="true"></i>{{ $g['titre'] }}</a>
                @endforeach
                <a href="#faq"><i class="bi bi-question-circle text-accent" aria-hidden="true"></i>Questions fréquentes</a>
            </div>
        </section>
        @if (auth()->user()->estEncadrement())
            <section class="carte mb-3" aria-labelledby="t-aide-ia">
                <div class="carte__entete"><h2 id="t-aide-ia"><i class="bi bi-robot text-accent me-1" aria-hidden="true"></i>L'IA en bref</h2></div>
                <div class="carte__corps small">
                    <p class="mb-2"><strong>MG Planner calcule, Claude explique.</strong> Les règles (jours ouvrés, fériés de la Martinique, capacité, échéances) restent la référence ; l'IA résume, classe et propose.</p>
                    <ul class="mb-3 ps-3">
                        <li>Synthèse de campagne et question libre sur le tableau de bord.</li>
                        <li>Suggestions de réaffectation expliquées dans la fiche dossier.</li>
                        <li>Codes seulement : jamais le nom des personnes.</li>
                    </ul>
                    <a href="#geste-assistant-ia" class="btn btn-light w-100"><i class="bi bi-signpost" aria-hidden="true"></i>Utiliser l'assistant IA</a>
                </div>
            </section>
        @endif
        <section class="carte" aria-labelledby="t-version">
            <div class="carte__entete"><h2 id="t-version">Version {{ config('mgp.version') }}</h2></div>
            <div class="carte__corps">
                <p class="mb-3">Ce qui a changé, et ce qui est différent de l'ancienne application.</p>
                <a href="{{ route('nouveautes') }}" class="btn btn-light w-100"><i class="bi bi-megaphone" aria-hidden="true"></i>Voir les nouveautés</a>
            </div>
        </section>
    </div>
</div>
@endsection
