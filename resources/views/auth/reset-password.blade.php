@extends('layouts.app')
@section('title', 'Nova senha | Pet Donation')
@section('content')
<div class="auth-wrap"><div class="auth-card"><h1 class="h3 fw-bold mb-3">Criar nova senha</h1>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('password.update') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label for="auth-email" class="form-label">E-mail</label><input type="email" id="auth-email" name="email" class="form-control mb-3" value="{{ request('email') }}" required>
<label for="auth-password" class="form-label">Nova senha</label><input type="password" id="auth-password" name="password" class="form-control mb-3" minlength="8" required>
<label for="auth-password_confirmation" class="form-label">Confirmar nova senha</label><input type="password" id="auth-password_confirmation" name="password_confirmation" class="form-control mb-3" minlength="8" required>
<button class="btn btn-orange w-100">Salvar nova senha</button></form></div></div>
@endsection
