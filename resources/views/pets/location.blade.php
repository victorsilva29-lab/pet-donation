<div class="bg-light rounded-4 p-3 my-3">
    <h2 class="h6">Localização da ONG</h2>
    @if($pet->hasLocation())
        <p class="mb-0">{{ $pet->formattedAddress() }}<br>{{ $pet->city }}/{{ $pet->state }}</p>
    @else
        <p class="mb-0 text-muted">Localização ainda não informada no cadastro do pet.</p>
    @endif
</div>
