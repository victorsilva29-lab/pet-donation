@extends('layouts.app')
@section('title', 'Cadastro da ONG | Pet Donation')
@section('body-class', 'admin-workspace-page')
@section('content')
@php($addressValues = $organization->addressFormValues())
<section class="container page-section pd-workspace">
    <a href="{{ route('admin.dashboard') }}" class="back-link">← Painel administrativo</a>
    <h1 class="section-title mt-3">Editar <em>dados da ONG</em></h1>
    <p class="text-muted">Preencha os dados institucionais que podem ser publicados no site. Os campos de contato não preenchidos não serão exibidos.</p>
    <div class="pd-editor-layout">
        <form method="POST" action="{{ route('admin.organization.update') }}" class="pd-editor-card pd-editor-fields">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6"><label for="org-name" class="form-label">Nome da ONG</label><input id="org-name" name="name" class="form-control" value="{{ old('name', $organization->name) }}" maxlength="255" required></div>
                <div class="col-md-6"><label for="org-email" class="form-label">E-mail público de contato</label><input id="org-email" name="email" type="email" class="form-control" value="{{ old('email', $organization->email) }}" maxlength="255"><div class="form-text">Este endereço será exibido aos visitantes. O remetente técnico dos e-mails permanece na configuração do sistema.</div></div>
                <div class="col-md-6"><label for="org-phone" class="form-label">Telefone / WhatsApp com DDD</label><input id="org-phone" name="phone" class="form-control" value="{{ old('phone', $organization->phone) }}" maxlength="40" inputmode="tel"></div>
                <div class="col-md-6"><label for="org-hours" class="form-label">Horários de atendimento</label><input id="org-hours" name="opening_hours" class="form-control" value="{{ old('opening_hours', $organization->opening_hours) }}" maxlength="500" placeholder="Dias da semana e horários"></div>
                <div class="col-12"><hr><h2 class="h5 mb-0">Endereço da ONG</h2><p class="text-muted small mb-0">Edite cada parte do endereço separadamente. O link do Maps abre o ponto compartilhado; os campos abaixo controlam o endereço exibido no site.</p></div>
                <div class="col-md-8"><label for="org-address-street" class="form-label">Rua ou avenida</label><input id="org-address-street" name="address_street" class="form-control" value="{{ old('address_street', $addressValues['address_street']) }}" maxlength="180" placeholder="Ex.: Rua das Flores"></div>
                <div class="col-md-4"><label for="org-address-number" class="form-label">Número</label><input id="org-address-number" name="address_number" class="form-control" value="{{ old('address_number', $addressValues['address_number']) }}" maxlength="30" placeholder="Número ou S/N"></div>
                <div class="col-md-6"><label for="org-address-neighborhood" class="form-label">Bairro</label><input id="org-address-neighborhood" name="address_neighborhood" class="form-control" value="{{ old('address_neighborhood', $addressValues['address_neighborhood']) }}" maxlength="120"></div>
                <div class="col-md-6"><label for="org-address-complement" class="form-label">Complemento</label><input id="org-address-complement" name="address_complement" class="form-control" value="{{ old('address_complement', $addressValues['address_complement']) }}" maxlength="120" placeholder="Bloco, sala ou ponto de referência"></div>
                <div class="col-md-6"><label for="org-address-city" class="form-label">Cidade</label><input id="org-address-city" name="address_city" class="form-control" value="{{ old('address_city', $addressValues['address_city']) }}" maxlength="120"></div>
                <div class="col-md-3"><label for="org-address-state" class="form-label">Estado (UF)</label><select id="org-address-state" name="address_state" class="form-select"><option value="">Selecione</option>@foreach(\App\Models\OrganizationSetting::STATES as $state)<option value="{{ $state }}" @selected(old('address_state', $addressValues['address_state']) === $state)>{{ $state }}</option>@endforeach</select></div>
                <div class="col-md-3"><label for="org-address-postal-code" class="form-label">CEP</label><input id="org-address-postal-code" name="address_postal_code" class="form-control" value="{{ old('address_postal_code', $addressValues['address_postal_code']) }}" maxlength="9" inputmode="numeric" placeholder="00000-000"></div>
                <div class="col-12"><label for="org-map-url" class="form-label">Link compartilhado do Google Maps (opcional)</label><input id="org-map-url" name="map_url" type="url" class="form-control" value="{{ old('map_url', $organization->map_url) }}" maxlength="2048" placeholder="https://maps.app.goo.gl/..."><div class="form-text">No Google Maps, toque em Compartilhar, copie o link e cole aqui. Se preencher, o botão do site abrirá esse ponto.</div></div>
            </div>
            <button class="btn btn-primary mt-4">Salvar dados da ONG</button><a href="{{ route('contact') }}" class="btn btn-outline-primary mt-4 ms-2">Ver página de contato</a>
        </form>
        <aside class="pd-editor-aside">
            <section class="pd-editor-card">
                <div class="pd-editor-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-building"/></svg>Como aparece no site</div>
                <div class="pd-editor-fields pd-contact-preview">
                    <h2 class="h5" data-org-preview="org-name">{{ old('name', $organization->name) }}</h2>
                    <p data-org-preview="org-email">{{ old('email', $organization->email) }}</p>
                    <p data-org-preview="org-phone">{{ old('phone', $organization->phone) }}</p>
                    <p data-org-preview="org-hours">{{ old('opening_hours', $organization->opening_hours) }}</p>
                    <p data-org-address-preview>{{ old('address_street', $addressValues['address_street']) }}{{ old('address_number', $addressValues['address_number']) ? ', '.old('address_number', $addressValues['address_number']) : '' }}{{ old('address_complement', $addressValues['address_complement']) ? ', '.old('address_complement', $addressValues['address_complement']) : '' }}{{ old('address_neighborhood', $addressValues['address_neighborhood']) ? ', '.old('address_neighborhood', $addressValues['address_neighborhood']) : '' }}{{ old('address_city', $addressValues['address_city']) ? ', '.old('address_city', $addressValues['address_city']) : '' }}{{ old('address_state', $addressValues['address_state']) ? ' - '.old('address_state', $addressValues['address_state']) : '' }}{{ old('address_postal_code', $addressValues['address_postal_code']) ? ', CEP '.old('address_postal_code', $addressValues['address_postal_code']) : '' }}</p>
                </div>
            </section>
            <div class="pd-editor-tip">O endereço e o link do mapa cadastrados aqui serão usados na página dos pets e nas solicitações de adoção.</div>
        </aside>
    </div>
</section>
@endsection
