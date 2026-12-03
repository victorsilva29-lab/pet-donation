<form method="GET" action="{{ route('admin.pets') }}" class="filter-box my-4">
    <div class="row g-3 align-items-end">
        <div class="col-6 col-md-3"><label for="pet-archive-filter" class="form-label">Exibir</label><select id="pet-archive-filter" name="arquivo" class="form-select"><option value="active" @selected(request('arquivo', 'active') === 'active')>Pets ativos</option><option value="archived" @selected(request('arquivo') === 'archived')>Somente inativos</option><option value="all" @selected(request('arquivo') === 'all')>Todos</option></select></div>
        <div class="col-6 col-md-3"><label for="pet-name-filter" class="form-label">Nome do pet</label><input id="pet-name-filter" name="nome" class="form-control" value="{{ request('nome') }}" maxlength="120" placeholder="Pesquisar pet cadastrado"></div>
        <div class="col-6 col-md-3"><label for="pet-species-filter" class="form-label">Tipo de animal</label><select id="pet-species-filter" name="tipo" class="form-select"><option value="">Todos</option>@foreach(['Cachorro','Gato','Outro'] as $species)<option value="{{ $species }}" @selected(request('tipo') === $species)>{{ $species }}</option>@endforeach</select></div>
        <div class="col-md-2"><label for="pet-size-filter" class="form-label">Porte</label><select id="pet-size-filter" name="porte" class="form-select"><option value="">Todos</option>@foreach(['Pequeno','Médio','Grande'] as $size)<option value="{{ $size }}" @selected(request('porte') === $size)>{{ $size }}</option>@endforeach</select></div>
        <div class="col-md-2"><label for="pet-sex-filter" class="form-label">Sexo do animal</label><select id="pet-sex-filter" name="sexo" class="form-select"><option value="">Todos</option>@foreach(['Macho','Fêmea'] as $sex)<option value="{{ $sex }}" @selected(request('sexo') === $sex)>{{ $sex }}</option>@endforeach</select></div>
        <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-primary">Buscar</button><a href="{{ route('admin.pets') }}" class="btn btn-outline-secondary">Limpar</a></div>
    </div>
</form>

