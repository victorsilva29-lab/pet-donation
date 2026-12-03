@include('admin.icons')
<nav class="pd-adminbar navbar-expand-xxl" aria-label="Navegação administrativa">
    <a class="pd-admin-brand" href="{{ route('admin.dashboard') }}" aria-label="Pet Donation - painel administrativo">
        <img src="{{ asset('images/pet-donation-logo.png') }}" alt="Pet Donation" class="pd-official-logo">
    </a>
    <button class="pd-mobile-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#admin-menu" aria-controls="admin-menu" aria-expanded="false" aria-label="Abrir menu administrativo"><svg class="pd-icon" aria-hidden="true"><use href="#pd-menu"/></svg></button>
    <div class="collapse navbar-collapse pd-menu" id="admin-menu">
        <div class="pd-admin-links">
            @foreach([
                ['admin.dashboard', 'Visão geral', 'home'], ['admin.pets', 'Pets', 'paw'], ['admin.adocoes', 'Solicitações', 'clipboard'],
                ['admin.historico', 'Histórico', 'clock'], ['admin.usuarios', 'Usuários', 'users'], ['admin.organization.edit', 'Cadastro da ONG', 'building'], ['admin.activities', 'Atividades', 'chart']
            ] as [$destination, $label, $icon])
                <a href="{{ route($destination) }}" @if(request()->routeIs($destination) || ($destination === 'admin.pets' && request()->routeIs('admin.pets.*')) || ($destination === 'admin.usuarios' && request()->routeIs('admin.usuarios.*'))) aria-current="page" @endif>
                    <svg class="pd-icon" aria-hidden="true"><use href="#pd-{{ $icon }}"/></svg><span>{{ $label }}</span>
                    @if($destination === 'admin.adocoes' && isset($pendingCount))<span class="pd-nav-count">{{ $pendingCount }}</span>@endif
                </a>
            @endforeach
        </div>
        <div class="pd-admin-account">
            <a class="pd-notifications" href="{{ route('admin.adocoes', ['status' => 'pending']) }}" aria-label="Consultar solicitações aguardando análise"><svg class="pd-icon" aria-hidden="true"><use href="#pd-bell"/></svg>@if(($pendingCount ?? 0) > 0)<span></span>@endif</a>
            <details class="pd-account-menu"><summary><span class="pd-avatar"><svg class="pd-icon" aria-hidden="true"><use href="#pd-user"/></svg></span><span><strong>{{ auth()->user()->name }}</strong><small>Painel Admin</small></span><svg class="pd-icon pd-chevron" aria-hidden="true"><use href="#pd-down"/></svg></summary>
                <div class="pd-account-dropdown"><a href="{{ route('home') }}">Visitar o site</a><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sair da conta</button></form></div>
            </details>
        </div>
    </div>
</nav>
