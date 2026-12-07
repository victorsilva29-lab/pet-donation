@extends('layouts.app')
@section('title', 'Solicitações de adoção | Pet Donation')
@section('body-class', 'admin-workspace-page')
@section('content')
<section class="container page-section pd-workspace {{ $isPrint ? 'pd-print-mode-page' : '' }}">
    <h1 class="section-title">Solicitações de <em>adoção</em></h1>
    <p class="text-muted">Aprove o pedido para reservar o pet por 7 dias. Confirme a retirada quando o adotante comparecer à ONG. Reservas vencidas são canceladas automaticamente.</p>
    @unless($isPrint)
    @include('admin.adoption-filters', ['history' => false])
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><p class="text-muted mb-0">{{ $totalAdocoes }} solicitação(ões) encontrada(s).</p><a class="btn btn-sm btn-outline-primary no-print" target="_blank" rel="noopener" href="{{ route('admin.adocoes', array_merge(request()->except(['page', 'imprimir']), ['imprimir' => 1])) }}">Imprimir relatório</a></div>
<div class="pd-review-layout"><div class="pd-review-list">
    @forelse($adocoes as $adocao)
        <article class="bg-white rounded-4 shadow-sm p-4 mt-3 request-card">
            @php($photo = $adocao->pet->photos->first())
            <div class="d-flex justify-content-between flex-wrap gap-3 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-3 flex-grow-1">
                    <a href="{{ route('pets.show', $adocao->pet) }}" class="adoption-pet-thumbnail" aria-label="Ver detalhes de {{ $adocao->pet->name }}">
                        @if($photo)
                            <img src="{{ asset('storage/'.$photo->path) }}" alt="Foto de {{ $adocao->pet->name }}" class="adoption-pet-photo" loading="lazy" width="120" height="110">
                        @else
                            <span class="adoption-pet-placeholder"><small>Sem foto</small></span>
                        @endif
                    </a>
                    <div class="adoption-pet-info">
                        <h2 class="h4 mb-1"><a href="{{ route('pets.show', $adocao->pet) }}" class="text-primary">{{ $adocao->pet->name }}</a></h2>
                        <p class="text-muted small mb-2">{{ $adocao->pet->species }} · {{ $adocao->pet->size }} · {{ $adocao->pet->age }}</p>
                        <p class="mb-0"><strong>Adotante:</strong> {{ $adocao->user->name }}</p>
                    </div>
                </div>
                <strong class="badge bg-light text-primary border rounded-pill px-3 py-2 align-self-start">{{ $adocao->statusLabel() }}</strong>
            </div>
            <details class="request-notes mb-3"><summary>Mensagem do interessado</summary><p class="mt-2 mb-0">{{ $adocao->message }}</p></details>
            <p class="small text-muted">{{ $adocao->user->email }} · Enviada em {{ $adocao->created_at->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</p>
            @if($adocao->reservation_expires_at)
                <div class="pickup-deadline alert {{ $adocao->status === 'reserved' ? 'alert-success' : 'alert-secondary' }}"><strong>Prazo para retirada:</strong> {{ $adocao->reservation_expires_at->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }} (Brasília).<br><strong>Local de retirada:</strong> {{ $adocao->pickup_location }}</div>
            @else
                @include('pets.location', ['organization' => $organization])
            @endif
            @if($adocao->admin_note)<details class="request-notes mb-3"><summary>Observações da equipe</summary><p class="mt-2 mb-0">{{ $adocao->admin_note }}</p></details>@endif
            @if($adocao->isActive() && $adocao->user->role !== 'user')
                <div class="alert alert-warning">Esta solicitação pertence a uma conta administrativa e não pode ser aprovada. Recuse ou registre a desistência.</div>
            @endif
            @if($adocao->status === 'pending' && $adocao->user->role === 'user')
                @if($adocao->pet->status === 'available')
                    @if($organization->hasAddress())
                    <form method="POST" action="{{ route('admin.adocoes.update', $adocao) }}" class="border rounded-3 p-3 mt-3">@csrf @method('PATCH')
                        <input type="hidden" name="status" value="reserved">
                        <h3 class="h6">Aprovar e reservar por 7 dias</h3>
                        <p class="small text-muted mb-2">O local de retirada será o endereço cadastrado para a ONG, exibido acima.</p>
                        <label for="approval-note-{{ $adocao->id }}" class="form-label mt-2">Orientações e horário de atendimento (opcional)</label><input id="approval-note-{{ $adocao->id }}" name="admin_note" class="form-control" maxlength="1000" value="{{ $adocao->admin_note }}">
                        <button class="btn btn-primary mt-3">Aprovar solicitação — reservar por 7 dias</button>
                    </form>
                    @else
                        <div class="alert alert-warning mt-3">Complete o endereço ou o link do mapa no cadastro da ONG para liberar a aprovação. <a href="{{ route('admin.organization.edit') }}" class="alert-link">Completar cadastro da ONG</a></div>
                    @endif
                @else
                    <p class="text-muted">Este pet está {{ strtolower($adocao->pet->statusLabel()) }}. A aprovação ficará disponível quando ele estiver livre.</p>
                @endif
            @endif
            @if($adocao->status === 'reserved' && $adocao->user->role === 'user')
                <form method="POST" action="{{ route('admin.adocoes.update', $adocao) }}" class="border rounded-3 p-3 mt-3">@csrf @method('PATCH')
                    <input type="hidden" name="status" value="approved">
                    <h3 class="h6">Confirmar retirada</h3>
                    <div class="form-check"><input id="terms-{{ $adocao->id }}" class="form-check-input" type="checkbox" name="terms_signed" value="1" required><label for="terms-{{ $adocao->id }}" class="form-check-label">O termo de adoção foi assinado.</label></div>
                    <div class="form-check"><input id="delivered-{{ $adocao->id }}" class="form-check-input" type="checkbox" name="pet_delivered" value="1" required><label for="delivered-{{ $adocao->id }}" class="form-check-label">O pet foi entregue ao adotante na ONG.</label></div>
                    <button class="btn btn-success mt-3">Confirmar retirada e concluir adoção</button>
                </form>
            @endif
            @if($adocao->isActive())
                <form method="POST" action="{{ route('admin.adocoes.update', $adocao) }}" class="mt-3">@csrf @method('PATCH')
                    <label for="decision-note-{{ $adocao->id }}" class="form-label">Motivo ou observação (opcional)</label><input id="decision-note-{{ $adocao->id }}" name="admin_note" class="form-control mb-2" maxlength="1000">
                    <button name="status" value="rejected" class="btn btn-outline-danger">Recusar solicitação</button>
                    <button name="status" value="cancelled" class="btn btn-outline-secondary">Registrar desistência</button>
                </form>
            @endif
        </article>
@empty
        <div class="alert alert-info">Nenhuma solicitação encontrada para os filtros selecionados.</div>
    @endforelse</div><aside class="pd-editor-aside"><section class="pd-editor-card"><div class="pd-editor-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-heart"/></svg>Etapas da adoção</div><ol class="pd-adoption-steps"><li><strong>Pedido enviado</strong><span>O interessado conta sobre si.</span></li><li><strong>Análise da ONG</strong><span>A equipe aprova ou recusa o pedido.</span></li><li><strong>Reserva por 7 dias</strong><span>Prazo para conhecer e retirar o animal.</span></li><li><strong>Entrega confirmada</strong><span>Termo assinado e pet entregue.</span></li></ol></section><div class="pd-editor-tip">O prazo começa na aprovação. Sem retirada em sete dias, a reserva é encerrada automaticamente.</div></aside></div>
    @unless($isPrint)
        @include('layouts.pagination', ['items' => $adocoes])
    @endunless
    <div class="pd-list-summary mt-3" aria-label="Totais das solicitações filtradas">
        <strong>Total de solicitações: {{ $totalAdocoes }}</strong>
        @foreach(\App\Models\Adoption::STATUS_LABELS as $status => $label)
            @if($adoptionStatusCounts[$status] > 0)<span>{{ $label }}: {{ $adoptionStatusCounts[$status] }}</span>@endif
        @endforeach
    </div>
    @endunless
    @if($isPrint)
    <section class="pd-print-report" aria-label="Relatório de solicitações de adoção">
        @include('admin.print-report-header', ['reportTitle' => 'Relatório de solicitações', 'reportFilters' => $reportFilters])
        <table><thead><tr><th>Animal</th><th>Solicitante</th><th>Data da solicitação</th><th>Situação</th><th>Prazo de retirada</th></tr></thead><tbody>
            @forelse($adocoes as $adocao)
                <tr><td>{{ $adocao->pet->name }}</td><td>{{ $adocao->user->name }}</td><td>{{ $adocao->created_at->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</td><td>{{ $adocao->statusLabel() }}</td><td>{{ $adocao->reservation_expires_at?->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') ?? '—' }}</td></tr>
            @empty<tr><td colspan="5">Nenhuma solicitação encontrada para os filtros selecionados.</td></tr>@endforelse
        </tbody></table>
        <footer class="pd-print-summary"><strong>Total de solicitações encontradas: {{ $totalAdocoes }}</strong><br>
            @foreach(\App\Models\Adoption::STATUS_LABELS as $status => $label)<span>{{ $label }}: {{ $adoptionStatusCounts[$status] }}</span>@endforeach
        </footer>
    </section>
    @push('scripts')<script>window.addEventListener('load', () => window.print());</script>@endpush
    @endif
</section>

@endsection



