<!DOCTYPE html>
<html class="scroll-smooth" lang="es">
<head>
    @include('landing.partials.head')
    @php
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebPage',
                    'name' => $page['title'],
                    'url' => $canonicalUrl,
                    'description' => $page['description'],
                ],
                [
                    '@type' => 'SoftwareApplication',
                    'name' => 'Webnu',
                    'applicationCategory' => 'BusinessApplication',
                    'operatingSystem' => 'Web',
                    'url' => url('/'),
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => collect($page['faq'] ?? [])->map(fn ($f) => [
                        '@type' => 'Question',
                        'name' => $f['q'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                    ])->values()->all(),
                ],
            ],
        ];
        $registerUrl = route('register') . '?utm_source=webnu&utm_medium=landing&utm_campaign=' . $slug;
        $demoUrl = url('/carta/demo');
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @include('landing.partials.tailwind-css')
</head>
<body class="bg-background text-on-surface text-body-md" data-seo-landing="{{ $slug }}">

<nav class="sticky top-0 z-50 flex justify-between items-center w-full px-margin-mobile md:px-gutter max-w-container-max mx-auto h-20 bg-surface-container-lowest border-b border-border-subtle">
    <a href="{{ url('/') }}" class="inline-flex items-center shrink-0" title="Webnu">
        @include('partials.brand-logo', ['brandKey' => 'logo', 'brandClass' => 'landing-brand-logo'])
    </a>
    <div class="flex items-center gap-3">
        <a href="{{ route('login') }}" class="hidden md:inline-flex px-4 py-2 text-text-muted hover:text-primary text-label-md">Iniciar sesión</a>
        <a href="{{ $registerUrl }}" data-wn-analytics-cta="seo_nav_register" class="px-5 py-2 rounded-lg bg-primary-container text-on-primary text-label-md hover:opacity-90 transition-opacity font-medium">Crear mi carta gratis</a>
    </div>
</nav>

