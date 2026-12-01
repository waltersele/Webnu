<!DOCTYPE html>
<html class="scroll-smooth" lang="es">
<head>
    @include('landing.partials.head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $registerUrl = route('register') . '?utm_source=webnu&utm_medium=tool&utm_campaign=carta-alergenos';
        $faq = [
            ['q' => '¿Es gratis?', 'a' => 'Sí. Creas la carta de alérgenos y descargas el PDF gratis, sin registrarte. El PDF lleva una línea con la marca Webnu.'],
            ['q' => '¿Qué alérgenos hay que indicar?', 'a' => 'Los 14 del Reglamento (UE) 1169/2011: gluten, crustáceos, huevos, pescado, cacahuetes, soja, lácteos, frutos secos, apio, mostaza, sésamo, sulfitos, altramuces y moluscos.'],
            ['q' => '¿Para qué sirve el código QR del PDF?', 'a' => 'El cliente lo escanea y ve tu carta con sus alérgenos en el móvil. La versión online se guarda ' . $retentionDays . ' días; si te la quedas (registro gratis), se queda para siempre.'],
            ['q' => '¿Puedo cambiar la carta después?', 'a' => 'Si te la quedas como carta digital, la editas cuando quieras desde tu panel y el QR muestra siempre la versión al día. Si solo descargas el PDF, vuelve a generarlo con los cambios.'],
            ['q' => '¿Es obligatoria la carta de alérgenos?', 'a' => 'Bares y restaurantes deben informar de los 14 alérgenos de sus platos. En España, el Real Decreto 126/2015 permite hacerlo por escrito (en la carta, un cartel o una tabla) o de palabra, siempre que la información esté también por escrito y el cliente pueda consultarla.'],
        ];
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'WebApplication', 'name' => 'Generador de carta de alérgenos', 'url' => $canonicalUrl, 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'description' => $metaDescription, 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR']],
                ['@type' => 'FAQPage', 'mainEntity' => collect($faq)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all()],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @include('landing.partials.tailwind-css')
    <style>
        .ae-dish { border: 1px solid #e2e8f0; border-radius: 1rem; padding: 1rem; background: #fff; }
        .ae-inputs { display: grid; grid-template-columns: 1fr; gap: .5rem; }
        @media (min-width: 640px) { .ae-inputs { grid-template-columns: 2fr 1fr auto; } }
        .ae-input { width: 100%; padding: .65rem .85rem; border: 1px solid #cbd5e1; border-radius: .6rem; font: inherit; }
        .ae-chips { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .75rem; }
        .ae-chip { display: inline-flex; align-items: center; gap: .3rem; padding: .3rem .6rem .3rem .35rem; border: 1px solid #e2e8f0; border-radius: 999px; background: #f8fafc; font-size: .8rem; cursor: pointer; color: #334155; }
        .ae-chip img { width: 22px; height: 22px; }
        .ae-chip[aria-pressed="true"] { border-color: var(--ae-color); background: color-mix(in srgb, var(--ae-color) 14%, #fff); color: #0f172a; font-weight: 600; }
        .ae-remove { justify-self: end; background: none; border: 0; color: #94a3b8; cursor: pointer; font-size: .85rem; padding: .4rem; }
        .ae-remove:hover { color: #dc2626; }
        #generador, [data-ae-done] { scroll-margin-top: 6rem; }
        .ae-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
        @media (min-width: 768px) { .ae-grid { grid-template-columns: repeat(7, minmax(0, 1fr)); } }
        .ae-grid figure { margin: 0; text-align: center; font-size: .85rem; }
        .ae-grid img { width: 44px; height: 44px; margin: 0 auto .35rem; }
    </style>
</head>
<body class="bg-background text-on-surface text-body-md">

@include('landing.partials.site-nav', ['registerUrl' => $registerUrl])

<main class="max-w-container-max mx-auto px-margin-mobile md:px-gutter">
    <section class="pt-8 pb-12 md:py-16 max-w-3xl">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 border border-primary/20 text-label-sm font-bold uppercase tracking-wider text-primary">Gratis · Sin registro · PDF con QR</span>
        <h1 class="font-headline text-[2.25rem] sm:text-headline-xl text-on-surface leading-[1.1] mt-5">Carta de alérgenos gratis para tu bar o restaurante</h1>
        <p class="text-body-lg text-text-muted mt-5">Escribe tus platos, marca cuáles de los 14 alérgenos lleva cada uno y descarga tu tabla de alérgenos en PDF, lista para imprimir y con un código QR para verla en el móvil.</p>
        <p class="text-label-md text-text-muted mt-4">¿Prefieres tener toda tu carta en el móvil de tus clientes? <a href="{{ $registerUrl }}" data-wn-analytics-cta="carta_alergenos_hero_register" class="text-primary font-semibold hover:opacity-90">Crea tu carta digital gratis →</a></p>
    </section>

    <section id="generador" class="pb-12 max-w-3xl" data-allergen-tool>
        <form data-ae-form class="space-y-4">
            <div>
                <label for="ae-restaurant" class="text-label-md block mb-1 font-semibold">Nombre de tu bar o restaurante</label>
                <input id="ae-restaurant" name="restaurant_name" required minlength="2" maxlength="120" class="ae-input" placeholder="Ej. Bar La Plaza" autocomplete="organization">
            </div>

            <div data-ae-dishes class="space-y-3"></div>

            <button type="button" data-ae-add class="w-full py-3 rounded-xl border border-border-subtle font-bold hover:bg-surface-container-low transition-colors">+ Añadir plato</button>

            <button type="submit" data-wn-analytics-cta="carta_alergenos_create" class="w-full py-4 rounded-xl bg-primary text-on-primary font-bold hover:opacity-90 transition-opacity">Crear mi carta de alérgenos</button>
            <p class="text-label-sm text-text-muted text-center">Gratis y sin registro. Hasta {{ $maxDishes }} platos.</p>
        </form>

        <p data-ae-status class="text-center text-text-muted mt-6" role="status" hidden></p>

        <div data-ae-done class="mt-8 p-6 md:p-8 rounded-2xl border-2 border-primary bg-primary/10 text-center" hidden>
            <h2 class="font-headline text-headline-lg">¡Tu carta de alérgenos está lista!</h2>
            <div class="flex flex-col sm:flex-row justify-center gap-4 mt-6">
                <a data-ae-pdf data-wn-analytics-cta="carta_alergenos_pdf" class="px-10 py-4 bg-primary text-on-primary font-bold rounded-xl hover:opacity-90 transition-opacity">Descargar PDF</a>
                <a data-ae-public target="_blank" rel="noopener" class="px-10 py-4 border border-border-subtle rounded-xl font-bold hover:bg-surface-container-low transition-colors">Verla en el móvil</a>
            </div>
            <div class="mt-8 p-6 rounded-2xl bg-surface-container-lowest">
                <h3 class="font-headline text-headline-md">Conviértela en tu carta digital, gratis</h3>
                <p class="text-text-muted mt-2">Añade precios y fotos, cámbiala cuando quieras sin reimprimir y tu QR siempre mostrará la carta al día. Con {{ $trialDays }} días de Pro de regalo: vídeos, idiomas y sin la marca Webnu.</p>
                <a data-ae-claim data-wn-analytics-cta="carta_alergenos_claim" class="inline-block mt-6 px-10 py-4 bg-primary text-on-primary font-bold rounded-xl hover:opacity-90 transition-opacity">Quedármela gratis</a>
            </div>
        </div>
    </section>

    <section class="py-12 md:py-16">
        <h2 class="font-headline text-headline-lg md:text-headline-xl mb-8">Los 14 alérgenos que debes indicar</h2>
        <div class="ae-grid">
            @foreach($catalog as $slug => $item)
                <figure>
                    <img src="{{ asset('img/alergenos/' . $slug . '.svg') }}" alt="" loading="lazy" width="44" height="44">
                    <figcaption>{{ $item['name'] }}</figcaption>
                </figure>
            @endforeach
        </div>
    </section>

    <section class="py-12 md:py-16 max-w-3xl">
        <h2 class="font-headline text-headline-lg md:text-headline-xl mb-6">¿Es obligatoria la carta de alérgenos?</h2>
        <div class="space-y-4 text-body-lg text-text-muted">
            <p>El Reglamento (UE) 1169/2011 obliga a informar al cliente de los 14 alérgenos que contiene cada plato. En España, el Real Decreto 126/2015 regula cómo hacerlo en los alimentos que no van envasados, como los platos de un bar o un restaurante.</p>
            <p>La información puede darse por escrito, en la carta, en un cartel o en una tabla de alérgenos, o de palabra, siempre que también esté por escrito y el cliente pueda consultarla. Una tabla de alérgenos impresa y a la vista cubre lo segundo.</p>
            <p class="text-label-sm">Información orientativa. Para tu caso concreto, consulta con tu asesor o con la autoridad sanitaria de tu comunidad.</p>
        </div>
    </section>

    <section class="py-12 md:py-16">
        <h2 class="font-headline text-headline-lg md:text-headline-xl mb-8">Cómo funciona</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach(['Escribe el nombre de tus platos.', 'Toca los alérgenos que lleva cada uno.', 'Descarga el PDF, imprímelo y deja el QR en las mesas.'] as $i => $step)
                <div class="p-6 rounded-2xl bg-surface-container-low flex items-start gap-4">
                    <span class="inline-flex items-center justify-center w-12 h-12 shrink-0 rounded-full bg-primary text-on-primary font-bold">{{ $i + 1 }}</span>
                    <p class="text-body-lg">{{ $step }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="py-12 md:py-16 max-w-3xl">
        <h2 class="font-headline text-headline-lg md:text-headline-xl mb-8">Preguntas frecuentes</h2>
        <div class="space-y-3">
            @foreach($faq as $item)
                <div class="border border-border-subtle rounded-xl p-5">
                    <h3 class="font-headline text-headline-md">{{ $item['q'] }}</h3>
                    <p class="text-text-muted mt-2">{{ $item['a'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="py-12 md:py-16 mb-12">
        <div class="bg-primary rounded-[2rem] p-8 md:p-16 text-center text-on-primary">
            <h2 class="font-headline text-headline-xl mb-6">Y tu carta entera, en el móvil de tus clientes</h2>
            <p class="text-body-lg mb-8 opacity-90 max-w-xl mx-auto">Haz una foto a tu carta y la tienes digital, con sus alérgenos, fotos y código QR. Cambia precios cuando quieras, sin reimprimir. Gratis y sin tarjeta.</p>
            <a href="{{ $registerUrl }}" data-wn-analytics-cta="carta_alergenos_footer_register" class="inline-block px-10 py-4 bg-white text-primary font-bold rounded-xl hover:opacity-90 transition-opacity">Crear mi carta digital gratis</a>
        </div>
    </section>

    <section class="pb-12">
        <h2 class="font-headline text-headline-md mb-4">También te puede interesar</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ url('/') }}" class="px-4 py-2 rounded-full border border-border-subtle hover:text-primary">Carta digital QR para restaurantes</a>
            <a href="{{ url('/traducir-carta-restaurante') }}" class="px-4 py-2 rounded-full border border-border-subtle hover:text-primary">Traducir la carta del restaurante</a>
            <a href="{{ url('/es/blog/gestion-de-alergenos-carta-restaurante') }}" class="px-4 py-2 rounded-full border border-border-subtle hover:text-primary">Cómo gestionar los alérgenos en tu restaurante</a>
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

@php
    $catalogJs = [];
    foreach ($catalog as $slug => $a) {
        $catalogJs[] = ['slug' => $slug, 'name' => $a['name'], 'color' => $a['color'], 'icon' => asset('img/alergenos/' . $slug . '.svg')];
    }
@endphp
<script>
(function () {
    const root = document.querySelector('[data-allergen-tool]');
    if (!root) return;
    const catalog = {!! json_encode($catalogJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};
    const maxDishes = {{ (int) $maxDishes }};
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const list = root.querySelector('[data-ae-dishes]');
    const status = root.querySelector('[data-ae-status]');
    const say = (t) => { status.textContent = t; status.hidden = !t; };
    const track = (n) => { try { window.plausible && window.plausible(n); } catch (e) {} };

    function addDish(focus) {
        if (list.children.length >= maxDishes) { say('Has llegado al máximo de ' + maxDishes + ' platos.'); return; }
        const n = list.children.length + 1;
        const row = document.createElement('div');
        row.className = 'ae-dish';
        row.innerHTML = '<div class="ae-inputs">'
            + '<input class="ae-input" data-name maxlength="160" aria-label="Plato ' + n + '" placeholder="Plato (ej. Croquetas de jamón)">'
            + '<input class="ae-input" data-section maxlength="80" aria-label="Sección del plato ' + n + '" placeholder="Sección (opcional)">'
            + '<button type="button" class="ae-remove" data-remove aria-label="Quitar plato">Quitar</button></div>'
            + '<div class="ae-chips"></div>';
        const chips = row.querySelector('.ae-chips');
        catalog.forEach((a) => {
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'ae-chip'; b.dataset.slug = a.slug;
            b.setAttribute('aria-pressed', 'false');
            b.style.setProperty('--ae-color', a.color);
            b.innerHTML = '<img alt="" width="22" height="22"><span></span>';
            b.querySelector('img').src = a.icon;
            b.querySelector('span').textContent = a.name;
            b.addEventListener('click', () => b.setAttribute('aria-pressed', b.getAttribute('aria-pressed') === 'true' ? 'false' : 'true'));
            chips.appendChild(b);
        });
        row.querySelector('[data-remove]').addEventListener('click', () => { row.remove(); if (!list.children.length) addDish(); });
        const prev = list.lastElementChild;
        if (prev) row.querySelector('[data-section]').value = prev.querySelector('[data-section]').value;
        list.appendChild(row);
        if (focus) row.querySelector('[data-name]').focus();
    }

    for (let i = 0; i < 3; i++) addDish(false);
    root.querySelector('[data-ae-add]').addEventListener('click', () => addDish(true));

    root.querySelector('[data-ae-form]').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const dishes = [...list.children].map((row) => ({
            name: row.querySelector('[data-name]').value.trim(),
            section: row.querySelector('[data-section]').value.trim(),
            allergens: [...row.querySelectorAll('.ae-chip[aria-pressed="true"]')].map((b) => b.dataset.slug),
        })).filter((d) => d.name);
        if (!dishes.length) { say('Escribe al menos un plato.'); return; }
        say('Creando tu carta de alérgenos…');
        track('carta_alergenos_create');
        try {
            const res = await fetch(@json(route('carta-alergenos.create')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ restaurant_name: ev.currentTarget.restaurant_name.value, dishes }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'Algo ha fallado. Prueba otra vez.');
            say('');
            root.querySelector('[data-ae-pdf]').href = data.pdf_url;
            root.querySelector('[data-ae-public]').href = data.public_url;
            root.querySelector('[data-ae-claim]').href = data.claim_url;
            const done = root.querySelector('[data-ae-done]');
            done.hidden = false;
            done.scrollIntoView({ behavior: 'smooth', block: 'center' });
            track('carta_alergenos_ready');
        } catch (e) { say(e.message); }
    });
})();
</script>
</body>
</html>
