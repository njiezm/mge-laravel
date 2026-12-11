@props(['titre', 'icone' => 'bi-inbox', 'texte' => null])
<div class="etat-vide">
    <div class="etat-vide__icone"><i class="bi {{ $icone }}" aria-hidden="true"></i></div>
    <h3>{{ $titre }}</h3>
    @if ($texte)<p>{{ $texte }}</p>@endif
    {{ $slot }}
</div>
