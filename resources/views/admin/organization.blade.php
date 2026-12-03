@extends('layouts.app')
@section('title', 'Cadastro da ONG | Pet Donation')
@section('body-class', 'admin-workspace-page')
@section('content')
<section class="container page-section pd-workspace">
    <a href="{{ route('admin.dashboard') }}" class="back-link">← Painel administrativo</a>
    <h1 class="section-title mt-3">Editar <em>dados da ONG</em></h1>
    <p class="text-muted">Preencha os dados institucionais que podem ser publicados no site. Os campos de contato não preenchidos não serão exibidos.</p>
    <div class="pd-editor-layout"><form method="POST" action="{{ route('admin.organization.update') }}" class="pd-editor-card pd-editor-fields">@csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-6"><label for="org-name" class="form-label">Nome da ONG</label><input id="org-name" name="name" class="form-control" value="{{ old('name', $organization->name) }}" maxlength="255" required></div>
            <div class="col-md-6"><label for="org-email" class="form-label">E-mail público de contato</label><input id="org-email" name="email" type="email" class="form-control" value="{{ old('email', $organization->email) }}" maxlength="255"><div class="form-text">Este endereço será exibido aos visitantes. O remetente técnico dos e-mails permanece na configuração do sistema.</div></div>
            <div class="col-md-6"><label for="org-phone" class="form-label">Telefone / WhatsApp com DDD</label><input id="org-phone" name="phone" class="form-control" value="{{ old('phone', $organization->phone) }}" maxlength="40" inputmode="tel"></div>
            <div class="col-md-6"><label for="org-hours" class="form-label">Horários de atendimento</label><input id="org-hours" name="opening_hours" class="form-control" value="{{ old('opening_hours', $organization->opening_hours) }}" maxlength="500" placeholder="Dias da semana e horários"></div>
            <div class="col-12"><label for="org-address" class="form-label">Endereço institucional completo</label><textarea id="org-address" name="address" class="form-control" rows="3" maxlength="500">{{ old('address', $organization->address) }}</textarea><div class="form-text">O local de retirada de cada pet continua sendo o endereço do cadastro do animal.</div></div>
        </div>
        <button class="btn btn-primary mt-4">Salvar dados da ONG</button><a href="{{ route('contact') }}" class="btn btn-outline-primary mt-4 ms-2">Ver página de contato</a>
    </form><aside class="pd-editor-aside"><section class="pd-editor-card"><div class="pd-editor-title"><svg class="pd-icon" aria-hidden="true"><use href="#pd-building"/></svg>Como aparece no site</div><div class="pd-editor-fields pd-contact-preview"><h2 class="h5" data-org-preview="org-name">{{ old('name', $organization->name) }}</h2><p data-org-preview="org-email">{{ old('email', $organization->email) }}</p><p data-org-preview="org-phone">{{ old('phone', $organization->phone) }}</p><p data-org-preview="org-hours">{{ old('opening_hours', $organization->opening_hours) }}</p><p data-org-preview="org-address">{{ old('address', $organization->address) }}</p></div></section><div class="pd-editor-tip">O local de retirada é obtido do cadastro de cada animal. Mantenha os contatos da instituição atualizados.</div></aside></div>
</section>
@endsection
