@extends('layouts.app')
@section('title', 'Recuperar senha | Pet Donation')
@section('content')
<div class="auth-wrap"><div class="auth-card">
    <div class="text-center mb-4"><h1 class="h3 fw-bold mt-2">Recuperar senha</h1><p class="text-muted">Informe seu e-mail para receber as instruções.</p></div>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if(session('recuperacao_aviso'))<div class="alert alert-info">{{ session('recuperacao_aviso') }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}">@csrf<label for="auth-email" class="form-label">E-mail cadastrado</label><input type="email" id="auth-email" name="email" class="form-control form-control-lg mb-3" value="{{ old('email') }}" required><button class="btn btn-orange btn-lg w-100">Enviar instruções</button></form>
    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}">Voltar para o login</a></p>
</div></div>
@endsection
