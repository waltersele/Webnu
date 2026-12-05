{{-- Tras el onboarding: primer plato con foto o vídeo. Se va solo cuando hay un plato con foto o vídeo. --}}
@php
    $fd = $firstDish;
    $fdVideoLine = $fd['can_videos']
        ? ($fd['trial_active']
            ? 'Tu prueba de Pro incluye vídeo: graba unos segundos del plato con el móvil.'
            : 'Tu plan incluye vídeo: graba unos segundos del plato con el móvil.')
        : 'Con Pro también puedes añadir un vídeo corto de cada plato.';
@endphp
<div class="card border-0 shadow-sm mb-3 wn-first-dish" data-wn-first-dish>
    <div class="card-body d-flex flex-column flex-md-row align-items-md-center gap-3">
        <span class="wn-first-dish__icon" aria-hidden="true"><i class="ri ri-camera-line"></i></span>
        <div class="flex-grow-1">
            <h2 class="h6 mb-1">Último toque: tu primer plato con foto o vídeo</h2>
            <p class="text-muted small mb-0">
                Una foto hace que tu carta entre por los ojos. {{ $fdVideoLine }}
                @if (! $fd['section'])
                    Empieza creando una sección, por ejemplo Entrantes.
                @endif
            </p>
        </div>
        <div class="d-flex flex-wrap flex-md-nowrap align-items-center gap-2 wn-first-dish__actions">
            @if (! $fd['section'])
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-add-section">
                    <i class="ri ri-add-line me-1"></i> Crear sección
                </button>
            @elseif (! $fd['product'])
                <button type="button" class="btn btn-primary product-add-btn" section-id="{{ $fd['section']->id }}"
                        data-bs-toggle="modal" data-bs-target="#modal-add-product">
                    <i class="ri ri-add-line me-1"></i> Añadir plato
                </button>
            @else
                <a href="{{ route('admin.products.edit', $fd['product']) }}" class="btn btn-primary">
                    <i class="ri ri-image-add-line me-1"></i> Foto o vídeo a «{{ \Illuminate\Support\Str::limit($fd['product']->name, 28) }}»
                </a>
            @endif
            <form method="POST" action="{{ route('admin.sections.first-dish.dismiss') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-link btn-sm text-muted">Ahora no</button>
            </form>
        </div>
    </div>
</div>
<style>
    .wn-first-dish__icon { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; background: rgba(0, 74, 198, .08); color: #004ac6; font-size: 22px; flex-shrink: 0; }
    .wn-first-dish__actions .btn { text-transform: none; white-space: nowrap; }
</style>
