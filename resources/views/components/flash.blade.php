@if (session('succes'))
    <div class="alert alert-success d-flex gap-2 align-items-start" role="status"><i class="bi bi-check-circle" aria-hidden="true"></i><div>{{ session('succes') }}</div></div>
@endif
@if (session('statut'))
    <div class="alert alert-info d-flex gap-2 align-items-start" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i><div>{{ session('statut') }}</div></div>
@endif
@if (session('erreur'))
    <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><div>{{ session('erreur') }}</div></div>
@endif
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>Merci de vérifier :</div>
        <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
