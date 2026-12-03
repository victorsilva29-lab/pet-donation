@extends('layouts.app')
@section('title', 'Atividades administrativas | Pet Donation')
@section('content')
<section class="container page-section">
    <a href="{{ route('admin.dashboard') }}" class="back-link">← Painel administrativo</a><h1 class="section-title mt-3">Atividades administrativas</h1><p class="text-muted">Registro de quem realizou cada alteração. As ações são registradas a partir da implantação deste recurso.</p>
    <form method="GET" action="{{ route('admin.activities') }}" class="filter-box mb-4"><div class="row g-3 align-items-end"><div class="col-md-8"><label for="activity-action" class="form-label">Ação</label><select id="activity-action" name="acao" class="form-select"><option value="">Todas as ações</option>@foreach(\App\Models\AuditLog::ACTIONS as $key => $label)<option value="{{ $key }}" @selected(request('acao') === $key)>{{ $label }}</option>@endforeach</select></div><div class="col-md-4 d-flex gap-2"><button class="btn btn-primary">Filtrar</button><a href="{{ route('admin.activities') }}" class="btn btn-outline-secondary">Limpar</a></div></div></form>
    <div class="table-responsive info-card p-0"><table class="table mobile-table mb-0"><thead><tr><th>Quando</th><th>Responsável</th><th>Ação</th><th>Referência</th></tr></thead><tbody>
    @forelse($activities as $activity)<tr><td data-label="Quando">{{ $activity->created_at->timezone(\App\Models\Adoption::DISPLAY_TIMEZONE)->format('d/m/Y H:i') }}</td><td data-label="Responsável">{{ $activity->actor_name }}</td><td data-label="Ação">{{ \App\Models\AuditLog::ACTIONS[$activity->action] ?? $activity->action }}</td><td data-label="Referência">{{ $activity->subject_label }} <small>#{{ $activity->subject_id }}</small></td></tr>@empty<tr><td colspan="4">Nenhuma atividade registrada para este filtro.</td></tr>@endforelse
    </tbody></table></div>
    @include('layouts.pagination', ['items' => $activities])
</section>
@endsection
