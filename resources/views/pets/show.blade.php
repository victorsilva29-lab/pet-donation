@extends('layouts.app')
@section('title', $pet->name.' | Pet Donation')
@section('body-class', 'pet-profile-page')
@section('content')
@include('admin.icons')
<section class="container pet-profile">
    <a href="{{ route('pets.index') }}" class="profile-back">← Voltar para os pets</a>
    <div class="profile-layout">
        <div class="profile-media">
            @include('pets.gallery', ['pet' => $pet])
            @foreach($pet->videos as $video)
                <div class="profile-video"><video controls playsinline preload="metadata" aria-label="Vídeo de {{ $pet->name }}" @if($pet->photos->isNotEmpty()) poster="{{ asset('storage/'.$pet->photos->first()->path) }}" @endif><source src="{{ asset('storage/'.$video->path) }}"></video></div>
            @endforeach
        </div>
        <div class="profile-story">
            <span class="profile-eyebrow"><svg class="profile-icon" aria-hidden="true"><use href="#pd-paw"/></svg>CONHEÇA ESSE PET</span>
            <h1>{{ $pet->name }}</h1>
            <div class="profile-tags"><span>{{ $pet->species }}</span><span>{{ $pet->sex }}</span><span>{{ $pet->age }}</span><span>Porte {{ $pet->size }}</span></div>
            <p class="profile-description">{{ $pet->description }}</p>
            <div class="profile-status"><div><svg class="profile-icon" aria-hidden="true"><use href="#pd-heart"/></svg><strong>Situação</strong><span class="profile-status-badge {{ $pet->status === 'available' && !$pet->archived_at ? 'is-available' : '' }}">{{ $pet->statusLabel() }}</span></div><div><svg class="profile-icon" aria-hidden="true"><use href="#pd-calendar"/></svg><strong>Reserva após aprovação</strong><span>7 dias para retirada</span></div></div>
            <section class="profile-location" aria-labelledby="profile-location-title"><div><h2 id="profile-location-title"><svg class="profile-icon" aria-hidden="true"><use href="#pd-building"/></svg>Localização da ONG</h2>
                @if($pet->hasLocation())@if($pet->city && $pet->state)<p class="profile-city">{{ $pet->city }} — {{ $pet->state }}</p>@endif @if($pet->formattedAddress())<p>{{ $pet->formattedAddress() }}</p>@else<p>Localização compartilhada pela ONG.</p>@endif
                @else<p>Localização ainda não informada no cadastro do pet.</p>@endif</div>
                @if($pet->mapUrl())<a class="btn btn-outline-primary" href="{{ $pet->mapUrl() }}">Ver no mapa</a>@endif
            </section>
            @if(auth()->check() && auth()->user()->role === 'admin')
                <div class="profile-adoption-info"><h2>Área da administração</h2><p>Você está acessando como administrador. Pedidos de adoção são exclusivos das contas de usuário.</p></div>
                <div class="profile-actions"><a href="{{ route('admin.pets.edit', $pet) }}" class="btn btn-outline-primary"><svg class="profile-icon" aria-hidden="true"><use href="#pd-pencil"/></svg>Editar pet</a><a href="{{ route('admin.adocoes') }}" class="btn btn-primary">Gerenciar solicitações</a></div>
            @elseif($pet->archived_at)
                <div class="alert alert-secondary">Este pet está inativo e não recebe novas solicitações.</div>
            @elseif($pet->status === 'available')
                <section class="profile-adoption-info"><h2>Como adotar?</h2><p>Envie sua solicitação. Se aprovada pelo administrador, o pet ficará reservado para você por 7 dias. Compareça à ONG durante o horário de atendimento para conhecer e retirar o pet. Após esse prazo, o pedido é cancelado automaticamente.</p></section>
                @auth
                    <form id="adoption-request" method="POST" action="{{ route('adoptions.store',$pet) }}" class="profile-adoption-form">@csrf
                        <label for="adoption-message" class="form-label">Conte um pouco sobre você e por que deseja adotar este pet</label><textarea id="adoption-message" name="message" class="form-control" rows="4" minlength="20" maxlength="2000" required>{{ old('message') }}</textarea>
                        @error('message')<div class="text-danger small">{{ $message }}</div>@enderror @error('pet')<div class="text-danger small">{{ $message }}</div>@enderror
                        <button class="btn btn-orange btn-lg"><svg class="profile-icon" aria-hidden="true"><use href="#pd-heart"/></svg>Enviar solicitação de adoção</button>
                    </form>
                @else
                    <a id="adoption-request" href="{{ route('login', ['pet' => $pet->id]) }}" class="btn btn-orange btn-lg profile-adopt-button"><svg class="profile-icon" aria-hidden="true"><use href="#pd-heart"/></svg>Entrar para solicitar adoção</a>
                @endauth
            @elseif($pet->status === 'reserved')
                <div class="alert alert-warning">Este pet está reservado para um interessado. Novas solicitações ficarão disponíveis se a reserva terminar sem a retirada.</div>
            @else
                <div class="alert alert-secondary mt-3">Este pet não está mais disponível para adoção.</div>
            @endif
        </div>
        <aside class="profile-sidebar">
            <section class="profile-panel"><h2><svg class="profile-icon" aria-hidden="true"><use href="#pd-paw"/></svg>Características</h2><dl class="profile-characteristics"><div><dt>Espécie</dt><dd>{{ $pet->species }}</dd></div><div><dt>Sexo</dt><dd>{{ $pet->sex }}</dd></div><div><dt>Idade</dt><dd>{{ $pet->age }}</dd></div><div><dt>Porte</dt><dd>{{ $pet->size }}</dd></div></dl></section>
            <section class="profile-panel"><h2><svg class="profile-icon" aria-hidden="true"><use href="#pd-heart"/></svg>Compartilhar</h2><div class="profile-share"><a class="profile-share-whatsapp" href="https://wa.me/?text={{ rawurlencode('Conheça '.$pet->name.' no Pet Donation: '.route('pets.show', $pet)) }}" aria-label="Compartilhar {{ $pet->name }} no WhatsApp">WhatsApp</a><a href="https://t.me/share/url?url={{ rawurlencode(route('pets.show', $pet)) }}&amp;text={{ rawurlencode('Conheça '.$pet->name.' no Pet Donation') }}" aria-label="Compartilhar {{ $pet->name }} no Telegram">Telegram</a><button type="button" data-copy-pet-link hidden>Copiar link</button></div><p class="profile-share-feedback" role="status" aria-live="polite"></p></section>
        </aside>
    </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/pet-details.js') }}?v={{ filemtime(public_path('js/pet-details.js')) }}" defer></script>
@endpush
