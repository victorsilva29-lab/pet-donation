@extends('layouts.app')
@section('title', 'Painel administrativo | Pet Donation')
@section('body-class', 'admin-dashboard-page')
@section('content')
<section class="pd-dashboard-hero" aria-labelledby="dashboard-title">
    <div class="pd-hero-copy"><span>Área Restrita</span><h1 id="dashboard-title">Painel <em>administrativo</em></h1><p>Visão geral da plataforma Pet Donation.</p></div>
    <div class="pd-hero-art" aria-hidden="true"></div>
</section>
<form method="GET" action="{{ route('admin.dashboard') }}" class="pd-period-filter" aria-label="Filtrar indicadores do painel por período">
    @if(!$hasCustomPeriod)<input type="hidden" name="meses" value="{{ $chartMonths }}">@endif
    <div class="pd-period-filter-copy"><strong>Filtrar painel por período</strong><span>Novos cadastros, solicitações, pets adotados e o gráfico consideram as datas. Disponibilidade e total de usuários mostram a situação atual.</span></div>
    <div class="pd-period-filter-fields">
        <div><label for="dashboard-date-start">Data inicial</label><input id="dashboard-date-start" name="data_inicio" type="date" value="{{ $filters['data_inicio'] ?? '' }}"></div>
        <div><label for="dashboard-date-end">Data final</label><input id="dashboard-date-end" name="data_fim" type="date" value="{{ $filters['data_fim'] ?? '' }}"></div>
        <button class="btn btn-primary" type="submit">Filtrar</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard', request()->only('meses')) }}">Limpar filtros</a>
    </div>
