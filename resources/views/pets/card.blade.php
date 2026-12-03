@php($cover = $pet->photos->first())
<article class="pet-card h-100">
    <a class="pet-card-photo" href="{{ route('pets.show', $pet) }}" aria-label="Ver fotos e detalhes de {{ $pet->name }}">
        @if($cover)<img src="{{ asset('storage/'.$cover->path) }}" alt="{{ $pet->name }}" loading="lazy">@else<div class="pet-card-empty" aria-label="Pet sem foto">Sem foto</div>@endif
        <span class="pet-availability {{ $pet->status === 'reserved' ? 'is-reserved' : '' }}">{{ $pet->status === 'reserved' ? 'Reservado' : 'Disponível' }}</span>
    </a>
    <div class="pet-card-content">
        <div class="d-flex justify-content-between align-items-start gap-2"><h2 class="h4 mb-0">{{ $pet->name }}</h2><span class="pet-tag">{{ $pet->species }}</span></div>
        <p class="text-muted small mb-3">{{ $pet->city }}@if($pet->state) · {{ $pet->state }}@endif</p>
        <div class="pet-card-tags"><span>{{ $pet->age }}</span><span>{{ $pet->size }}</span><span>{{ $pet->sex }}</span></div>
        @if($catalog ?? false)
            <div class="catalog-card-actions"><a href="{{ route('pets.show', $pet) }}" class="btn btn-outline-primary">Ver detalhes</a>@if($pet->status === 'available' && (!auth()->check() || auth()->user()->role === 'user'))<a href="{{ route('pets.show', $pet) }}#adoption-request" class="btn btn-primary">Quero adotar</a>@endif</div>
        @else
            <a href="{{ route('pets.show', $pet) }}" class="btn btn-outline-primary w-100 mt-4">Conhecer {{ $pet->name }} <span aria-hidden="true">↗</span></a>
        @endif
    </div>
</article>
