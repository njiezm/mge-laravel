@props(['statut'])
<span {{ $attributes->merge(['class' => 'badge-statut badge-statut--'.$statut->couleur()]) }}>{{ $statut->libelle() }}</span>
