@extends('layouts.app')
@section('title', 'Histórico de adoções | Pet Donation')
@section('content')
<section class="container page-section {{ $isPrint ? 'pd-print-mode-page' : '' }}">
    <h1 class="section-title">Histórico de adoções</h1>
    <p class="text-muted">Adoções confirmadas, solicitações recusadas e cancelamentos.</p>
    @unless($isPrint)
    @include('admin.adoption-filters', ['history' => true])
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><p class="text-muted mb-0">{{ $totalAdocoes }} registro(s) encontrado(s).</p><a class="btn btn-sm btn-outline-primary no-print" target="_blank" rel="noopener" href="{{ route('admin.historico', array_merge(request()->except(['page', 'imprimir']), ['imprimir' => 1])) }}">Imprimir relatório</a></div>
    <div class="table-responsive bg-white rounded-4 shadow-sm p-3 mt-4">
        <table class="table align-middle"><thead><tr><th>Pet</th><th>Adotante</th><th>Resultado</th><th>Prazo de retirada</th><th>Finalização</th><th>Observação</th></tr></thead><tbody>
        @forelse($adocoes as $adocao)
            @php($photo = $adocao->pet->photos->first())
            <tr><td><div class="d-flex align-items-center gap-3">
                <a href="{{ route('pets.show', $adocao->pet) }}" class="adoption-pet-thumbnail" aria-label="Ver detalhes de {{ $adocao->pet->name }}">
                    @if($photo)<img src="{{ asset('storage/'.$photo->path) }}" alt="Foto de {{ $adocao->pet->name }}" class="adoption-history-photo" loading="lazy" width="72" height="64">
                    @else<span class="adoption-pet-placeholder adoption-history-photo"><small>Sem foto</small></span>@endif
                </a>
                <div>{{ $adocao->pet->name }}<br><small class="text-muted">{{ $adocao->pet->species }}</small></div>
            </div></td><td>{{ $adocao->user->name }}<br><small>{{ $adocao->user->email }}</small></td><td>{{ $adocao->statusLabel() }}</td>
                <td>@if($adocao->reservation_expires_at){{ $adocao->reservation_expires_at->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}@else — @endif</td>
                <td>{{ ($adocao->finalized_at ?? $adocao->updated_at)->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</td><td>{{ $adocao->admin_note ?: '—' }}</td></tr>
        @empty
            <tr><td colspan="6">Nenhum registro encontrado para os filtros selecionados.</td></tr>
        @endforelse
        </tbody></table>
    </div>
    @unless($isPrint)
        @include('layouts.pagination', ['items' => $adocoes])
    @endunless
    <div class="pd-list-summary mt-3" aria-label="Totais dos registros filtrados">
        <strong>Total de registros: {{ $totalAdocoes }}</strong>
        @foreach(\App\Models\Adoption::STATUS_LABELS as $status => $label)
            @if($adoptionStatusCounts[$status] > 0)<span>{{ $label }}: {{ $adoptionStatusCounts[$status] }}</span>@endif
        @endforeach
    </div>
    @endunless
    @if($isPrint)
    <section class="pd-print-report" aria-label="Relatório do histórico de adoções">
        @include('admin.print-report-header', ['reportTitle' => 'Relatório do histórico de adoções', 'reportFilters' => $reportFilters])
        <table><thead><tr><th>Animal</th><th>Adotante / solicitante</th><th>Data da solicitação</th><th>Encerramento</th><th>Situação final</th></tr></thead><tbody>
            @forelse($adocoes as $adocao)
                <tr><td>{{ $adocao->pet->name }}</td><td>{{ $adocao->user->name }}</td><td>{{ $adocao->created_at->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</td><td>{{ ($adocao->finalized_at ?? $adocao->updated_at)->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</td><td>{{ $adocao->statusLabel() }}</td></tr>
            @empty<tr><td colspan="5">Nenhum registro encontrado para os filtros selecionados.</td></tr>@endforelse
        </tbody></table>
        <footer class="pd-print-summary"><strong>Total de registros encontrados: {{ $totalAdocoes }}</strong><br>
            @foreach(\App\Models\Adoption::STATUS_LABELS as $status => $label)<span>{{ $label }}: {{ $adoptionStatusCounts[$status] }}</span>@endforeach
        </footer>
    </section>
    @push('scripts')<script>window.addEventListener('load', () => window.print());</script>@endpush
    @endif
</section>

@endsection



