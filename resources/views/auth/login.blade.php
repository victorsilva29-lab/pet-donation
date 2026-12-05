@extends('layouts.app')
@section('title', 'Entrar | Pet Donation')
@section('content')
<div class="auth-wrap"><div class="auth-card">
    <div class="text-center mb-4"><h1 class="h3 fw-bold mt-2">Bem-vindo de volta!</h1><p class="text-muted">Entre na sua conta para continuar.</p></div>
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <form method="POST" action="{{ route('login.store') }}">@csrf
        <div class="mb-3"><label for="auth-email" class="form-label">E-mail</label><input type="email" id="auth-email" name="email" class="form-control form-control-lg" value="{{ old('email') }}" required autofocus></div>
        <div class="mb-2"><label for="auth-password" class="form-label">Senha</label><input type="password" id="auth-password" name="password" class="form-control form-control-lg" required></div>
        <div class="text-end mb-3"><a href="{{ route('password.request') }}" class="small">Esqueceu sua senha?</a></div>
        <button class="btn btn-orange btn-lg w-100">Entrar</button>
    </form><p class="text-center mt-4 mb-0">Ainda não tem conta? <a href="{{ route('register') }}">Cadastre-se</a></p>
    <p class="text-center mt-3 mb-0"><a href="{{ route('admin.dashboard') }}">Acesso administrativo</a></p>
</div></div>
@endsection
