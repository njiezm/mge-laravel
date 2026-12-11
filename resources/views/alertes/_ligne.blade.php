@php $compact = $compact ?? false; @endphp
<li class="alerte-ligne">
    <div class="alerte-ligne__icone alerte-ligne__icone--{{ $a->niveau->value }}"><i class="bi {{ $a->niveau->icone() }}" aria-hidden="true"></i></div>
    <div class="flex-grow-1 min-w-0">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="alerte-ligne__titre">{{ $a->titre }}</span>
            <span class="visually-hidden">Niveau : {{ $a->niveau->libelle() }}</span>
            @if (! $a->ouverte)<span class="badge-statut badge-statut--gris badge-statut--sans-point">Levée</span>@endif
        </div>
        <p class="alerte-ligne__message">{{ $a->message }}</p>
        <div class="small text-muted mt-1">
            {{ $a->created_at?->diffForHumans() }}
            @if ($a->dossier) · <a href="{{ route('dossiers.show', $a->dossier_id) }}">{{ $a->dossier->code }}</a>@endif
            @if (! $compact && $a->user) · {{ $a->user->nom_complet }}@endif
            @if (! $a->ouverte && $a->leveePar) · levée par {{ $a->leveePar->nom_complet }}@endif
        </div>
    </div>
    @if ($a->ouverte)
        <form method="post" action="{{ route('alertes.lever', $a) }}" class="flex-shrink-0">
            @csrf @method('patch')
            <button class="btn btn-sm btn-light" title="Lever l'alerte"><i class="bi bi-check2" aria-hidden="true"></i><span class="{{ $compact ? 'visually-hidden' : '' }}">Lever</span></button>
        </form>
    @endif
</li>
