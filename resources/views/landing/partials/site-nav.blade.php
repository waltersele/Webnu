{{--
    Menú de la web para páginas fuera de la portada (landings y herramientas).
    Mismos enlaces que la portada, apuntando a sus secciones. Sin selector de idioma:
    estas páginas están solo en español.
    Parámetros: $registerUrl (con UTM de la página) y, opcional, $navCta (texto del botón).
--}}
@php
    $home = \App\Support\LandingLocale::homeUrl(app()->getLocale());
    $navCta = $navCta ?? 'Crear mi carta gratis';
@endphp
<nav class="sticky top-0 z-50 flex justify-between items-center w-full px-margin-mobile md:px-gutter max-w-container-max mx-auto h-20 bg-surface-container-lowest border-b border-border-subtle">
    <a href="{{ $home }}" class="inline-flex items-center shrink-0" title="Webnu">
        @include('partials.brand-logo', ['brandKey' => 'logo', 'brandClass' => 'landing-brand-logo'])
    </a>
    <div class="hidden md:flex items-center gap-8">
        <a class="text-text-muted hover:text-primary transition-colors text-label-md" href="{{ $home }}#demos-carta">{{ __('landing.nav.examples') }}</a>
        <a class="text-text-muted hover:text-primary transition-colors text-label-md" href="{{ $home }}#funciones">{{ __('landing.nav.features') }}</a>
        <a class="text-text-muted hover:text-primary transition-colors text-label-md" href="{{ $home }}#process">{{ __('landing.nav.scan') }}</a>
        <a class="text-text-muted hover:text-primary transition-colors text-label-md" href="{{ $home }}#pricing">{{ __('landing.nav.pricing') }}</a>
    </div>
    <div class="flex items-center gap-3">
        @auth
            <a href="{{ url('/admin') }}" class="px-5 py-2 rounded-lg bg-primary-container text-on-primary text-label-md hover:opacity-90 transition-opacity font-medium">{{ __('landing.nav.panel') }}</a>
        @else
            <a href="{{ route('login') }}" class="hidden md:inline-flex px-4 py-2 text-text-muted hover:text-primary text-label-md">{{ __('landing.nav.login') }}</a>
            <a href="{{ $registerUrl }}" data-wn-analytics-cta="nav_register" class="px-5 py-2 rounded-lg bg-primary-container text-on-primary text-label-md hover:opacity-90 transition-opacity font-medium">{{ $navCta }}</a>
        @endauth
    </div>
</nav>
