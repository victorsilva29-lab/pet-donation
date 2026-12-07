@extends('layouts.app')
@section('title', 'Usuários | Pet Donation')
@section('content')
<section class="container page-section">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4"><h1 class="section-title mb-0">Usuários cadastrados</h1><a href="{{ route('admin.usuarios.create') }}" class="btn btn-primary">Cadastrar administrador</a></div>
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="stat-card"><span>Usuários comuns</span><strong>{{ $totalRegularUsers }}</strong><small>Pessoas cadastradas para adoção</small></div></div>
        <div class="col-md-4"><div class="stat-card"><span>Administradores</span><strong>{{ $totalAdmins }}</strong><small>Contas de administração</small></div></div>
        <div class="col-md-4"><div class="stat-card"><span>Total de contas</span><strong>{{ $totalUsers }}</strong><small>Todos os perfis</small></div></div>
    </div>
    <form method="GET" action="{{ route('admin.usuarios') }}" class="filter-box mb-4"><div class="row g-3 align-items-end">
        <div class="col-md-6"><label for="user-role-filter" class="form-label">Tipo de conta</label><select id="user-role-filter" name="perfil" class="form-select"><option value="user" @selected($perfil === 'user')>Somente usuários comuns</option><option value="admin" @selected($perfil === 'admin')>Somente administradores</option><option value="all" @selected($perfil === 'all')>Todas as contas</option></select></div>
        <div class="col-md-6 d-flex gap-2"><button class="btn btn-primary">Filtrar</button><a href="{{ route('admin.usuarios') }}" class="btn btn-outline-secondary">Ver usuários comuns</a></div>
    </div></form>
    <p class="text-muted">{{ $usuarios->total() }} conta(s) encontrada(s) para o filtro selecionado.</p>
    <div class="table-responsive bg-white rounded-4 shadow-sm p-3"><table class="table"><thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Situação</th><th>Cadastro</th><th>Acesso administrativo</th></tr></thead><tbody>
    @forelse($usuarios as $usuario)
        <tr><td>{{ $usuario->name }}</td><td><span>{{ $usuario->maskedEmail() }}</span> <svg class="pd-user-email-lock" viewBox="0 0 24 24" role="img" aria-label="E-mail protegido por privacidade" title="E-mail protegido por privacidade"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg></td><td>{{ $usuario->role === 'admin' ? 'Administrador' : 'Usuário comum' }}</td>
            <td><span class="badge {{ $usuario->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $usuario->is_active ? 'Ativo' : 'Desativado' }}</span></td>
            <td>{{ $usuario->created_at->format('d/m/Y') }}</td>
            <td>@if($usuario->role === 'admin')
                @if($usuario->id === auth()->id())<small class="text-muted">Sua conta</small>
                @else<form method="POST" action="{{ route('admin.usuarios.status', $usuario) }}" onsubmit="return confirm('Deseja alterar o acesso deste administrador?')">@csrf @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $usuario->is_active ? '0' : '1' }}">
                    <button class="btn btn-sm {{ $usuario->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $usuario->is_active ? 'Desativar administrador' : 'Reativar administrador' }}</button>
                </form>@endif
            @else — @endif</td>
        </tr>
    @empty<tr><td colspan="6">Nenhuma conta encontrada para este filtro.</td></tr>@endforelse
    </tbody></table></div>
@include('layouts.pagination', ['items' => $usuarios])
</section>

@endsection



