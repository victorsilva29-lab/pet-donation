@extends('layouts.app')
@section('title', 'Cadastrar administrador | Pet Donation')
@section('body-class', 'admin-workspace-page')
@section('content')
<section class="container page-section pd-workspace">
    <a href="{{ route('admin.usuarios') }}" class="back-link">← Voltar para usuários</a>
    <h1 class="section-title mt-3">Cadastrar <em>administrador</em></h1>
    <p class="text-muted">A nova conta terá acesso ao gerenciamento de pets, solicitações e usuários.</p>
    <div class="pd-editor-layout"><form method="POST" action="{{ route('admin.usuarios.store') }}" class="pd-editor-card pd-editor-fields">@csrf
        <div class="row g-3">
            <div class="col-md-6"><label for="admin-name" class="form-label">Nome completo</label><input id="admin-name" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required></div>
            <div class="col-md-6"><label for="admin-email" class="form-label">E-mail</label><input id="admin-email" name="email" type="email" class="form-control" value="{{ old('email') }}" maxlength="255" required></div>
            <div class="col-md-6"><label for="admin-password" class="form-label">Senha</label><input id="admin-password" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password" required><div class="form-text">Pelo menos 8 caracteres.</div></div>
            <div class="col-md-6"><label for="admin-confirmation" class="form-label">Confirmar senha</label><input id="admin-confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" autocomplete="new-password" required></div>
        </div>
        <button class="btn btn-primary mt-4">Cadastrar administrador</button>
    </form><aside class="pd-editor-aside"><section class="pd-editor-card"><div class="pd-editor-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-users"/></svg>Nova pessoa na equipe</div><div class="pd-editor-fields"><h2 class="h5" data-admin-name-preview>Nome do administrador</h2><span class="badge rounded-pill text-bg-primary mb-4">Administrador</span><h3 class="h6">Permissões da conta</h3><ul class="pd-permissions"><li>Gerenciar cadastros de pets</li><li>Analisar solicitações de adoção</li><li>Consultar histórico e atividades</li><li>Atualizar os dados da ONG</li></ul></div></section><div class="pd-editor-tip">A nova conta terá acesso administrativo. Confira o e-mail antes de salvar.</div></aside></div>
</section>
@endsection
