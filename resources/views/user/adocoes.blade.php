@extends('layouts.app')
@section('title', 'Minhas solicitações | Pet Donation')
@section('content')
<section class="container page-section">
    <h1 class="section-title">Minhas solicitações de adoção</h1>
    <p class="text-muted">Envie o pedido e aguarde a aprovação. Após aprovado, você terá 7 dias para retirar o pet na ONG, durante o horário de atendimento.</p>
    @include('user.adoption-filters')
    <p class="text-muted">{{ $adocoes->total() }} pedido(s) encontrado(s).</p>
    <div class="row g-3 mt-2">
    @forelse($adocoes as $adocao)
        <div class="col-12"><article class="request-card bg-white rounded-4 shadow-sm p-4">
            @php($photo = $adocao->pet->photos->first())
            <div class="d-flex align-items-center flex-wrap gap-3 mb-4">
                <a href="{{ route('pets.show', $adocao->pet) }}" class="adoption-pet-thumbnail" aria-label="Ver detalhes de {{ $adocao->pet->name }}">
                    @if($photo)<img src="{{ asset('storage/'.$photo->path) }}" alt="Foto de {{ $adocao->pet->name }}" class="adoption-pet-photo" loading="lazy">@else<span class="adoption-pet-placeholder">Sem foto</span>@endif
                </a>
                <div class="adoption-pet-info"><h2 class="h4 mb-1"><a href="{{ route('pets.show', $adocao->pet) }}">{{ $adocao->pet->name }}</a></h2><p class="small text-muted mb-0">{{ $adocao->pet->species }} · {{ $adocao->pet->size }} · {{ $adocao->pet->sex }}</p></div>
                <strong class="pet-tag">{{ $adocao->statusLabel() }}</strong>
            </div>
            @if(in_array($adocao->status, ['pending', 'reserved', 'approved'], true))
                <ol class="request-progress" aria-label="Etapas da sua adoção"><li class="is-done">Pedido enviado</li><li @class(['is-done' => in_array($adocao->status, ['reserved', 'approved'], true)])>Aprovação da ONG</li><li @class(['is-done' => $adocao->status === 'approved'])>Retirada e novo lar</li></ol>
            @endif
            <details class="request-notes mb-3"><summary>Ver minha mensagem</summary><p class="mt-2 mb-0">{{ $adocao->message }}</p></details>
            @if($adocao->status === 'reserved')
                <div class="alert alert-success"><strong>Sua solicitação foi aprovada!</strong> O pet está reservado para você. Compareça à ONG até <strong>{{ $adocao->reservation_expires_at?->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</strong> (horário de Brasília), durante o horário de atendimento, para conhecer e retirar o pet.<br><strong>Endereço:</strong> {{ $adocao->pickup_location }}<br>Sem a retirada dentro de 7 dias, a solicitação será cancelada automaticamente.</div>
            @elseif($adocao->status === 'pending')
                <div class="alert alert-info">Sua solicitação foi enviada e está em análise. O prazo de 7 dias começa somente após a aprovação do administrador.</div>
                @include('pets.location', ['pet' => $adocao->pet])
            @elseif($adocao->status === 'expired')
                <div class="alert alert-warning">O prazo de 7 dias terminou sem a retirada. Sua solicitação foi cancelada automaticamente. Você pode enviar um novo pedido se o pet estiver disponível.</div>
            @elseif($adocao->status === 'approved')
                <div class="alert alert-success">A retirada foi confirmada e a adoção foi concluída.</div>
            @elseif($adocao->status === 'cancelled' && str_contains((string) $adocao->admin_note, 'outra pessoa adotou este pet'))
                <div class="alert alert-info">Esta solicitação foi cancelada porque outra pessoa adotou este pet. Encontre outro companheiro entre os <a href="{{ route('pets.index') }}" class="alert-link">pets disponíveis para adoção</a>.</div>
            @endif
            @if($adocao->admin_note)<p>Observação da equipe: {{ $adocao->admin_note }}</p>@endif
            <small class="text-muted">Enviada em {{ $adocao->created_at->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</small>
            @if($adocao->isActive())
                <form method="POST" action="{{ route('user.adocoes.cancel', $adocao) }}" class="mt-3" onsubmit="return confirm('Deseja desistir desta solicitação?')">@csrf @method('PATCH')<button class="btn btn-outline-danger">Desistir da solicitação</button></form>
            @endif
        </article></div>
    @empty
        <div class="col-12"><div class="alert alert-info">Nenhuma solicitação encontrada para os filtros selecionados.</div></div>
    @endforelse
    </div>
@include('layouts.pagination', ['items' => $adocoes])
</section>

@endsection


