<header class="pd-print-header">
    <img src="{{ asset('images/pet-donation-logo.png') }}" alt="Pet Donation">
    <div><h1>Pet Donation</h1><h2>{{ $reportTitle }}</h2></div>
    <div class="pd-print-meta">Emitido em<br>{{ now()->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }} (Brasília)</div>
</header>
@if(count($reportFilters))
    <p class="pd-print-filters"><strong>Filtros aplicados:</strong> @foreach($reportFilters as $label => $value){{ $label }}: {{ $value }}{{ !$loop->last ? ' · ' : '' }}@endforeach</p>
@endif
<div class="pd-print-actions no-print">
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Imprimir novamente</button>
    <a class="btn btn-outline-primary btn-sm" href="{{ route(request()->route()->getName(), request()->except(['page', 'imprimir'])) }}">Voltar para listagem</a>
</div>
