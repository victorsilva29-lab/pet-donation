@extends('layouts.app')
@section('title', 'Muitas tentativas | Pet Donation')
@section('content')
<section class="container page-section text-center">
    <h1 class="section-title">Muitas tentativas seguidas</h1>
    <p class="text-muted mt-3">Aguarde um minuto e tente novamente.</p>
    <a class="btn btn-orange mt-3" href="{{ request()->routeIs('register.store') ? route('register') : route('login') }}">Voltar</a>
</section>
@endsection
