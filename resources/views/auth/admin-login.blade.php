@extends('layouts.app')
@section('title', 'Acesso administrativo | Pet Donation')
@section('content')
<div class="auth-wrap"><div class="auth-card">
    <div class="text-center mb-4"><h1 class="h3 fw-bold mt-2">Acesso administrativo</h1><p class="text-muted">Entre com uma conta de administrador ativa.</p></div>
    @if(session('erro_banco'))<div class="alert alert-danger" role="alert">{{ session('erro_banco') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <form method="POST" action="{{ route('admin.login.store') }}">@csrf
        <div class="mb-3"><label for="admin-email" class="form-label">E-mail administrativo</label><input type="email" id="admin-email" name="email" class="form-control form-control-lg" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
        <div class="mb-3"><label for="admin-password" class="form-label">Senha</label><input type="password" id="admin-password" name="password" class="form-control form-control-lg" autocomplete="current-password" required></div>
        <button class="btn btn-orange btn-lg w-100" type="submit">Entrar no painel</button>
    </form>
    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}">Voltar ao login de adotante</a></p>
</div></div>
@endsection
