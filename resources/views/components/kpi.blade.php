@props(['libelle', 'valeur', 'icone' => 'bi-circle', 'couleur' => 'indigo', 'detail' => null, 'lien' => null])
<div {{ $attributes->merge(['class' => "kpi kpi--{$couleur}"]) }}>
    <div class="kpi__icone"><i class="bi {{ $icone }}" aria-hidden="true"></i></div>
    <div class="min-w-0">
        <div class="kpi__libelle">{{ $libelle }}</div>
        <div class="kpi__valeur">{{ $valeur }}</div>
        @if ($detail)<div class="kpi__detail">{{ $detail }}</div>@endif
        {{ $slot }}
    </div>
    @if ($lien)<a href="{{ $lien }}" class="stretched-link" aria-label="{{ $libelle }} : voir le détail"></a>@endif
</div>
