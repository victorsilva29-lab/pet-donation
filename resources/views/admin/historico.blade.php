@extends('layouts.app')
@section('title', 'Histórico de adoções | Pet Donation')
@section('content')
<section class="container page-section">
    <h1 class="section-title">Histórico de adoções</h1>
    <p class="text-muted">Adoções confirmadas, solicitações recusadas e cancelamentos.</p>
    @include('admin.adoption-filters', ['history' => true])
    <p class="text-muted">{{ $adocoes->total() }} registro(s) encontrado(s).</p>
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
@include('layouts.pagination', ['items' => $adocoes])
</section>

@endsection



