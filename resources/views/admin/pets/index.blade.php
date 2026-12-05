@extends('layouts.app')
@section('title', 'Gerenciar pets | Pet Donation')
@section('body-class', 'admin-workspace-page')
@section('content')
<section class="container page-section pd-workspace">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3"><div><span class="eyebrow">ADMINISTRAÇÃO</span><h1 class="section-title mt-2">Gerenciar <em>pets</em></h1><p class="text-muted">Cadastre, edite ou inative animais. Inativar preserva as fotos e o histórico.</p></div><a href="{{ route('admin.pets.create') }}" class="btn btn-orange">+ Cadastrar pet</a></div>
    @include('admin.pet-filters')
    <p class="text-muted">{{ $pets->total() }} pet(s) encontrado(s).</p>
    <div class="table-responsive bg-white rounded-4 shadow-sm p-3 mt-4"><table class="table align-middle"><thead><tr><th>Foto</th><th>Nome</th><th>Espécie / Porte</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
    @forelse($pets as $pet)
        <tr><td>@php($cover = $pet->photos->first())@if($cover)<img src="{{ asset('storage/'.$cover->path) }}" alt="Foto de {{ $pet->name }}" class="adoption-history-photo rounded-3">@else<span class="text-muted">Sem foto</span>@endif</td><td>{{ $pet->name }}</td><td>{{ $pet->species }} · {{ $pet->size }}</td><td>{{ $pet->statusLabel() }}</td><td><div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.pets.edit', $pet) }}">Editar</a>
            @if($pet->status === 'available')
                @if($pet->archived_at)
                    <form method="POST" action="{{ route('admin.pets.restore', $pet) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success">Reativar pet</button></form>
                @else
                    <details><summary class="btn btn-sm btn-outline-secondary">Inativar pet</summary>
                        <form method="POST" action="{{ route('admin.pets.deactivate', $pet) }}" class="mt-2">@csrf @method('PATCH')
                            <label for="reason-{{ $pet->id }}" class="form-label">Motivo da inativação (somente administração)</label>
                            <textarea id="reason-{{ $pet->id }}" name="inactivation_reason" class="form-control" required minlength="3" maxlength="1000" rows="3"></textarea>
                            <p class="small text-muted">Pedidos em análise serão cancelados. Fotos e histórico serão preservados.</p>
                            <button class="btn btn-sm btn-secondary mt-2">Confirmar inativação</button>
                        </form>
                    </details>
                @endif
            @endif
            @if($pet->archived_at)<p class="small text-muted w-100">Motivo: {{ $pet->inactivation_reason ?: 'Não informado no registro anterior.' }}</p>@endif
            @if($pet->status === 'available' && !$pet->archived_at && $pet->adoptions_count === 0)
                <details><summary class="btn btn-sm btn-outline-danger">Excluir definitivamente</summary>
                    <form method="POST" action="{{ route('admin.pets.destroy', $pet) }}" class="mt-2">@csrf @method('DELETE')
                        <p class="small text-danger">Não pode ser desfeito. Apaga o pet, fotos e vídeos. Pets com histórico devem ser inativados.</p>
                        <label for="delete-{{ $pet->id }}" class="form-label">Digite {{ $pet->name }} para confirmar</label>
                        <input id="delete-{{ $pet->id }}" name="confirmation_name" class="form-control" required maxlength="120" autocomplete="off">
                        <button class="btn btn-sm btn-danger mt-2">Confirmar exclusão definitiva</button>
                    </form>
                </details>
            @endif
        </div></td></tr>
    @empty<tr><td colspan="5">Nenhum pet encontrado para este filtro.</td></tr>@endforelse
    </tbody></table></div>
    @include('layouts.pagination', ['items' => $pets])
</section>
@endsection
