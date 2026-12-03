<!DOCTYPE html>
<html class="scroll-smooth" lang="es">
<head>
    @include('landing.partials.head')
    @php
        $registerUrl = route('register') . '?utm_source=webnu&utm_medium=landing&utm_campaign=asistente-ia';
        $examples = [
            'Sube 50 céntimos todos los cafés.',
            'Añade «Croquetas de jamón» a Entrantes por 8,50 €, con gluten, huevo y lácteos.',
            'Crea una sección «Postres caseros» con tarta de queso y flan.',
            'Prepárame la carta de Navidad con estos platos: …',
            '¿Qué platos no tienen foto ni descripción?',
        ];
        $faq = [
            ['q' => '¿La IA puede cambiar mi carta sin que yo lo sepa?', 'a' => 'No. La IA solo crea borradores. Cada cambio aparece en tu panel, en Propuestas, y solo se aplica cuando tú pulsas Aceptar.'],
            ['q' => '¿Qué plan necesito?', 'a' => 'El asistente está incluido en los planes Pro y Plus de Webnu. Además necesitas una cuenta en el asistente que uses (Claude, ChatGPT o Gemini), con su propio plan.'],
            ['q' => '¿Qué datos ve la IA?', 'a' => 'Solo las cartas de tu cuenta: secciones, platos, precios y alérgenos. No ve tu contraseña ni tus datos de pago, y puedes desconectarla cuando quieras desde el propio asistente.'],
            ['q' => '¿Funciona con Gemini?', 'a' => 'Google solo permite por ahora conectar servidores propios en la web de Gemini para cuentas personales en Estados Unidos. Desde España puedes usar Claude o ChatGPT.'],
            ['q' => '¿Tengo que instalar algo?', 'a' => 'No. Pegas una dirección en tu asistente, inicias sesión en Webnu y autorizas. Tarda un par de minutos.'],
        ];
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'WebPage', 'name' => $pageTitle, 'url' => $canonicalUrl, 'description' => $metaDescription],
                ['@type' => 'FAQPage', 'mainEntity' => collect($faq)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all()],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @include('landing.partials.tailwind-css')
</head>
<body class="bg-background text-on-surface text-body-md">

@include('landing.partials.site-nav', ['registerUrl' => $registerUrl])

<main class="max-w-container-max mx-auto px-margin-mobile md:px-gutter">
    <section class="pt-8 pb-10 md:py-16 max-w-3xl">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 border border-primary/20 text-label-sm font-bold uppercase tracking-wider text-primary">Nuevo · Planes Pro y Plus</span>
        <h1 class="font-headline text-[2.25rem] sm:text-headline-xl text-on-surface leading-[1.1] mt-5">Cambia tu carta hablando con tu IA</h1>
        <p class="text-body-lg text-text-muted mt-5">Conecta Webnu con Claude, ChatGPT o Gemini y pídele los cambios como se los pedirías a un camarero: «sube los cafés 50 céntimos», «añade la tarta de queso a postres». La IA prepara el cambio y tú lo apruebas con un clic.</p>
    </section>

    <section class="pb-12 grid gap-6 md:grid-cols-3">
        <div class="rounded-2xl border border-border-subtle bg-surface p-6">
            <h2 class="font-headline text-headline-md mb-2">1. Conecta</h2>
            <p class="text-text-muted">Pegas la dirección de Webnu en tu asistente, entras con tu cuenta y autorizas. Un par de minutos, sin instalar nada.</p>
        </div>
        <div class="rounded-2xl border border-border-subtle bg-surface p-6">
            <h2 class="font-headline text-headline-md mb-2">2. Pide</h2>
            <p class="text-text-muted">Escribe o dicta lo que quieres cambiar. La IA lee tu carta, prepara el cambio y te lo resume.</p>
        </div>
        <div class="rounded-2xl border border-border-subtle bg-surface p-6">
            <h2 class="font-headline text-headline-md mb-2">3. Aprueba</h2>
            <p class="text-text-muted">El cambio te espera en tu panel, en <strong>Propuestas</strong>. Nada se publica hasta que pulsas Aceptar.</p>
        </div>
    </section>

    <section class="pb-12 max-w-3xl">
        <h2 class="font-headline text-headline-lg mb-4">Cosas que le puedes pedir</h2>
        <ul class="space-y-2">
            @foreach ($examples as $example)
                <li class="rounded-xl bg-surface border border-border-subtle px-4 py-3">«{{ $example }}»</li>
            @endforeach
        </ul>
    </section>

    <section id="pasos" class="pb-12 max-w-3xl" style="scroll-margin-top:6rem">
        <h2 class="font-headline text-headline-lg mb-2">Cómo conectarlo, paso a paso</h2>
        <p class="text-text-muted mb-4">Necesitas una cuenta de Webnu con plan <strong>Pro o Plus</strong> y una cuenta en tu asistente.</p>
        @include('asistente-ia.partials.guide', ['mcpUrl' => $mcpUrl])
    </section>

    <section class="pb-12 max-w-3xl">
        <h2 class="font-headline text-headline-lg mb-4">Tu carta, siempre bajo tu control</h2>
        <ul class="list-disc pl-5 space-y-2 text-text-muted">
            <li>La IA <strong>no cambia nada por su cuenta</strong>: crea borradores que tú aceptas o descartas en Propuestas.</li>
            <li>Solo ve <strong>las cartas de tu cuenta</strong>. No ve tu contraseña ni tus datos de pago.</li>
            <li>Puedes desconectarla cuando quieras desde los ajustes de tu asistente.</li>
        </ul>
    </section>

    <section class="pb-12 max-w-3xl">
        <h2 class="font-headline text-headline-lg mb-4">Preguntas frecuentes</h2>
        <div class="space-y-4">
            @foreach ($faq as $item)
                <div>
                    <h3 class="font-semibold">{{ $item['q'] }}</h3>
                    <p class="text-text-muted mt-2">{{ $item['a'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="py-12 md:py-16 mb-12">
        <div class="bg-primary rounded-[2rem] p-8 md:p-16 text-center text-on-primary">
            <h2 class="font-headline text-headline-xl mb-6">¿Aún no tienes tu carta en Webnu?</h2>
            <p class="text-body-lg mb-8 opacity-90 max-w-xl mx-auto">Haz una foto a tu carta y la tienes digital, con alérgenos, fotos y código QR. Empieza gratis; el asistente de IA está en Pro y Plus.</p>
            <a href="{{ $registerUrl }}" data-wn-analytics-cta="asistente_ia_footer_register" class="inline-block px-10 py-4 bg-white text-primary font-bold rounded-xl hover:opacity-90 transition-opacity">Crear mi carta gratis</a>
        </div>
    </section>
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
