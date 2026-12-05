@extends('layouts.app')
@section('title', 'Contato da ONG | Pet Donation')
@section('content')
<section class="container page-section">
    <span class="eyebrow">FALE COM A EQUIPE</span><h1 class="section-title mt-2">{{ $organization->name ?: 'Contato da ONG' }}</h1>
    <p class="lead text-muted">Tire dúvidas sobre os animais, os pedidos de adoção e a retirada na ONG.</p>
    <div class="row g-4 mt-2">
        <div class="col-lg-7"><div class="info-card h-100">
            @if($organization->email)<h2 class="h6">E-mail</h2><p><a href="mailto:{{ $organization->email }}">{{ $organization->email }}</a></p>@endif
            @if($organization->phone)<h2 class="h6">Telefone / WhatsApp</h2><p>{{ $organization->phone }}</p>@endif
            @if($organization->opening_hours)<h2 class="h6">Horários de atendimento</h2><p class="preserve-lines">{{ $organization->opening_hours }}</p>@endif
            @if($organization->hasAddress())<h2 class="h6">Endereço institucional</h2>@if($organization->formattedAddress())<p class="preserve-lines">{{ $organization->formattedAddress() }}</p>@else<p>Localização compartilhada pela ONG.</p>@endif @if($organization->mapUrl())<a href="{{ $organization->mapUrl() }}" class="btn btn-outline-primary">Ver endereço no mapa</a>@endif @endif
            @if(!$organization->email && !$organization->phone && !$organization->hasAddress() && !$organization->opening_hours)<p class="text-muted mb-0">Os canais institucionais de contato estão sendo atualizados. As informações de localização de cada animal estão na página do pet.</p>@endif
        </div></div>
        <div class="col-lg-5"><div class="info-card h-100"><h2 class="h5">Antes de ir à ONG</h2><p>Consulte o endereço do animal e confirme o horário de atendimento. A reserva começa após a aprovação do pedido e dura 7 dias.</p><a href="{{ route('faq') }}" class="btn btn-outline-primary">Perguntas frequentes</a></div></div>
    </div>
</section>
@endsection
