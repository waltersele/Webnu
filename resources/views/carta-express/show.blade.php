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
                @if (!empty($captchaSiteKey))
                    <div class="cf-turnstile" data-sitekey="{{ $captchaSiteKey }}" data-size="flexible" data-appearance="interaction-only" data-language="es"></div>
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                @endif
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
                <p class="mt-3 mx-auto max-w-md text-sm rounded-xl bg-surface-container-low px-4 py-3" data-ce-missing hidden></p>
                <p class="text-label-sm text-text-muted mt-2"><span data-ce-from></span>¿No son tus platos? <button type="button" data-ce-show-upload data-wn-analytics-cta="carta_express_wrong_menu" class="text-primary font-semibold underline">Haz una foto a tu carta</button> y la montamos con IA.</p>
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
                <h2 class="font-headline text-headline-md" data-ce-nomenu-title>No encontramos tu carta en tu web</h2>
                <p class="text-text-muted mt-2"><span data-ce-nomenu-external></span>Hazle una foto o sube el PDF y nuestra IA la monta ahora mismo. Si tiene varias páginas, añade hasta 4 fotos.</p>
                <div class="flex flex-col sm:flex-row justify-center gap-3 mt-6">
                    <label class="px-8 py-4 bg-primary text-on-primary font-bold rounded-xl cursor-pointer">
                        Hacer foto a mi carta
                        <input type="file" accept="image/*" capture="environment" data-ce-camera class="ce-file">
                    </label>
                    <label class="px-8 py-4 border border-border-subtle rounded-xl font-bold cursor-pointer hover:bg-surface-container-lowest">
                        Subir fotos o PDF
                        <input type="file" accept="image/*,application/pdf" multiple data-ce-files class="ce-file">
                    </label>
                </div>
                <ul data-ce-picked class="ce-picked" hidden></ul>
                <button type="button" data-ce-upload class="mt-4 px-10 py-4 bg-primary text-on-primary font-bold rounded-xl disabled:opacity-50" hidden>Montar mi carta</button>
                <p class="text-label-sm text-text-muted mt-4">Usamos las fotos solo para leer tu carta y no las guardamos.</p>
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
<style>
    .ce-card { display: grid; grid-template-columns: 72px 1fr; gap: 12px 16px; align-items: center; padding: 16px; border: 1px solid #e2e8f0; border-radius: 16px; background: #fff; }
    .ce-card__media { width: 72px; height: 72px; border-radius: 12px; overflow: hidden; background: #eef2ff; display: flex; align-items: center; justify-content: center; }
    .ce-card__media img { width: 100%; height: 100%; object-fit: cover; }
    .ce-card__media--initial { font-weight: 700; font-size: 28px; color: #4f46e5; }
    .ce-card__name { font-weight: 700; font-size: 1.05rem; margin: 0; color: #0f172a; }
    .ce-card__meta { margin: 2px 0 0; color: #64748b; font-size: .9rem; }
    .ce-card__links { margin: 6px 0 0; display: flex; flex-wrap: wrap; gap: 4px 14px; font-size: .85rem; }
    .ce-card__links a { color: #2563eb; font-weight: 600; }
    .ce-card__nolink { color: #94a3b8; }
    .ce-card__pick { grid-column: 1 / -1; padding: 12px; border-radius: 12px; border: 0; background: #1d4ed8; color: #fff; font-weight: 700; cursor: pointer; }
    .ce-card__pick:hover { opacity: .9; }
    .ce-file { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; }
    .ce-picked { list-style: none; padding: 0; margin: 16px auto 0; max-width: 420px; text-align: left; }
    .ce-picked li { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 10px; background: #fff; border: 1px solid #e2e8f0; margin-top: 6px; font-size: 14px; }
    .ce-picked button { border: 0; background: transparent; color: #64748b; cursor: pointer; font-size: 18px; line-height: 1; }
    .ce-none { width: 100%; padding: 12px; border-radius: 12px; border: 1px dashed #cbd5e1; background: transparent; color: #475569; font-weight: 600; cursor: pointer; }
    @media (min-width: 640px) { .ce-card { grid-template-columns: 88px 1fr auto; } .ce-card__media { width: 88px; height: 88px; } .ce-card__pick { grid-column: auto; padding: 12px 18px; } }
</style>
<script>
(function () {
    const root = document.querySelector('[data-carta-express]');
    if (!root) return;
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const $ = (sel) => root.querySelector(sel);
    const status = $('[data-ce-status]');
    const results = $('[data-ce-results]');

    function el(tag, cls, text) { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; }
    function say(text) { status.textContent = text; status.hidden = !text; }
    async function post(url, body) {
        const res = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(body) });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || 'Algo ha fallado. Prueba otra vez.');
        return data;
    }
    // Captcha (Turnstile, normalmente invisible): el token aparece en el formulario al cabo de un momento.
    async function captchaToken() {
        const field = () => root.querySelector('[name="cf-turnstile-response"]');
        if (!root.querySelector('.cf-turnstile')) return '';
        for (let i = 0; i < 25 && !(field() && field().value); i++) await new Promise((r) => setTimeout(r, 200));
        return field() ? field().value : '';
    }
    function resetCaptcha() { try { window.turnstile && window.turnstile.reset(); } catch (e) {} }
    function track(name) { try { window.plausible && window.plausible(name); } catch (e) {} }

    // Fotos o PDF de la carta, hechas con el móvil o subidas.
    let picked = [];
    let lastPlace = null;
    const pickedList = $('[data-ce-picked]');
    const uploadBtn = $('[data-ce-upload]');
    function renderPicked() {
        pickedList.innerHTML = '';
        picked.forEach((f, i) => {
            const li = el('li');
            li.appendChild(el('span', '', (f.type === 'application/pdf' ? 'PDF: ' : 'Foto ' + (i + 1) + ': ') + f.name.slice(0, 40)));
            const rm = el('button', '', '×'); rm.type = 'button'; rm.setAttribute('aria-label', 'Quitar');
            rm.addEventListener('click', () => { picked.splice(i, 1); renderPicked(); });
            li.appendChild(rm);
            pickedList.appendChild(li);
        });
        pickedList.hidden = uploadBtn.hidden = picked.length === 0;
        $('[data-ce-camera]').closest('label').firstChild.textContent = picked.length ? 'Añadir otra foto ' : 'Hacer foto a mi carta ';
    }
    function addFiles(list) {
        for (const f of list) {
            if (f.type === 'application/pdf') { picked = [f]; break; }
            if (picked.some((p) => p.type === 'application/pdf')) picked = [];
            if (picked.length < 4) picked.push(f);
        }
        renderPicked();
    }
    $('[data-ce-camera]').addEventListener('change', (ev) => { addFiles(ev.target.files); ev.target.value = ''; });
    $('[data-ce-files]').addEventListener('change', (ev) => { addFiles(ev.target.files); ev.target.value = ''; });
    function showUpload(title) {
        $('[data-ce-done]').hidden = true;
        if (title) $('[data-ce-nomenu-title]').textContent = title;
        $('[data-ce-nomenu]').hidden = false;
        $('[data-ce-nomenu]').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    root.querySelectorAll('[data-ce-show-upload]').forEach((b) => b.addEventListener('click', () => { $('[data-ce-nomenu-external]').textContent = ''; showUpload('Haz una foto a tu carta'); }));
    uploadBtn.addEventListener('click', async () => {
        if (!picked.length) return;
        const fd = new FormData();
        fd.append('name', (lastPlace && lastPlace.name) || $('#ce-name').value || 'Mi restaurante');
        if (lastPlace && lastPlace.id) fd.append('id', lastPlace.id);
        picked.forEach((f) => fd.append('files[]', f));
        uploadBtn.disabled = true;
        $('[data-ce-nomenu]').hidden = true;
        say('Leyendo tu carta… (puede tardar hasta un minuto)');
        track('carta_express_upload');
        try {
            const res = await fetch(@json(route('carta-express.upload')), { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: fd });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Algo ha fallado. Prueba otra vez.'));
            say('');
            picked = []; renderPicked();
            showResult(data);
        } catch (e) {
            say(e.message);
            $('[data-ce-nomenu]').hidden = false;
        } finally {
            uploadBtn.disabled = false;
        }
    });

    $('[data-ce-search]').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const form = ev.currentTarget;
        $('[data-ce-done]').hidden = true; $('[data-ce-nomenu]').hidden = true; results.hidden = true; results.innerHTML = '';
        $('[data-ce-attribution]').hidden = true;
        say('Buscando tu restaurante en Google…');
        track('carta_express_search');
        try {
            const data = await post(@json(route('carta-express.search')), { name: form.name.value, city: form.city.value, captcha: await captchaToken() });
            if (!data.results.length) { say('No lo encontramos. Revisa el nombre o la ciudad.'); return; }
            say('¿Cuál es tu restaurante?');
            data.results.forEach((r) => {
                const card = el('div', 'ce-card');
                const media = el('div', 'ce-card__media');
                if (r.image) {
                    const img = el('img');
                    img.src = r.image; img.alt = ''; img.loading = 'lazy'; img.referrerPolicy = 'no-referrer';
                    img.addEventListener('error', () => { media.textContent = (r.name || '?').charAt(0).toUpperCase(); media.classList.add('ce-card__media--initial'); img.remove(); });
                    media.appendChild(img);
                } else {
                    media.textContent = (r.name || '?').charAt(0).toUpperCase();
                    media.classList.add('ce-card__media--initial');
                }
                const body = el('div', 'ce-card__body');
                body.appendChild(el('p', 'ce-card__name', r.name));
                if (r.address) body.appendChild(el('p', 'ce-card__meta', r.address));
                const links = el('p', 'ce-card__links');
                if (r.website) {
                    const web = el('a', '', r.website_host); web.href = r.website; web.target = '_blank'; web.rel = 'noopener nofollow';
                    links.appendChild(web);
                } else {
                    links.appendChild(el('span', 'ce-card__nolink', 'Sin web propia'));
                }
                const maps = el('a', '', 'Ver en Google Maps'); maps.href = r.maps_url; maps.target = '_blank'; maps.rel = 'noopener nofollow';
                links.appendChild(maps);
                body.appendChild(links);
                const pick = el('button', 'ce-card__pick', 'Es mi restaurante');
                pick.type = 'button';
                pick.addEventListener('click', () => build(r));
                card.append(media, body, pick);
                results.appendChild(card);
            });
            const none = el('button', 'ce-none', 'No es ninguno de estos');
            none.type = 'button';
            none.addEventListener('click', () => { lastPlace = null; results.hidden = true; $('[data-ce-attribution]').hidden = true; say(''); $('[data-ce-nomenu-external]').textContent = ''; showUpload('Haz una foto a tu carta'); });
            results.appendChild(none);
            results.hidden = false;
            if (data.attribution_html) {
                $('[data-ce-attribution-frame]').srcdoc = data.attribution_html;
                $('[data-ce-attribution]').hidden = false;
            }
        } catch (e) { say(e.message); resetCaptcha(); }
    });

    async function build(r) {
        lastPlace = r;
        results.hidden = true;
        $('[data-ce-attribution]').hidden = true;
        say('Montando la carta de ' + r.name + '… (puede tardar hasta un minuto)');
        track('carta_express_build');
        try {
            const data = await post(@json(route('carta-express.build')), { id: r.id });
            say('');
            showResult(data);
        } catch (e) { say(e.message); }
    }

    function showResult(data) {
        const externalHost = data.external_menu_url ? data.external_menu_url.replace(/^https?:\/\/(www\.)?/, '').split('/')[0] : '';
        if (data.status === 'no_menu') {
            $('[data-ce-nomenu-external]').textContent = externalHost ? 'Tu carta está en otra aplicación (' + externalHost + ') que no podemos leer. ' : '';
            showUpload('No encontramos tu carta en tu web');
            return;
        }
        const menusText = data.menus ? data.menus + (data.menus === 1 ? ' menú' : ' menús') : '';
        $('[data-ce-done-text]').textContent = (data.carta_found === false
            ? menusText
            : data.products + ' platos' + (menusText ? ' y ' + menusText : '')) + ' de ' + data.name + ', listos con su QR.';
        const missing = $('[data-ce-missing]');
        missing.hidden = data.carta_found !== false;
        missing.textContent = data.carta_found === false
            ? 'Hemos montado tus menús, pero no tu carta' + (externalHost ? ': está en otra aplicación (' + externalHost + ') que no podemos leer' : '') + '. Al quedártela, sube una foto o el PDF de la carta y la IA la añade.'
            : '';
        const from = $('[data-ce-from]');
        from.textContent = '';
        if (data.menu_url) {
            from.append((data.carta_found === false ? 'Menús leídos de ' : 'Carta leída de '));
            const a = el('a', '', data.menu_url.replace(/^https?:\/\//, '').slice(0, 70)); a.href = data.menu_url; a.target = '_blank'; a.rel = 'noopener nofollow';
            from.appendChild(a);
            from.append('. ');
        }
        $('[data-ce-frame]').src = data.public_url;
        $('[data-ce-claim]').href = data.claim_url;
        $('[data-ce-open]').href = data.public_url;
        $('[data-ce-done]').hidden = false;
        track('carta_express_ready');
    }
})();
</script>
@endif
</body>
</html>
