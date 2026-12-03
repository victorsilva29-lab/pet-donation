<form method="GET" action="{{ route($history ? 'admin.historico' : 'admin.adocoes') }}" class="filter-box my-4">
    <p class="small text-muted">{{ $history ? 'Filtre pela data de finalização.' : 'Filtre pela data de envio da solicitação.' }} Datas no horário de Brasília.</p>
    <div class="row g-3 align-items-end">
        <div class="col-6 col-md-3"><label for="adotante" class="form-label">Nome do adotante</label><input id="adotante" name="adotante" class="form-control" maxlength="255" value="{{ request('adotante') }}" placeholder="Buscar pelo nome"></div>
        <div class="col-6 col-md-3"><label for="adoption-status" class="form-label">Situação da adoção</label><select id="adoption-status" name="status" class="form-select"><option value="">Todas as situações</option>@foreach(\App\Models\Adoption::STATUS_LABELS as $value => $label)@if(!$history || in_array($value, \App\Models\Adoption::FINAL_STATUSES, true))<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endif @endforeach</select></div>
        <div class="col-6 col-md-3"><label for="adoption-species" class="form-label">Tipo de animal</label><select id="adoption-species" name="tipo" class="form-select"><option value="">Todos os animais</option>@foreach(['Cachorro','Gato','Outro'] as $species)<option value="{{ $species }}" @selected(request('tipo') === $species)>{{ $species }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label for="adoption-sex" class="form-label">Sexo do animal</label><select id="adoption-sex" name="sexo" class="form-select"><option value="">Todos</option>@foreach(['Macho','Fêmea'] as $sex)<option value="{{ $sex }}" @selected(request('sexo') === $sex)>{{ $sex }}</option>@endforeach</select></div>
        <div class="col-6 col-md-4"><label for="data-inicio" class="form-label">Data inicial</label><input type="date" id="data-inicio" name="data_inicio" class="form-control" value="{{ request('data_inicio') }}"></div>
        <div class="col-6 col-md-4"><label for="data-fim" class="form-label">Data final</label><input type="date" id="data-fim" name="data_fim" class="form-control" value="{{ request('data_fim') }}"></div>
        <div class="col-12 col-md-4 d-flex gap-2"><button class="btn btn-primary">Filtrar</button><a href="{{ route($history ? 'admin.historico' : 'admin.adocoes') }}" class="btn btn-outline-secondary">Limpar filtros</a></div>
    </div>
</form>

