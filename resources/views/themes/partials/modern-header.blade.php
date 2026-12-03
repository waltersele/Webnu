@php
    // Plantillas compactas (minimal_bar): si el negocio ha subido imagen de fondo, franja con el logo grande;
    // si no, el logo va en la barra con su proporción (no en un cuadrado de 44 px).
    $wnHeaderBg = $company->background_header ? URL::to('/') . '/img/' . $company->background_header : null;
    $wnHeaderLogo = $company->logo ? URL::to('/') . '/img/' . $company->logo : null;
    $wnHeaderOverlay = ($company->header_overlay_mode ?: 'dark') === 'light' ? 'light' : 'dark';
@endphp
@if ($wnHeaderBg)
    <section class="wn-compact-banner wn-compact-banner--overlay-{{ $wnHeaderOverlay }}" style="--wn-hero-image: url('{{ $wnHeaderBg }}');">
        @if ($wnHeaderLogo)
            <img src="{{ $wnHeaderLogo }}" alt="{{ $company->name }}" class="wn-compact-banner__logo">
        @else
            <p class="wn-compact-banner__name">{{ $company->name }}</p>
        @endif
    </section>
@endif
<header class="wn-modern-header wn-modern-header--{{ $company->headerToneIsDark() ? 'dark' : 'light' }}" role="banner">
    <div class="wn-modern-header__brand">
        @if ($wnHeaderLogo && ! $wnHeaderBg)
            <img src="{{ $wnHeaderLogo }}" alt="{{ $company->name }}" class="wn-modern-header__logo wn-modern-header__logo--fit">
        @elseif (! ($hideBarName ?? false))
            <span class="wn-modern-header__name">{{ $company->name }}</span>
        @endif
    </div>
    <button type="button" class="wn-modern-header__info" id="wn-info-toggle" aria-label="{{ isset($menuLocaleService) ? $menuLocaleService->uiLabel('business_info', $menuLocale ?? 'es') : 'Información del negocio' }}">
        @include('themes.partials.icons.svg-info')
    </button>
</header>
