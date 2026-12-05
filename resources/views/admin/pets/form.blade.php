@extends('layouts.app')
@section('title', ($pet->exists ? 'Editar' : 'Cadastrar').' pet | Pet Donation')
@section('body-class', 'admin-workspace-page')
@section('content')
<section class="container page-section pd-workspace"><a href="{{ route('admin.pets') }}">← Voltar para pets</a><h1 class="section-title mt-3">{{ $pet->exists ? 'Editar' : 'Cadastrar novo' }} <em>pet</em></h1>
@if($errors->any())<div class="alert alert-danger mt-3">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form id="pet-editor" class="pd-editor-layout" method="POST" enctype="multipart/form-data" action="{{ $pet->exists ? route('admin.pets.update',$pet) : route('admin.pets.store') }}">@csrf @if($pet->exists)@method('PUT')@endif
<section class="pd-editor-card"><div class="pd-editor-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-paw"/></svg>Informações do animal</div><div class="pd-editor-fields"><div class="row g-3">
<div class="col-md-6"><label for="pet-name" class="form-label">Nome</label><input id="pet-name" name="name" class="form-control" value="{{ old('name',$pet->name) }}" required></div>
<div class="col-md-6"><label for="pet-species" class="form-label">Espécie</label><select id="pet-species" name="species" class="form-select" required><option value="Cachorro" @selected(old('species',$pet->species)==='Cachorro')>Cachorro</option><option value="Gato" @selected(old('species',$pet->species)==='Gato')>Gato</option><option value="Outro" @selected(old('species',$pet->species)==='Outro')>Outro</option></select></div>
<div class="col-md-4"><label for="pet-age" class="form-label">Idade</label><input id="pet-age" name="age" class="form-control" placeholder="Ex.: 2 anos" value="{{ old('age',$pet->age) }}" required></div>
<div class="col-md-4"><label for="pet-size" class="form-label">Porte</label><select id="pet-size" name="size" class="form-select"><option>Pequeno</option><option @selected(old('size',$pet->size)==='Médio')>Médio</option><option @selected(old('size',$pet->size)==='Grande')>Grande</option></select></div>
<div class="col-md-4"><label for="pet-sex" class="form-label">Sexo</label><select id="pet-sex" name="sex" class="form-select"><option>Macho</option><option @selected(old('sex',$pet->sex)==='Fêmea')>Fêmea</option><option @selected(old('sex',$pet->sex)==='Não informado')>Não informado</option></select></div>
<div class="col-12"><label for="pet-description" class="form-label">Descrição</label><textarea id="pet-description" name="description" class="form-control" rows="4" required>{{ old('description',$pet->description) }}</textarea></div>
<div class="col-12"><hr><h2 class="h5">Localização da ONG onde o animal está</h2><p class="text-muted small">Informe o endereço onde o adotante deverá comparecer para retirar o pet após a aprovação. O CEP ajuda o mapa a localizar o endereço com mais precisão. Revise e separe endereços antigos nos campos abaixo.</p></div>
<div class="col-md-8"><label for="pet-address-street" class="form-label">Rua ou avenida</label><input id="pet-address-street" name="address_street" class="form-control" placeholder="Ex.: Rua das Flores" value="{{ old('address_street', $pet->address_street ?: $pet->address) }}" maxlength="180" required></div>
<div class="col-md-4"><label for="pet-address-number" class="form-label">Número</label><input id="pet-address-number" name="address_number" class="form-control" placeholder="Número ou S/N" value="{{ old('address_number', $pet->address_number) }}" maxlength="30" required></div>
<div class="col-md-6"><label for="pet-address-neighborhood" class="form-label">Bairro</label><input id="pet-address-neighborhood" name="address_neighborhood" class="form-control" value="{{ old('address_neighborhood', $pet->address_neighborhood) }}" maxlength="120" required></div>
<div class="col-md-6"><label for="pet-address-complement" class="form-label">Complemento (opcional)</label><input id="pet-address-complement" name="address_complement" class="form-control" placeholder="Bloco, sala ou ponto de referência" value="{{ old('address_complement', $pet->address_complement) }}" maxlength="120"></div>
<div class="col-md-6"><label for="pet-city" class="form-label">Cidade</label><input id="pet-city" name="city" class="form-control" value="{{ old('city',$pet->city) }}" maxlength="120" required></div>
<div class="col-md-3"><label for="pet-state" class="form-label">Estado (UF)</label><select id="pet-state" name="state" class="form-select" required><option value="">Selecione</option>@foreach(\App\Models\Pet::STATES as $state)<option value="{{ $state }}" @selected(old('state',$pet->state)===$state)>{{ $state }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="pet-address-postal-code" class="form-label">CEP (opcional)</label><input id="pet-address-postal-code" name="address_postal_code" class="form-control" placeholder="00000-000" value="{{ old('address_postal_code', $pet->address_postal_code) }}" maxlength="9" inputmode="numeric"></div>
<div class="col-12"><label for="pet-map-url" class="form-label">Link compartilhado do Google Maps (opcional)</label><input id="pet-map-url" name="map_url" type="url" class="form-control" value="{{ old('map_url', $pet->map_url) }}" maxlength="2048" placeholder="https://maps.app.goo.gl/..."><div class="form-text">No Google Maps, toque em Compartilhar, copie o link e cole aqui. Se preencher, o botão do site abrirá esse ponto.</div></div>
@if($pet->exists)<div class="col-md-6"><label for="pet-status" class="form-label">Situação</label><select id="pet-status" name="status" class="form-select">
@if($pet->status === 'reserved')<option value="reserved">Reservado</option>
@else<option value="available" @selected(old('status',$pet->status)==='available')>Disponível</option>@if($pet->status==='adopted')<option value="adopted" @selected(old('status',$pet->status)==='adopted')>Adotado</option>@endif<option value="unavailable" @selected(old('status',$pet->status)==='unavailable')>Indisponível</option>@endif
</select><div class="form-text">Reservas e retiradas são gerenciadas na tela de solicitações de adoção.</div></div>@endif
</div></div><div class="pd-editor-actions"><a class="btn btn-outline-secondary" href="{{ route('admin.pets') }}">Cancelar</a><button class="btn btn-orange">{{ $pet->exists ? 'Salvar alterações' : 'Cadastrar pet' }}</button></div></section><aside class="pd-editor-aside"><section class="pd-editor-card"><div class="pd-editor-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-paw"/></svg>Fotos e vídeo</div><div class="pd-editor-fields"><div class="pd-media-section"><h2 class="h5"><label for="pet-photos">Fotos do pet</label></h2><p class="text-muted small">Até 10 fotos no total. JPG, PNG ou WEBP. Limite de 20 MB por foto.</p>
@if($pet->exists)<div class="d-flex flex-wrap gap-3 mb-3">@foreach($pet->photos as $photo)<div><img alt="Foto de {{ $pet->name }}" src="{{ asset('storage/'.$photo->path) }}" width="100" height="80" style="object-fit:contain;background:#f4f8fd;border-radius:8px"><button type="submit" form="remove-photo-{{ $photo->id }}" class="btn btn-sm btn-link text-danger">Remover</button></div>@endforeach</div>@endif
<input type="file" form="pet-editor" id="pet-photos" name="photos[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple><div class="form-text">Selecione somente a quantidade de fotos que falta para completar 10.</div></div>
<div class="pd-media-section"><h2 class="h5"><label for="pet-video">Vídeo do pet (opcional)</label></h2><p class="text-muted small">Se quiser, envie um vídeo em MP4, MOV ou WEBM, até 500 MB.</p>
@if($pet->exists && $pet->videos->count())<p>Vídeo atual cadastrado. Envie outro somente se quiser substituí-lo.</p>@endif
<input type="file" form="pet-editor" id="pet-video" name="video" class="form-control" accept="video/mp4,video/quicktime,video/webm"></div>
</div></section><div class="pd-editor-tip">Boas fotos ajudam a encontrar um novo lar. Mostre o animal por inteiro e escolha imagens com boa iluminação.</div></aside></form>
@if($pet->exists)
@foreach($pet->photos as $photo)
<form id="remove-photo-{{ $photo->id }}" method="POST" action="{{ route('admin.media.destroy',$photo) }}" onsubmit="return confirm('Remover esta foto?')">@csrf @method('DELETE')</form>
@endforeach
@endif
</section>
@endsection

