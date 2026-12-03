@extends('layouts.app')
@section('title', 'Cadastro | Pet Donation')
@section('content')
<div class="auth-wrap"><div class="auth-card auth-card-wide">
    <div class="text-center mb-4"><h1 class="h3 fw-bold mt-2">Crie sua conta</h1><p class="text-muted">Faça seu cadastro para solicitar uma adoção.</p></div>
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <form method="POST" action="{{ route('register.store') }}">@csrf
        <div class="row g-3">
            <div class="col-md-6"><label for="auth-name" class="form-label">Nome completo</label><input id="auth-name" name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-6"><label for="auth-email" class="form-label">E-mail</label><input type="email" id="auth-email" name="email" class="form-control" value="{{ old('email') }}" required></div>
            <div class="col-md-6"><label for="auth-password" class="form-label">Senha</label><input type="password" id="auth-password" name="password" class="form-control" minlength="8" required></div>
            <div class="col-md-6"><label for="auth-password_confirmation" class="form-label">Confirmar senha</label><input type="password" id="auth-password_confirmation" name="password_confirmation" class="form-control" minlength="8" required></div>
        </div><button class="btn btn-orange btn-lg w-100 mt-4">Criar minha conta</button>
    </form><p class="text-center mt-3 mb-0">Já possui cadastro? <a href="{{ route('login') }}">Entrar</a></p>
</div></div>
@endsection
