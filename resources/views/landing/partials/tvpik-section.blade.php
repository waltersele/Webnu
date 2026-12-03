{{--
    Portada: TVPik como adelanto. Aún no funciona en plataformas, así que se presenta
    como «próximamente», con la tele de ejemplo y una lista de espera («Avísame»)
    que guarda el email como lead `waitlist` del núcleo (se ve en /panel/leads).
    Misma banda oscura que el asistente IA: tinta #0a1433, azul Webnu, cielo #b4c5ff.
--}}
@php
    $tvHuman = app(\App\Services\CartaExpress\HumanCheck::class);
    $tvCaptchaKey = $tvHuman->enabled() ? $tvHuman->siteKey() : null;
    $tvFlash = session('tvpik-waitlist');
    $tvPrivacy = '<a href="' . e(route('legal.privacy')) . '">' . e(__('landing.tvpik.waitlist_privacy')) . '</a>';
@endphp
<style>
    .wn-tv { --tv-ink: #0a1433; --tv-ink-2: #0f2160; --tv-blue: #004ac6; --tv-blue-deep: #003594; --tv-sky: #b4c5ff; --tv-text: rgba(232, 237, 255, .86); --tv-muted: rgba(232, 237, 255, .7); --tv-line: rgba(180, 197, 255, .18); --tv-wait: #fbbf24; --tv-ok: #4ade80; --tv-bad: #fca5a5; }
    .wn-tv__stage { position: relative; overflow: hidden; color: #fff; border-radius: 28px; padding: 32px 18px 28px; background:
        radial-gradient(760px 420px at 50% 62%, rgba(0, 74, 198, .5), transparent 70%),
        radial-gradient(600px 360px at 100% 0%, rgba(0, 53, 148, .55), transparent 70%),
        linear-gradient(180deg, var(--tv-ink) 0%, var(--tv-ink-2) 100%);
        box-shadow: 0 40px 80px -48px rgba(10, 20, 51, .8); }
    @media (min-width: 768px) { .wn-tv__stage { border-radius: 36px; padding: 56px 48px 48px; } }
    .wn-tv ::selection { background: var(--tv-sky); color: var(--tv-ink); }
    .wn-tv :focus-visible { outline: 3px solid var(--tv-sky); outline-offset: 3px; border-radius: 10px; }

    .wn-tv__intro { display: grid; gap: 28px; }
    @media (min-width: 1024px) { .wn-tv__intro { grid-template-columns: minmax(0, 6fr) minmax(0, 5fr); gap: 56px; align-items: end; } }
    .wn-tv__title { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 800; font-size: clamp(2rem, 4.2vw, 3.4rem); line-height: 1.04; letter-spacing: -0.035em; margin: 0; text-wrap: balance; color: #fff; }
    .wn-tv__lead { margin: 16px 0 0; font-size: 1.08rem; line-height: 1.6; color: var(--tv-text); max-width: 54ch; text-wrap: pretty; }
    .wn-tv__soon { display: inline-flex; align-items: center; gap: 10px; margin: 18px 0 0; font-size: .95rem; font-weight: 700; color: #fff; }
    .wn-tv__soon::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: var(--tv-wait); box-shadow: 0 0 0 4px rgba(251, 191, 36, .18); }

    .wn-tv__wait { position: relative; }
    .wn-tv__wait-title { margin: 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 800; font-size: 1.15rem; letter-spacing: -0.01em; color: #fff; }
    .wn-tv__wait-desc { margin: 6px 0 14px; font-size: .95rem; line-height: 1.55; color: var(--tv-text); }
    .wn-tv__wait-row { display: flex; flex-wrap: wrap; gap: 10px; }
    .wn-tv__input { flex: 1 1 220px; min-width: 0; min-height: 50px; padding: 0 16px; border-radius: 14px; border: 1px solid rgba(180, 197, 255, .35); background: rgba(255, 255, 255, .08); color: #fff; font: inherit; font-size: 1rem; transition: border-color .2s, background .2s; }
    .wn-tv__input::placeholder { color: rgba(232, 237, 255, .5); }
    .wn-tv__input:hover { border-color: rgba(180, 197, 255, .6); }
    .wn-tv__input:focus { outline: none; border-color: var(--tv-sky); background: rgba(255, 255, 255, .12); }
    .wn-tv__input[aria-invalid="true"] { border-color: var(--tv-bad); }
    .wn-tv__submit { flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 50px; padding: 0 1.4rem; border: 0; border-radius: 14px; background: #fff; color: var(--tv-blue-deep); font: inherit; font-weight: 700; cursor: pointer; box-shadow: 0 10px 30px -10px rgba(0, 0, 0, .5); transition: transform .2s cubic-bezier(.16, 1, .3, 1), box-shadow .2s; }
    .wn-tv__submit:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 16px 36px -12px rgba(0, 0, 0, .6); }
    .wn-tv__submit:disabled { opacity: .7; cursor: wait; }
    .wn-tv__submit .material-symbols-outlined { font-size: 20px; }
    @media (max-width: 479px) { .wn-tv__submit { flex: 1 1 100%; } }
    .wn-tv__legal { margin: 12px 0 0; font-size: .8rem; line-height: 1.5; color: var(--tv-muted); }
    .wn-tv__legal a { color: #fff; text-decoration: underline; text-underline-offset: 3px; }
    .wn-tv__status { display: flex; align-items: flex-start; gap: 8px; margin: 12px 0 0; font-size: .95rem; font-weight: 600; line-height: 1.45; }
    .wn-tv__status:empty { display: none; }
    .wn-tv__status[data-state="ok"] { color: var(--tv-ok); }
    .wn-tv__status[data-state="error"] { color: var(--tv-bad); }
    .wn-tv__trap { position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden; }
    .wn-tv__sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    .wn-tv .cf-turnstile { margin-top: 10px; }
    .wn-tv__wait[data-state="done"] .wn-tv__wait-row { display: none; }

    /* La tele de ejemplo, protagonista */
    .wn-tv__screen { margin-top: 40px; }
    @media (min-width: 768px) { .wn-tv__screen { margin-top: 56px; } }
    .wn-tv .landing-tv-show { gap: 20px; }
    .wn-tv .landing-tv-show__frame { max-width: 880px; }
    .wn-tv .landing-tv-show__bezel { padding: 12px; border-radius: 22px; background: linear-gradient(180deg, #23262f 0%, #0b0d12 100%); box-shadow: 0 0 0 1px rgba(180, 197, 255, .14), 0 40px 90px -30px rgba(0, 0, 0, .75), 0 0 120px -20px rgba(0, 74, 198, .55); }
    .wn-tv .landing-tv-show__screen[data-tv-scaled] .landing-tv-show__stage { inset: auto; left: 0; top: 0; width: 520px; height: 325px; transform: scale(var(--tv-k, 1)); transform-origin: 0 0; }
    .wn-tv .landing-tv-show__screen[data-tv-scaled] .landing-tv-show__brand { left: auto; right: calc(14px * var(--tv-k, 1)); top: calc(10px * var(--tv-k, 1)); font-size: calc(.65rem * var(--tv-k, 1)); text-shadow: 0 1px 3px rgba(0, 0, 0, .55); }
    .wn-tv .landing-tv-show__screen[data-tv-scaled] .landing-tv-show__updated { right: calc(12px * var(--tv-k, 1)); bottom: calc(8px * var(--tv-k, 1)); font-size: calc(.5rem * var(--tv-k, 1)); text-shadow: 0 1px 3px rgba(0, 0, 0, .55); }
    /* La carta completa tiene fondo claro: las etiquetas de la tele pasan a oscuro. */
    .wn-tv .landing-tv-show__screen:has(.landing-tv-show__slide--menu.is-active) :is(.landing-tv-show__brand, .landing-tv-show__updated) { color: rgba(15, 23, 42, .5); text-shadow: none; }
    .wn-tv .landing-tv-show__stand { width: 34%; height: 10px; background: linear-gradient(180deg, #1b1e26 0%, #0b0d12 100%); }

    /* Formatos: control segmentado con nombre */
    .wn-tv .landing-tv-show__controls { width: 100%; max-width: 880px; justify-content: center; }
    .wn-tv .landing-tv-show__dots { gap: 4px; padding: 4px; border-radius: 16px; background: rgba(255, 255, 255, .06); border: 1px solid var(--tv-line); }
    .wn-tv .landing-tv-show__dot { min-height: 40px; padding: 0 14px; border-radius: 12px; background: transparent; color: var(--tv-text); font-size: .85rem; font-weight: 600; white-space: nowrap; transform: none; }
    .wn-tv .landing-tv-show__dot:hover { background: rgba(180, 197, 255, .14); color: #fff; }
    .wn-tv .landing-tv-show__dot.is-active { background: #fff; color: var(--tv-blue-deep); transform: none; }
    .wn-tv .landing-tv-show__nav { width: 44px; height: 44px; background: transparent; color: #fff; border-color: rgba(180, 197, 255, .35); }
    .wn-tv .landing-tv-show__nav:hover { background: rgba(180, 197, 255, .14); border-color: var(--tv-sky); color: #fff; }
    /* La tele escalada se maqueta siempre a 520 px: anula los ajustes de móvil de las plantillas. */
    @media (max-width: 640px) {
        .wn-tv [data-tv-scaled] .landing-tv-show__overlay { padding: 18px 22px; }
        .wn-tv [data-tv-scaled] .landing-tv-show__tapas { padding: 16px 18px; }
        .wn-tv [data-tv-scaled] .landing-tv-show__menu-cols { grid-template-columns: 1fr 1fr; }
        .wn-tv [data-tv-scaled] .landing-tv-show__menu-cols--dual { grid-template-columns: 1fr; }
    }
    @media (max-width: 767px) {
        .wn-tv .landing-tv-show__nav { display: none; }
        .wn-tv .landing-tv-show__dots { width: 100%; }
        .wn-tv .landing-tv-show__dot { padding: 0 12px; font-size: .8rem; }
    }

    /* Lo que hará */
    .wn-tv__points { display: grid; gap: 22px; margin: 40px 0 0; padding: 32px 0 0; list-style: none; border-top: 1px solid var(--tv-line); }
    @media (min-width: 768px) { .wn-tv__points { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 40px; margin-top: 48px; } }
    .wn-tv__point-title { display: flex; align-items: center; gap: 10px; margin: 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 700; font-size: 1.02rem; letter-spacing: -0.01em; color: #fff; }
    .wn-tv__point-title .material-symbols-outlined { font-size: 22px; color: var(--tv-sky); }
    .wn-tv__point-desc { margin: 8px 0 0; font-size: .92rem; line-height: 1.6; color: var(--tv-muted); }

    @media (prefers-reduced-motion: reduce) {
        .wn-tv__submit, .wn-tv__input { transition: none; }
        .wn-tv__submit:hover:not(:disabled) { transform: none; }
    }
</style>

<section id="tvpik" class="wn-tv py-4 md:py-8 mb-12 scroll-mt-24" aria-labelledby="wn-tv-title">
    <div class="wn-tv__stage">
        <div class="wn-tv__intro">
            <div>
                <h2 id="wn-tv-title" class="wn-tv__title">{{ __('landing.tvpik.title') }}</h2>
                <p class="wn-tv__lead">{{ __('landing.tvpik.subtitle') }}</p>
                <p class="wn-tv__soon">{{ __('landing.tvpik.badge') }}</p>
            </div>

            <form class="wn-tv__wait" method="POST" action="{{ route('tvpik.waitlist') }}" novalidate
                  data-tv-wait
                  data-sending="{{ __('landing.tvpik.waitlist_sending') }}"
                  data-invalid="{{ __('landing.tvpik.waitlist_invalid') }}"
                  data-error="{{ __('landing.tvpik.waitlist_error') }}"
                  @if($tvFlash && ($tvFlash['state'] ?? '') === 'ok') data-state="done" @endif>
                @csrf
                <input type="hidden" name="locale" value="{{ app()->getLocale() }}">
                <h3 class="wn-tv__wait-title">{{ __('landing.tvpik.waitlist_title') }}</h3>
                <p class="wn-tv__wait-desc">{{ __('landing.tvpik.waitlist_desc') }}</p>
                <div class="wn-tv__wait-row">
                    <label class="wn-tv__sr" for="wn-tv-email">{{ __('landing.tvpik.waitlist_label') }}</label>
                    <input id="wn-tv-email" class="wn-tv__input" type="email" name="email" required maxlength="255"
                           autocomplete="email" inputmode="email" spellcheck="false"
                           placeholder="{{ __('landing.tvpik.waitlist_placeholder') }}">
                    <button type="submit" class="wn-tv__submit" data-wn-analytics-cta="tvpik_waitlist">
                        <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
                        <span data-tv-wait-label>{{ __('landing.tvpik.waitlist_submit') }}</span>
                    </button>
                </div>
                {{-- Campo trampa: las personas no lo ven; si llega relleno, es un bot. --}}
                <div class="wn-tv__trap" aria-hidden="true">
                    <label for="wn-tv-website">Website</label>
                    <input id="wn-tv-website" type="text" name="company_website" tabindex="-1" autocomplete="off">
                </div>
                @if($tvCaptchaKey)
                    <div class="cf-turnstile" data-sitekey="{{ $tvCaptchaKey }}" data-size="flexible" data-appearance="interaction-only" data-theme="dark"></div>
                @endif
                <p class="wn-tv__status" role="status" aria-live="polite" data-tv-wait-status
                   @if($tvFlash) data-state="{{ $tvFlash['state'] ?? 'error' }}" @endif>{{ $tvFlash['message'] ?? '' }}</p>
                <p class="wn-tv__legal">{!! __('landing.tvpik.waitlist_legal', ['link' => $tvPrivacy]) !!}</p>
            </form>
        </div>

        <div class="wn-tv__screen">
            @include('landing.partials.tvpik-showcase', ['variant' => 'section', 'slides' => $tvpikSlides ?? []])
        </div>

        <ul class="wn-tv__points">
            <li>
                <h3 class="wn-tv__point-title"><span class="material-symbols-outlined" aria-hidden="true">sync</span>{{ __('landing.tvpik.benefit1_title') }}</h3>
                <p class="wn-tv__point-desc">{{ __('landing.tvpik.benefit1_desc') }}</p>
            </li>
            <li>
                <h3 class="wn-tv__point-title"><span class="material-symbols-outlined" aria-hidden="true">view_carousel</span>{{ __('landing.tvpik.benefit2_title') }}</h3>
                <p class="wn-tv__point-desc">{{ __('landing.tvpik.benefit2_desc') }}</p>
            </li>
            <li>
                <h3 class="wn-tv__point-title"><span class="material-symbols-outlined" aria-hidden="true">tv</span>{{ __('landing.tvpik.benefit3_title') }}</h3>
                <p class="wn-tv__point-desc">{{ __('landing.tvpik.benefit3_desc') }}</p>
            </li>
        </ul>
    </div>
</section>

<script>
(function () {
    var form = document.querySelector('[data-tv-wait]');
    if (!form || !window.fetch) return;
    var input = form.querySelector('[name="email"]');
    var button = form.querySelector('button[type="submit"]');
    var label = form.querySelector('[data-tv-wait-label]');
    var status = form.querySelector('[data-tv-wait-status]');
    var idle = label.textContent;
    var widget = form.querySelector('.cf-turnstile');

    // El captcha solo se carga si alguien va a apuntarse, no en cada visita a la portada.
    function loadCaptcha() {
        if (!widget || window.turnstile || document.querySelector('script[data-tv-captcha]')) return;
        var s = document.createElement('script');
        s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
        s.async = true;
        s.defer = true;
        s.setAttribute('data-tv-captcha', '');
        document.head.appendChild(s);
    }
    form.addEventListener('focusin', loadCaptcha);
    form.addEventListener('pointerenter', loadCaptcha);

    async function captchaToken() {
        if (!widget) return '';
        var field = function () { return form.querySelector('[name="cf-turnstile-response"]'); };
        for (var i = 0; i < 40 && !(field() && field().value); i++) await new Promise(function (r) { setTimeout(r, 200); });
        return field() ? field().value : '';
    }
    function resetCaptcha() { try { if (window.turnstile && widget) window.turnstile.reset(); } catch (e) {} }
    function say(state, text) { status.setAttribute('data-state', state); status.textContent = text; }

    input.addEventListener('input', function () { input.removeAttribute('aria-invalid'); });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (button.disabled) return;
        if (!input.value.trim() || !input.checkValidity()) {
            input.setAttribute('aria-invalid', 'true');
            say('error', form.dataset.invalid);
            input.focus();
            return;
        }
        button.disabled = true;
        label.textContent = form.dataset.sending;
        say('', '');
        try {
            loadCaptcha();
            var res = await fetch(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
                body: JSON.stringify({
                    email: input.value.trim(),
                    locale: form.querySelector('[name="locale"]').value,
                    company_website: form.querySelector('[name="company_website"]').value,
                    captcha: await captchaToken()
                })
            });
            var data = await res.json().catch(function () { return {}; });
            // Solo los 422 traen nuestro mensaje traducido; el límite de envíos (429), la sesión
            // caducada (419) o un fallo del servidor muestran el aviso genérico en su idioma.
            if (!res.ok) throw new Error(res.status === 422 && data.message ? data.message : form.dataset.error);
            form.setAttribute('data-state', 'done');
            say('ok', data.message);
        } catch (err) {
            say('error', err && err.message ? err.message : form.dataset.error);
            resetCaptcha();
        } finally {
            button.disabled = false;
            label.textContent = idle;
        }
    });
})();
</script>
