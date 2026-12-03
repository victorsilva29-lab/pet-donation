<form method="GET" action="{{ route('user.adocoes') }}" class="filter-box my-4">
    <p class="small text-muted">Filtre seus pedidos pela data de envio. Datas no horário de Brasília.</p>
    <div class="row g-3 align-items-end">
        <div class="col-6 col-md-4"><label for="my-pet-name" class="form-label">Nome do pet</label><input id="my-pet-name" name="nome" class="form-control" maxlength="120" value="{{ request('nome') }}"></div>
        <div class="col-6 col-md-4"><label for="my-pet-species" class="form-label">Tipo de animal</label><select id="my-pet-species" name="tipo" class="form-select"><option value="">Todos</option>@foreach(['Cachorro','Gato','Outro'] as $species)<option value="{{ $species }}" @selected(request('tipo') === $species)>{{ $species }}</option>@endforeach</select></div>
        <div class="col-6 col-md-4"><label for="my-pet-sex" class="form-label">Sexo</label><select id="my-pet-sex" name="sexo" class="form-select"><option value="">Todos</option>@foreach(['Macho','Fêmea'] as $sex)<option value="{{ $sex }}" @selected(request('sexo') === $sex)>{{ $sex }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label for="my-pet-size" class="form-label">Porte</label><select id="my-pet-size" name="porte" class="form-select"><option value="">Todos</option>@foreach(['Pequeno','Médio','Grande'] as $size)<option value="{{ $size }}" @selected(request('porte') === $size)>{{ $size }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label for="my-adoption-status" class="form-label">Situação do pedido</label><select id="my-adoption-status" name="status" class="form-select"><option value="">Todas</option>@foreach(\App\Models\Adoption::STATUS_LABELS as $status => $label)<option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label for="my-date-start" class="form-label">Data inicial</label><input id="my-date-start" type="date" name="data_inicio" class="form-control" value="{{ request('data_inicio') }}"></div>
        <div class="col-6 col-md-3"><label for="my-date-end" class="form-label">Data final</label><input id="my-date-end" type="date" name="data_fim" class="form-control" value="{{ request('data_fim') }}"></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-primary">Filtrar</button><a href="{{ route('user.adocoes') }}" class="btn btn-outline-secondary">Limpar filtros</a></div>
    </div>
</form>
