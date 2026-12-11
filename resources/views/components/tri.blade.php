@props(['colonne', 'tri', 'sens', 'libelle', 'classe' => ''])
@php
    $actif = $tri === $colonne;
    $nouveauSens = $actif && $sens === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['tri' => $colonne, 'sens' => $nouveauSens, 'page' => null]);
@endphp
<th scope="col" class="{{ $classe }} {{ $actif ? 'trie' : '' }}" @if($actif) aria-sort="{{ $sens === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ $url }}">{{ $libelle }}<i class="bi {{ $actif ? ($sens === 'asc' ? 'bi-caret-up-fill' : 'bi-caret-down-fill') : 'bi-chevron-expand' }}" aria-hidden="true"></i></a>
</th>
