@if($pet->photos->isNotEmpty())
    <div class="pet-gallery" data-pet-gallery>
        <div class="gallery-stage"><button type="button" class="gallery-main" data-gallery-open aria-label="Ampliar foto de {{ $pet->name }}">
            <img id="gallery-main-image" class="gallery-main-image" src="{{ asset('storage/'.$pet->photos->first()->path) }}" alt="Foto de {{ $pet->name }}">
            <span class="gallery-expand">⛶ Ampliar fotos</span>
        </button>
        @if($pet->photos->count() > 1)<button type="button" class="gallery-stage-arrow gallery-stage-previous" data-gallery-step="-1" aria-label="Ver foto anterior" hidden>‹</button><button type="button" class="gallery-stage-arrow gallery-stage-next" data-gallery-step="1" aria-label="Ver próxima foto" hidden>›</button>@endif
        <span class="gallery-stage-counter" data-gallery-main-counter aria-live="polite">1 / {{ $pet->photos->count() }}</span></div>
        <div class="gallery-thumbnails" aria-label="Escolher foto do animal">
            @foreach($pet->photos as $photo)
                <button type="button" class="gallery-thumb {{ $loop->first ? 'is-selected' : '' }}" data-gallery-index="{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-label="Ver foto {{ $loop->iteration }} de {{ $pet->name }}">
                    <img src="{{ asset('storage/'.$photo->path) }}" alt="Foto de {{ $pet->name }}" loading="lazy">
                </button>
            @endforeach
        </div>
        <p class="text-muted small mt-2">Selecione uma miniatura ou toque na foto principal para ampliar.</p>
    </div>
    <dialog id="pet-photo-dialog" class="photo-dialog" aria-labelledby="photo-dialog-title">
        <header class="photo-dialog-header"><h2 id="photo-dialog-title" class="h6 mb-0">Fotos de {{ $pet->name }}</h2><button type="button" class="photo-dialog-close" data-gallery-close aria-label="Fechar galeria" autofocus>×</button></header>
        <img id="gallery-expanded-image" class="gallery-expanded-image" alt="Foto de {{ $pet->name }}">
        <nav class="photo-dialog-nav" aria-label="Navegar pelas fotos"><button type="button" class="btn btn-light" data-gallery-previous aria-label="Foto anterior">← Anterior</button><span data-gallery-counter aria-live="polite"></span><button type="button" class="btn btn-light" data-gallery-next aria-label="Próxima foto">Próxima →</button></nav>
    </dialog>
    @push('scripts')<script src="{{ asset('js/pet-gallery.js') }}?v={{ filemtime(public_path('js/pet-gallery.js')) }}" defer></script>@endpush
@else
    <div class="gallery-empty rounded-4"><span>Fotos em breve</span></div>
@endif
