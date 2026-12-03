@extends('layouts.app')
@section('title', 'Pets para adoção | Pet Donation')
@section('body-class', 'pet-catalog-page')
@section('content')
<section class="catalog-hero"><div class="container"><div class="catalog-intro"><span class="eyebrow">ENCONTRE SEU COMPANHEIRO</span><h1>Pets para <em>adoção</em></h1><p>Tem uma amizade esperando por você. Vamos encontrar?</p></div><div class="catalog-hero-art" aria-hidden="true"></div></div></section>
<section class="container catalog-content" aria-label="Pets para adoção">
<form id="catalog-filters" class="catalog-filters" method="GET" action="{{ route('pets.index') }}">
<div class="catalog-search"><label for="filter-name" class="visually-hidden">Nome do pet</label><input id="filter-name" name="nome" class="form-control" value="{{ request('nome') }}" maxlength="120" placeholder="Quem você procura? (ex.: Tom, Nala)"></div>
<div><label for="filter-species" class="form-label">Espécie</label><select id="filter-species" name="tipo" class="form-select"><option value="">Todas</option>@foreach(['Cachorro','Gato','Outro'] as $species)<option value="{{ $species }}" @selected(request('tipo') === $species)>{{ $species }}</option>@endforeach</select></div>
<div><label for="filter-size" class="form-label">Porte</label><select id="filter-size" name="porte" class="form-select"><option value="">Todos</option>@foreach(['Pequeno','Médio','Grande'] as $size)<option value="{{ $size }}" @selected(request('porte') === $size)>{{ $size }}</option>@endforeach</select></div>
<div><label for="filter-sex" class="form-label">Sexo</label><select id="filter-sex" name="sexo" class="form-select"><option value="">Todos</option>@foreach(['Macho','Fêmea'] as $sex)<option value="{{ $sex }}" @selected(request('sexo') === $sex)>{{ $sex }}</option>@endforeach</select></div>
<div class="catalog-filter-actions"><button class="btn btn-primary">Buscar</button><a href="{{ route('pets.index') }}" class="btn btn-outline-secondary">Limpar</a></div>
</form>
<div class="catalog-toolbar"><nav class="catalog-species" aria-label="Filtrar por espécie"><span>Filtrar por:</span>
@foreach(['' => 'Todos', 'Cachorro' => 'Cães', 'Gato' => 'Gatos'] as $value => $label)
<a href="{{ route('pets.index', array_merge(request()->except('page', 'tipo'), $value ? ['tipo' => $value] : [])) }}" @if(request('tipo', '') === $value) aria-current="true" @endif>{{ $label }} ({{ $value ? $speciesCounts->get($value, 0) : $speciesCounts->sum() }})</a>
@endforeach
</nav><div class="catalog-sort"><label for="catalog-order">Ordenar por:</label><select id="catalog-order" name="ordem" form="catalog-filters" class="form-select"><option value="recentes" @selected(request('ordem', 'recentes') === 'recentes')>Mais recentes</option><option value="antigos" @selected(request('ordem') === 'antigos')>Mais antigos</option><option value="nome" @selected(request('ordem') === 'nome')>Nome: A–Z</option></select></div></div>
<div class="catalog-results"><p><strong>{{ $pets->total() }}</strong> amigo(s) encontrado(s)</p><div class="catalog-view-switch" role="group" aria-label="Visualização dos pets" hidden><button type="button" data-catalog-view="grid" aria-pressed="true" aria-label="Visualizar em grade">▦</button><button type="button" data-catalog-view="list" aria-pressed="false" aria-label="Visualizar em lista">☰</button></div></div>
<div class="row g-4 catalog-grid" id="catalog-results">@forelse($pets as $pet)<div class="col-md-6 col-lg-4 catalog-item">@include('pets.card', ['pet' => $pet, 'catalog' => true])</div>@empty<div class="col-12"><div class="empty-state"><h2 class="h4">Nenhum pet por aqui com esses filtros</h2><p>Tente outra combinação para conhecer mais amigos.</p><a class="btn btn-primary" href="{{ route('pets.index') }}">Ver todos os pets</a></div></div>@endforelse</div>
@include('layouts.pagination', ['items' => $pets])
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/pet-catalog.js') }}?v={{ filemtime(public_path('js/pet-catalog.js')) }}" defer></script>
@endpush