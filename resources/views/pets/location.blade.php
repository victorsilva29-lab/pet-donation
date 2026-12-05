<div class="bg-light rounded-4 p-3 my-3">
    <h2 class="h6">Localização da ONG</h2>
    @if($organization->hasAddress())
        <p class="mb-0">{{ $organization->formattedAddress() ?: 'Localização compartilhada pela ONG.' }}</p>
        @if($organization->mapUrl())<a href="{{ $organization->mapUrl() }}" class="btn btn-outline-primary mt-2">Ver no mapa</a>@endif
    @else
        <p class="mb-0 text-muted">Localização ainda não informada no cadastro da ONG.</p>
    @endif
</div>