</form>
<div class="pd-dashboard">
    <section class="pd-stats" aria-label="Resumo da plataforma">
        <a class="pd-stat pd-stat-blue" href="{{ route('admin.pets') }}"><svg class="pd-icon pd-stat-icon" aria-hidden="true"><use href="#pd-paw"/></svg><div><h2>Pets cadastrados</h2><strong>{{ $totalPets }}</strong><small class="pd-positive"><svg class="pd-icon" aria-hidden="true"><use href="#pd-up"/></svg>{{ $newPetsThisMonth }} cadastrado(s) {{ $hasCustomPeriod ? 'no período' : 'este mês' }}</small></div><svg class="pd-icon pd-stat-arrow" aria-hidden="true"><use href="#pd-arrow"/></svg></a>
        <a class="pd-stat pd-stat-green" href="{{ route('pets.index') }}"><svg class="pd-icon pd-stat-icon" aria-hidden="true"><use href="#pd-check"/></svg><div><h2>Disponíveis</h2><strong>{{ $availablePets }}</strong><small class="pd-positive"><svg class="pd-icon" aria-hidden="true"><use href="#pd-up"/></svg>{{ $totalPets ? round($availablePets / $totalPets * 100) : 0 }}% dos pets cadastrados</small></div><svg class="pd-icon pd-stat-arrow" aria-hidden="true"><use href="#pd-arrow"/></svg></a>
        <a class="pd-stat pd-stat-orange" href="{{ route('admin.adocoes') }}"><svg class="pd-icon pd-stat-icon" aria-hidden="true"><use href="#pd-heart"/></svg><div><h2>Solicitações</h2><strong>{{ $pendingAdoptions }}</strong><small>{{ $pendingCount ? $pendingCount.' aguardando análise' : 'Sem novas solicitações' }}</small></div><svg class="pd-icon pd-stat-arrow" aria-hidden="true"><use href="#pd-arrow"/></svg></a>
        <a class="pd-stat pd-stat-purple" href="{{ route('admin.usuarios', ['perfil' => 'user']) }}"><svg class="pd-icon pd-stat-icon" aria-hidden="true"><use href="#pd-users"/></svg><div><h2>Usuários comuns</h2><strong>{{ $totalUsers }}</strong><small class="pd-positive"><svg class="pd-icon" aria-hidden="true"><use href="#pd-up"/></svg>+{{ $newUsersThisMonth }} {{ $hasCustomPeriod ? 'no período' : 'neste mês' }}</small></div><svg class="pd-icon pd-stat-arrow" aria-hidden="true"><use href="#pd-arrow"/></svg></a>
        <a class="pd-stat pd-stat-adopted" href="{{ route('admin.pets', ['arquivo' => 'adopted']) }}"><svg class="pd-icon pd-stat-icon" aria-hidden="true"><use href="#pd-heart"/></svg><div><h2>Pets adotados{{ $hasCustomPeriod ? ' no período' : '' }}</h2><strong>{{ $adoptedPets }}</strong><small>{{ $hasCustomPeriod ? 'Adoções concluídas nas datas' : 'Total de adoções concluídas' }}</small></div><svg class="pd-icon pd-stat-arrow" aria-hidden="true"><use href="#pd-arrow"/></svg></a>
    </section>

    <div class="pd-middle-grid">
        <section class="pd-panel pd-quick-actions" aria-labelledby="quick-title">
            <h2 id="quick-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-lightning"/></svg>Ações rápidas</h2>
            <div class="pd-action-grid">
                @foreach([
                    ['admin.pets.create', 'Cadastrar pet', 'paw'], ['admin.pets', 'Editar pet', 'pencil'], ['admin.pets', 'Excluir pet', 'trash'],
                    ['admin.adocoes', 'Analisar adoções', 'heart'], ['admin.usuarios.create', 'Cadastrar usuário', 'user-add'], ['admin.organization.edit', 'Editar ONG', 'building']
                ] as [$destination, $label, $icon])
                <a class="pd-action {{ $loop->first ? 'pd-action-primary' : '' }}" href="{{ route($destination) }}" @if($destination === 'admin.usuarios.create') title="Cadastrar um novo administrador" @endif><svg class="pd-icon" aria-hidden="true"><use href="#pd-{{ $icon }}"/></svg><span>{{ $label }}</span></a>
                @endforeach
            </div>
        </section>
        <section class="pd-panel pd-status-panel" aria-labelledby="status-title">
            <h2 id="status-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-status"/></svg>Status geral</h2>
            @php
                $availableEnd = $totalPets ? $statusCounts['available'] / $totalPets * 100 : 0;
                $reservedEnd = $availableEnd + ($totalPets ? $statusCounts['reserved'] / $totalPets * 100 : 0);
                $adoptedEnd = $reservedEnd + ($totalPets ? $statusCounts['adopted'] / $totalPets * 100 : 0);
            @endphp
            <div class="pd-status-content">
                <div class="pd-donut" style="--available-end: {{ $availableEnd }}%; --reserved-end: {{ $reservedEnd }}%; --adopted-end: {{ $adoptedEnd }}%" aria-hidden="true"><div><strong>{{ $totalPets }}</strong><span>Pets</span></div></div>
                <ul class="pd-status-legend" aria-label="Distribuição dos pets por situação">
                    @foreach(['available' => ['Disponíveis', 'green'], 'reserved' => ['Reservados', 'blue'], 'adopted' => ['Adotados', 'orange']] as $status => [$label, $color])
                    <li><span><i class="pd-dot pd-dot-{{ $color }}"></i>{{ $label }}</span><strong>{{ $statusCounts[$status] }} <span>({{ $totalPets ? round($statusCounts[$status] / $totalPets * 100) : 0 }}%)</span></strong></li>
                    @endforeach
                    @if($statusCounts['unavailable'])<li><span><i class="pd-dot pd-dot-gray"></i>Indisponíveis</span><strong>{{ $statusCounts['unavailable'] }}</strong></li>@endif
                </ul>
            </div>
        </section>
    </div>

    <div class="pd-bottom-grid">
        <section class="pd-panel pd-chart-panel" aria-labelledby="chart-title">
            <div class="pd-panel-heading"><h2 id="chart-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-chart"/></svg>Adoções no período</h2>@if($hasCustomPeriod)<span class="pd-chart-period">{{ $chartPeriodLabel }}</span>@else<form method="GET" action="{{ route('admin.dashboard') }}"><label for="dashboard-period" class="visually-hidden">Período do gráfico de adoções concluídas</label><select id="dashboard-period" name="meses" onchange="this.form.submit()">@foreach([3,6,12] as $months)<option value="{{ $months }}" @selected($chartMonths === $months)>Últimos {{ $months }} meses</option>@endforeach</select><noscript><button type="submit">Aplicar</button></noscript></form>@endif</div>
            <div class="pd-chart" role="img" aria-label="{{ $chartTotal }} adoções concluídas: {{ $chartPeriodLabel }}">
                <div class="pd-chart-axis" aria-hidden="true">@for($tick = 5; $tick >= 0; $tick--)<span>{{ $chartMaximum / 5 * $tick }}</span>@endfor</div>
                <div class="pd-chart-plot {{ $chartScrollable ? 'pd-chart-plot-scroll' : '' }}"><div class="pd-chart-grid" aria-hidden="true">@for($line = 0; $line < 6; $line++)<span></span>@endfor</div>
                    <div class="pd-chart-bars" @if($chartScrollable) style="--chart-month-count: {{ count($chartData) }}" @endif>@foreach($chartData as $month)<div class="pd-chart-column"><span class="pd-chart-bar" style="height: {{ $month['count'] / $chartMaximum * 100 }}%" title="{{ $month['label'] }} de {{ $month['year'] }}: {{ $month['count'] }} adoções concluídas"><span class="visually-hidden">{{ $month['label'] }} de {{ $month['year'] }}: {{ $month['count'] }}</span></span><span class="pd-chart-month">{{ $month['label'] }}</span></div>@endforeach</div>
                    @if(!$chartTotal)<p class="pd-chart-empty">Nenhuma adoção concluída neste período</p>@endif
                </div>
            </div>
            <details class="pd-chart-data"><summary>Consultar dados do gráfico</summary><ul>@foreach($chartData as $month)<li>{{ $month['label'] }}/{{ $month['year'] }} — {{ $month['count'] }} adoção(ões)</li>@endforeach</ul></details>
        </section>
        <section class="pd-panel pd-pending-panel" aria-labelledby="pending-title">
            <h2 id="pending-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-clock"/></svg>Pendências</h2>
            <div class="pd-pending-list">
                <a class="pd-pending pd-pending-blue" href="{{ route('admin.adocoes', ['status' => 'pending']) }}"><span class="pd-pending-icon"><svg class="pd-icon" aria-hidden="true"><use href="#pd-hourglass"/></svg></span><span class="pd-pending-copy"><strong>Aguardando análise</strong><small>Pedidos que precisam de uma decisão.</small></span><b>{{ $pendingCount }}</b><svg class="pd-icon pd-row-arrow" aria-hidden="true"><use href="#pd-arrow"/></svg></a>
                <a class="pd-pending pd-pending-orange" href="{{ route('admin.adocoes', ['status' => 'reserved', 'prazo' => 'soon']) }}"><span class="pd-pending-icon"><svg class="pd-icon" aria-hidden="true"><use href="#pd-calendar"/></svg></span><span class="pd-pending-copy"><strong>Retirada em até 48 horas</strong><small>Confira a retirada antes do vencimento.</small></span><b>{{ $dueSoonCount }}</b><svg class="pd-icon pd-row-arrow" aria-hidden="true"><use href="#pd-arrow"/></svg></a>
                <a class="pd-pending pd-pending-red" href="{{ route('admin.historico', ['status' => 'expired']) }}"><span class="pd-pending-icon"><svg class="pd-icon" aria-hidden="true"><use href="#pd-alert"/></svg></span><span class="pd-pending-copy"><strong>Reservas expiradas</strong><small>Consultar histórico de cancelamentos.</small></span><b>{{ $expiredCount }}</b><svg class="pd-icon pd-row-arrow" aria-hidden="true"><use href="#pd-arrow"/></svg></a>
            </div>
        </section>
        <section class="pd-panel pd-activities-panel" aria-labelledby="activities-title">
            <div class="pd-panel-heading"><h2 id="activities-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-list"/></svg>Últimas atividades</h2><a href="{{ route('admin.activities') }}">Ver todas <svg class="pd-icon" aria-hidden="true"><use href="#pd-arrow"/></svg></a></div>
            <ul class="pd-activities">
                @forelse($latestActivities as $activity)
                @php
                    $activityIcon = match ($activity->action) { 'pet_deleted', 'admin_deactivated', 'pet_deactivated' => 'trash', 'organization_updated' => 'pencil', 'admin_created', 'admin_reactivated' => 'user-add', 'reservation_approved', 'adoption_completed' => 'heart', default => 'clock' };
                    $activityAt = $activity->created_at->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE);
                    $activityDay = $activityAt->isToday() ? 'Hoje' : ($activityAt->isYesterday() ? 'Ontem' : $activityAt->format('d/m'));
                @endphp
                <li><svg class="pd-icon pd-activity-{{ $activityIcon }}" aria-hidden="true"><use href="#pd-{{ $activityIcon }}"/></svg><div><strong>{{ \App\Models\AuditLog::ACTIONS[$activity->action] ?? 'Registro administrativo' }}</strong><small title="{{ $activity->actor_name }}">{{ $activity->subject_label }}</small></div><time datetime="{{ $activityAt->toIso8601String() }}">{{ $activityDay }}, {{ $activityAt->format('H:i') }}</time></li>
                @empty<li class="pd-activities-empty">As ações administrativas aparecerão aqui.</li>@endforelse
            </ul>
        </section>
    </div>
    @if($dueSoon->isNotEmpty())
    <section class="pd-panel pd-upcoming"><h2>Retiradas que precisam de atenção</h2><ul>@foreach($dueSoon as $reservation)<li><span><strong>{{ $reservation->pet->name }}</strong> · {{ $reservation->user->name }}<small>Prazo {{ $reservation->reservation_expires_at->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</small></span><a href="{{ route('admin.adocoes', ['status' => 'reserved', 'nome' => $reservation->pet->name]) }}">Ver pedido →</a></li>@endforeach</ul></section>
    @endif
</div>
@endsection
