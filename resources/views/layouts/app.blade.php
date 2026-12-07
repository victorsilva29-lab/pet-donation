<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Pet Donation')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
    @if(session('mensagem'))<link rel="stylesheet" href="{{ asset('css/notifications.css') }}?v={{ filemtime(public_path('css/notifications.css')) }}">@endif
    @if(request()->routeIs('home'))<link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ filemtime(public_path('css/home.css')) }}">@endif
    @if(request()->routeIs('pets.index'))<link rel="stylesheet" href="{{ asset('css/pet-catalog.css') }}?v={{ filemtime(public_path('css/pet-catalog.css')) }}">@endif
    @if(request()->routeIs('pets.show'))<link rel="stylesheet" href="{{ asset('css/pet-details.css') }}?v={{ filemtime(public_path('css/pet-details.css')) }}">@endif
    @if(request()->routeIs('admin.*'))<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">@endif
</head>
<body class="{{ request()->routeIs('admin.*') ? 'admin-area' : '' }} {{ request()->boolean('imprimir') ? 'pd-print-mode' : '' }} @yield('body-class')">
<a href="#main-content" class="skip-link">Pular para o conteúdo</a>
@if(auth()->check() && auth()->user()->role === 'admin' && request()->routeIs('admin.*'))
    @include('admin.navigation')
@else
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
            <img src="{{ asset('images/pet-donation-logo.png') }}" alt="Pet Donation" class="brand-logo">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Abrir menu de navegação">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Início</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('pets.index') }}" @if(request()->routeIs('pets.*')) aria-current="page" @endif>Pets para adoção</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('sobre') }}" @if(request()->routeIs('sobre')) aria-current="page" @endif>Sobre o projeto</a></li>
                @auth
                    @if(auth()->user()->role === 'admin')<li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}">Painel administrativo</a></li>@else<li class="nav-item"><a class="nav-link" href="{{ route('user.adocoes') }}">Minhas adoções</a></li>@endif
                    <li class="nav-item"><span class="nav-link">Olá, {{ auth()->user()->name }}</span></li>
                    <li class="nav-item"><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-primary btn-sm px-3">Sair</button></form></li>
                @else
                    <li class="nav-item"><a class="btn btn-outline-primary btn-sm px-3" href="{{ route('login') }}">Entrar</a></li>
                    <li class="nav-item"><a class="btn btn-orange btn-sm px-3" href="{{ route('register') }}">Cadastrar</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
@endif
<main id="main-content" tabindex="-1">
    @if(session('mensagem'))
        @include('layouts.success-message', ['message' => session('mensagem')])
    @endif
    @if(session('erro_banco'))
        <div class="container mt-3"><div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('erro_banco') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button></div></div>
    @endif
    @if($errors->any() && !request()->routeIs('login','register','password.request'))
        <div class="container mt-3"><div class="alert alert-danger">{{ $errors->first() }}</div></div>
    @endif
    @yield('content')
</main>

<footer class="footer mt-5">
    <div class="container py-4 d-flex flex-column flex-md-row justify-content-between gap-2">
        <span>© {{ date('Y') }} Pet Donation — Adote com responsabilidade.</span>
        <nav class="footer-links" aria-label="Informações da ONG"><a href="{{ route('contact') }}">Contato</a><a href="{{ route('faq') }}">Perguntas frequentes</a><a href="{{ route('responsible-adoption') }}">Adoção responsável</a><a href="{{ route('privacy') }}">Uso dos dados</a></nav>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/responsive-tables.js') }}?v={{ filemtime(public_path('js/responsive-tables.js')) }}" defer></script>
@stack('scripts')
@if(request()->routeIs('admin.*'))<script src="{{ asset('js/admin-editor.js') }}?v={{ filemtime(public_path('js/admin-editor.js')) }}" defer></script>@endif
</body>
</html>

