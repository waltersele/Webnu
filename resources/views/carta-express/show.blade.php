<!DOCTYPE html>
<html class="scroll-smooth" lang="es">
<head>
    @include('landing.partials.head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('landing.partials.tailwind-css')
</head>
<body class="bg-background text-on-surface text-body-md">
@php
    $registerUrl = route('register') . '?' . http_build_query(array_merge(['utm_source' => 'webnu', 'utm_medium' => 'carta_express'], $utm ?? []));
@endphp

@include('landing.partials.site-nav', ['registerUrl' => $registerUrl])

<main class="max-w-container-max mx-auto px-margin-mobile md:px-gutter">
    <section class="pt-8 pb-12 md:py-16 max-w-3xl mx-auto text-center">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 border border-primary/20 text-label-sm font-bold uppercase tracking-wider text-primary">Gratis · Sin tarjeta</span>
        <h1 class="font-headline text-[2.25rem] sm:text-headline-xl text-on-surface leading-[1.1] mt-5">Tu carta digital, montada en 1 minuto</h1>
        <p class="text-body-lg text-text-muted mt-5">Escribe el nombre de tu restaurante. Lo buscamos en Google, montamos tu carta con tus platos y precios, y la ves funcionando con su código QR.</p>
    </section>

    @if(! $available)
        <section class="max-w-2xl mx-auto pb-16 text-center">
            <p class="text-text-muted">Esta herramienta no está disponible ahora mismo.</p>
            <a href="{{ $registerUrl }}" class="inline-block mt-6 px-10 py-4 bg-primary text-on-primary font-bold rounded-xl">Crear mi carta gratis</a>
        </section>
    @else
        <section class="max-w-2xl mx-auto pb-12" data-carta-express>
            <form data-ce-search class="p-6 md:p-8 rounded-2xl border border-border-subtle bg-surface-container-lowest space-y-4">
                <div>
                    <label for="ce-name" class="text-label-md block mb-1 font-semibold">Nombre de tu restaurante o bar</label>
                    <input id="ce-name" name="name" required minlength="2" maxlength="120" autocomplete="organization" class="w-full px-4 py-3 rounded-lg border border-border-subtle focus:ring-2 focus:ring-primary focus:border-primary outline-none" placeholder="Ej. Bar La Plaza">
                </div>
                <div>
                    <label for="ce-city" class="text-label-md block mb-1 font-semibold">Ciudad</label>
                    <input id="ce-city" name="city" maxlength="80" autocomplete="address-level2" class="w-full px-4 py-3 rounded-lg border border-border-subtle focus:ring-2 focus:ring-primary focus:border-primary outline-none" placeholder="Ej. Málaga">
                </div>
                <button type="submit" data-wn-analytics-cta="carta_express_search" class="w-full py-4 rounded-xl bg-primary text-on-primary font-bold hover:opacity-90 transition-opacity">Buscar mi restaurante</button>
                <p class="text-label-sm text-text-muted text-center">Buscamos tu local en Google y leemos la carta de tu web. Tu carta queda en borrador hasta que te la quedes.</p>
            </form>

            <p data-ce-status class="text-center text-text-muted mt-6" role="status" hidden></p>
            <div data-ce-results class="space-y-3 mt-6" hidden></div>
            {{-- Sugerencias de búsqueda de Google: obligatorias al usar la búsqueda de Google con Gemini. Aisladas, sin scripts. --}}
            <div data-ce-attribution class="mt-4" hidden>
                <iframe data-ce-attribution-frame title="Resultados de la búsqueda de Google" sandbox="allow-popups allow-popups-to-escape-sandbox" style="width:100%;height:64px;border:0"></iframe>
            </div>

            <div data-ce-done class="mt-8 text-center" hidden>
                <h2 class="font-headline text-headline-lg">¡Tu carta ya está montada!</h2>
                <p class="text-text-muted mt-2" data-ce-done-text></p>
                <div class="mt-6 mx-auto rounded-[2rem] border border-border-subtle overflow-hidden bg-surface-container-lowest" style="max-width:380px;height:640px">
                    <iframe data-ce-frame title="Vista previa de tu carta" style="width:100%;height:100%;border:0" loading="lazy"></iframe>
                </div>
                <div class="flex flex-col sm:flex-row justify-center gap-4 mt-6">
                    <a data-ce-claim data-wn-analytics-cta="carta_express_claim" class="px-10 py-4 bg-primary text-on-primary font-bold rounded-xl hover:opacity-90 transition-opacity">Quedármela gratis</a>
                    <a data-ce-open target="_blank" rel="noopener" class="px-10 py-4 border border-border-subtle rounded-xl font-bold hover:bg-surface-container-low transition-colors">Abrir en el móvil</a>
                </div>
                <p class="text-label-sm text-text-muted mt-4">Al quedártela tienes {{ (int) config('plans.trial_days', 14) }} días de Pro gratis: vídeos, idiomas y sin la marca Webnu.</p>
            </div>

            <div data-ce-nomenu class="mt-8 p-6 rounded-2xl bg-surface-container-low text-center" hidden>
                <h2 class="font-headline text-headline-md">No encontramos tu carta en tu web</h2>
                <p class="text-text-muted mt-2">Haz una foto a tu carta o sube el PDF y nuestra IA la monta por ti en un momento.</p>
                <a href="{{ $registerUrl }}" data-wn-analytics-cta="carta_express_upload" class="inline-block mt-6 px-10 py-4 bg-primary text-on-primary font-bold rounded-xl">Subir mi carta gratis</a>
            </div>
        </section>
    @endif
</main>

<footer class="bg-surface border-t border-border-subtle">
    <div class="max-w-container-max mx-auto px-margin-mobile md:px-gutter py-10 flex flex-col md:flex-row justify-between gap-6 text-text-muted text-sm">
        <p>© {{ date('Y') }} Webnu.es</p>
        <div class="flex flex-wrap gap-6">
            <a href="{{ route('legal.privacy') }}" class="hover:text-primary">Política de privacidad</a>
            <a href="{{ route('legal.terms') }}" class="hover:text-primary">Términos y condiciones</a>
        </div>
    </div>
</footer>

@if($available)
<script>
(function () {
    const root = document.querySelector('[data-carta-express]');
    if (!root) return;
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const $ = (sel) => root.querySelector(sel);
    const status = $('[data-ce-status]');
    const results = $('[data-ce-results]');

    function say(text) { status.textContent = text; status.hidden = !text; }
    async function post(url, body) {
        const res = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(body) });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || 'Algo ha fallado. Prueba otra vez.');
        return data;
    }
    function track(name) { try { window.plausible && window.plausible(name); } catch (e) {} }

    $('[data-ce-search]').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const form = ev.currentTarget;
        $('[data-ce-done]').hidden = true; $('[data-ce-nomenu]').hidden = true; results.hidden = true; results.innerHTML = '';
        $('[data-ce-attribution]').hidden = true;
        say('Buscando tu restaurante en Google…');
        track('carta_express_search');
        try {
            const data = await post(@json(route('carta-express.search')), { name: form.name.value, city: form.city.value });
            if (!data.results.length) { say('No lo encontramos. Revisa el nombre o la ciudad.'); return; }
            say('¿Cuál es tu restaurante?');
            data.results.forEach((r) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'w-full text-left p-5 rounded-xl border border-border-subtle hover:bg-surface-container-low transition-colors';
                b.innerHTML = '<span class="font-headline text-headline-sm block"></span><span class="text-text-muted text-sm block mt-1"></span>';
                b.children[0].textContent = r.name;
                b.children[1].textContent = [r.address, r.website_host || 'Sin web propia'].filter(Boolean).join(' · ');
                b.addEventListener('click', () => build(r));
                results.appendChild(b);
            });
            results.hidden = false;
            if (data.attribution_html) {
                $('[data-ce-attribution-frame]').srcdoc = data.attribution_html;
                $('[data-ce-attribution]').hidden = false;
            }
        } catch (e) { say(e.message); }
    });

    async function build(r) {
        results.hidden = true;
        $('[data-ce-attribution]').hidden = true;
        say('Montando la carta de ' + r.name + '… (puede tardar hasta un minuto)');
        track('carta_express_build');
        try {
            const data = await post(@json(route('carta-express.build')), { id: r.id });
            say('');
            if (data.status === 'no_menu') { $('[data-ce-nomenu]').hidden = false; return; }
            $('[data-ce-done-text]').textContent = data.products + ' platos de ' + data.name + ', listos con su QR.';
            $('[data-ce-frame]').src = data.public_url;
            $('[data-ce-claim]').href = data.claim_url;
            $('[data-ce-open]').href = data.public_url;
            $('[data-ce-done]').hidden = false;
            track('carta_express_ready');
        } catch (e) { say(e.message); }
    }
})();
</script>
@endif
</body>
</html>