<main class="max-w-container-max mx-auto px-margin-mobile md:px-gutter">
    <section class="pt-8 pb-12 md:py-24 max-w-3xl">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 border border-primary/20 text-label-sm font-bold uppercase tracking-wider text-primary">
            {{ $page['eyebrow'] }}
        </span>
        <h1 class="font-headline text-[2.25rem] sm:text-headline-xl text-on-surface leading-[1.1] mt-5">{{ $page['h1'] }}</h1>
        <p class="text-body-lg text-text-muted mt-5 max-w-2xl">{{ $page['lead'] }}</p>
        <div class="flex flex-col sm:flex-row gap-4 mt-8">
            <a href="{{ $registerUrl }}" data-wn-analytics-cta="seo_hero_register" class="px-10 py-4 bg-primary text-on-primary font-bold rounded-xl hover:opacity-90 transition-opacity text-center">Crear mi carta gratis</a>
            <a href="{{ $demoUrl }}" data-wn-analytics-cta="seo_hero_demo" target="_blank" rel="noopener" class="px-10 py-4 border border-border-subtle rounded-xl font-bold hover:bg-surface-container-low transition-colors text-center">Ver una carta de ejemplo</a>
        </div>
        <p class="text-label-sm text-text-muted mt-4">Sin tarjeta · Plan gratis para siempre · {{ $trialDays }} días de Pro de regalo</p>
    </section>

    <section class="py-12 md:py-16">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($page['benefits'] as $benefit)
                <div class="p-6 rounded-2xl border border-border-subtle bg-surface-container-lowest">
                    <span class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-primary/10 text-primary">
                        <span class="material-symbols-outlined">{{ $benefit['icon'] }}</span>
                    </span>
                    <h2 class="font-headline text-headline-sm mt-4">{{ $benefit['title'] }}</h2>
                    <p class="text-text-muted mt-2">{{ $benefit['text'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    @if(!empty($page['steps']))
        <section class="py-12 md:py-16">
            <h2 class="font-headline text-headline-lg md:text-headline-xl mb-8">Cómo empezar</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($page['steps'] as $i => $step)
                    <div class="p-6 rounded-2xl bg-surface-container-low flex items-start gap-4">
                        <span class="inline-flex items-center justify-center w-12 h-12 shrink-0 rounded-full bg-primary text-on-primary font-bold">{{ $i + 1 }}</span>
                        <p class="text-body-lg">{{ $step }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="py-12 md:py-16">
        <h2 class="font-headline text-headline-lg md:text-headline-xl mb-8">Planes</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="p-6 md:p-8 rounded-2xl border border-border-subtle">
                <h3 class="font-headline text-headline-md">Free</h3>
                <p class="font-headline text-headline-xl mt-2">0 €</p>
                <p class="text-text-muted mt-2">1 carta y 1 menú, platos ilimitados, fotos, alérgenos y código QR. Para siempre.</p>
            </div>
            <div class="p-6 md:p-8 rounded-2xl border-2 border-primary bg-primary/10">
                <h3 class="font-headline text-headline-md">Pro</h3>
                <p class="font-headline text-headline-xl mt-2">9,90 € <span class="text-body-md text-text-muted">/mes</span></p>
                <p class="text-text-muted mt-2">Vídeos en los platos, carta en 2 idiomas más, PDF, hasta 5 cartas y sin la marca Webnu.</p>
                <p class="text-label-sm text-primary font-semibold mt-3">{{ $trialDays }} días gratis al registrarte</p>
            </div>
            <div class="p-6 md:p-8 rounded-2xl border border-border-subtle">
                <h3 class="font-headline text-headline-md">Plus</h3>
                <p class="font-headline text-headline-xl mt-2">19,90 € <span class="text-body-md text-text-muted">/mes</span></p>
                <p class="text-text-muted mt-2">Todo lo de Pro, idiomas y cartas sin límite y tu carta en una pantalla TV del local.</p>
            </div>
        </div>
        <p class="text-label-sm text-text-muted mt-4">Precios sin IVA. Sin permanencia.</p>
    </section>

    @if(!empty($page['faq']))
        <section class="py-12 md:py-16 max-w-3xl">
            <h2 class="font-headline text-headline-lg md:text-headline-xl mb-8">Preguntas frecuentes</h2>
            <div class="space-y-3">
                @foreach($page['faq'] as $faq)
                    <div class="border border-border-subtle rounded-xl p-5">
                        <h3 class="font-headline text-headline-md">{{ $faq['q'] }}</h3>
                        <p class="text-text-muted mt-2">{{ $faq['a'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="py-12 md:py-16 mb-12">
        <div class="bg-primary rounded-[2rem] p-8 md:p-16 text-center text-on-primary">
            <h2 class="font-headline text-headline-xl mb-6">Tu carta digital, hoy mismo</h2>
            <p class="text-body-lg mb-8 opacity-90 max-w-xl mx-auto">Crea tu cuenta gratis y sube tu carta. Sin tarjeta.</p>
            <a href="{{ $registerUrl }}" data-wn-analytics-cta="seo_footer_register" class="inline-block px-10 py-4 bg-white text-primary font-bold rounded-xl hover:opacity-90 transition-opacity">Crear mi carta gratis</a>
        </div>
    </section>

    @if(!empty($links))
        <section class="pb-12">
            <h2 class="font-headline text-headline-md mb-4">También te puede interesar</h2>
            <div class="flex flex-wrap gap-3">
                @foreach($links as $link)
                    <a href="{{ url($link['url']) }}" class="px-4 py-2 rounded-full border border-border-subtle hover:text-primary">{{ $link['label'] }}</a>
                @endforeach
            </div>
        </section>
    @endif
</main>

<footer class="bg-surface border-t border-border-subtle">
    <div class="max-w-container-max mx-auto px-margin-mobile md:px-gutter py-10 flex flex-col md:flex-row justify-between gap-6 text-text-muted text-sm">
        <p>© {{ date('Y') }} Webnu.es</p>
        <div class="flex flex-wrap gap-6">
            <a href="{{ route('blog.hub') }}" class="hover:text-primary">Blog</a>
            <a href="{{ route('legal.privacy') }}" class="hover:text-primary">Política de privacidad</a>
            <a href="{{ route('legal.terms') }}" class="hover:text-primary">Términos y condiciones</a>
            <a href="#" data-manage-cookies class="hover:text-primary">Gestionar cookies</a>
        </div>
    </div>
</footer>
</body>
</html>
