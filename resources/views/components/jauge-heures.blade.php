@props(['prevues', 'realisees'])
@php
    $ratio = $prevues > 0 ? $realisees / $prevues : null;
    $classe = $ratio === null ? '' : ($ratio > 1 ? 'jauge--rouge' : ($ratio >= 0.9 ? 'jauge--orange' : ''));
@endphp
<div class="d-flex align-items-center gap-2" title="{{ number_format($realisees, 1, ',', ' ') }} h réalisées / {{ number_format($prevues, 1, ',', ' ') }} h prévues">
    <div class="jauge flex-grow-1 {{ $classe }}" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $ratio === null ? 0 : min(100, (int) round($ratio * 100)) }}" aria-label="Heures consommées">
        <div class="jauge__barre" style="width: {{ $ratio === null ? 0 : min(100, round($ratio * 100)) }}%"></div>
    </div>
    <span class="small num text-muted" style="min-width:3.2rem;text-align:right">{{ $ratio === null ? '—' : round($ratio * 100).' %' }}</span>
</div>
