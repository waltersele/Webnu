<!DOCTYPE html>
<html class="scroll-smooth" lang="{{ $locale }}">
<head>
    @include('landing.partials.head')
    @php
        $t = fn (string $key) => __('ai_assistant.' . $key);
        $isEs = $locale === 'es';
        $price = fn (int $cents) => $isEs
            ? number_format($cents / 100, 2, ',', '.') . ' €'
            : '€' . number_format($cents / 100, 2);
        $registerUrl = route('register') . '?utm_source=webnu&utm_medium=landing&utm_campaign=asistente-ia' . ($isEs ? '' : '&lang=en');
        $otherLocale = $isEs ? 'en' : 'es';
        $steps = __('ai_assistant.demo.steps');
        $faq = __('ai_assistant.faq.items');
        $how = __('ai_assistant.how.items');
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'WebPage', '@id' => $canonicalUrl . '#page', 'name' => $pageTitle, 'url' => $canonicalUrl, 'description' => $metaDescription, 'inLanguage' => $locale],
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Webnu', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $t('meta.breadcrumb'), 'item' => $canonicalUrl],
                ]],
                ['@type' => 'HowTo', 'name' => $t('connect.title'), 'inLanguage' => $locale, 'step' => collect($how)->values()->map(fn ($s, $i) => ['@type' => 'HowToStep', 'position' => $i + 1, 'name' => $s['t'], 'text' => $s['d']])->all()],
                ['@type' => 'FAQPage', 'mainEntity' => collect($faq)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all()],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @include('landing.partials.tailwind-css')
    <style>
        :root {
            --ai-ink: #0a1433;
            --ai-ink-2: #0f2160;
            --ai-blue: #004ac6;
            --ai-blue-deep: #003594;
            --ai-sky: #b4c5ff;
            --ai-paper: #ffffff;
            --ai-ground: #f9f9ff;
            --ai-text: #141b2b;
            --ai-muted: #5b6477;
            --ai-line: #e5e7eb;
            --ai-ok: #15803d;
            --ai-ok-bg: #dcfce7;
            --ai-wait: #92400e;
            --ai-wait-bg: #fef3c7;
            --ai-ease: cubic-bezier(.16, 1, .3, 1);
        }
        .ai-page ::selection { background: var(--ai-sky); color: var(--ai-ink); }
        .ai-page :focus-visible { outline: 3px solid var(--ai-blue); outline-offset: 3px; border-radius: 6px; }
        .ai-wrap { max-width: 1200px; margin: 0 auto; padding: 0 16px; }
        @media (min-width: 768px) { .ai-wrap { padding: 0 24px; } }
        .ai-h2 { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 800; font-size: clamp(1.75rem, 3.2vw, 2.6rem); line-height: 1.1; letter-spacing: -0.03em; color: var(--ai-text); text-wrap: balance; margin: 0; }
        .ai-lead { font-size: 1.125rem; line-height: 1.6; color: var(--ai-muted); max-width: 62ch; text-wrap: pretty; }
        .ai-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 52px; padding: 0 1.5rem; border-radius: 14px; font-weight: 700; font-size: 1rem; text-decoration: none; transition: transform .2s var(--ai-ease), box-shadow .2s var(--ai-ease), background .2s; }
        .ai-btn--primary { background: #fff; color: var(--ai-blue-deep); box-shadow: 0 10px 30px -10px rgba(0, 0, 0, .55); }
        .ai-btn--primary:hover { transform: translateY(-2px); box-shadow: 0 16px 36px -12px rgba(0, 0, 0, .6); }
        .ai-btn--ghost { color: #fff; border: 1px solid rgba(180, 197, 255, .45); }
        .ai-btn--ghost:hover { background: rgba(180, 197, 255, .12); }
        .ai-btn--blue { background: var(--ai-blue); color: #fff; box-shadow: 0 10px 24px -12px rgba(0, 74, 198, .8); }
        .ai-btn--blue:hover { background: var(--ai-blue-deep); transform: translateY(-2px); }

        /* ---------- Escenario (primer pantallazo) ---------- */
        .ai-stage { position: relative; overflow: hidden; color: #fff; background:
            radial-gradient(1100px 520px at 78% 30%, rgba(0, 74, 198, .55), transparent 65%),
            radial-gradient(700px 400px at 10% 110%, rgba(0, 53, 148, .6), transparent 70%),
            linear-gradient(180deg, var(--ai-ink) 0%, var(--ai-ink-2) 100%); }
        .ai-stage__grid { position: relative; display: grid; gap: 40px; padding: 40px 0 56px; align-items: center; }
        @media (min-width: 1024px) { .ai-stage__grid { grid-template-columns: minmax(0, 5fr) minmax(0, 6fr); gap: 56px; padding: 72px 0 88px; } }
        .ai-lang { display: inline-flex; gap: 2px; padding: 3px; border-radius: 999px; background: rgba(255, 255, 255, .08); border: 1px solid rgba(180, 197, 255, .25); font-size: .8rem; font-weight: 700; }
        .ai-lang a, .ai-lang span { padding: .3rem .7rem; border-radius: 999px; color: rgba(255, 255, 255, .75); text-decoration: none; }
        .ai-lang span[aria-current] { background: #fff; color: var(--ai-blue-deep); }
        .ai-lang a:hover { color: #fff; }
        .ai-title { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 800; font-size: clamp(2.1rem, 3.9vw, 3.15rem); line-height: 1.04; letter-spacing: -0.035em; margin: 22px 0 0; text-wrap: balance; }
        .ai-title em { font-style: normal; color: var(--ai-sky); }
        .ai-stage__lead { margin: 20px 0 0; font-size: 1.15rem; line-height: 1.6; color: rgba(232, 237, 255, .86); max-width: 52ch; text-wrap: pretty; }
        .ai-stage__actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 30px; }
        .ai-stage__note { margin: 14px 0 0; font-size: .9rem; color: rgba(232, 237, 255, .7); }
        .ai-works { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 18px; margin-top: 30px; padding-top: 22px; border-top: 1px solid rgba(180, 197, 255, .18); font-size: .85rem; color: rgba(232, 237, 255, .7); }
        .ai-works strong { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-size: 1.05rem; color: #fff; letter-spacing: -0.01em; }
        .ai-works code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .78rem; padding: .2rem .5rem; border-radius: 6px; background: rgba(180, 197, 255, .12); color: var(--ai-sky); }

        /* ---------- Demo: la carta que se edita sola ---------- */
        .ai-demo { position: relative; margin: 0; }
        .ai-demo__scene { position: relative; display: grid; gap: 14px; }
        @media (min-width: 640px) { .ai-demo__scene { display: block; min-height: 600px; } }
        .ai-chat { position: relative; z-index: 2; background: rgba(10, 20, 51, .78); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px); border: 1px solid rgba(180, 197, 255, .22); border-radius: 20px; padding: 14px; box-shadow: 0 30px 60px -30px rgba(0, 0, 0, .8); }
        @media (min-width: 640px) { .ai-chat { width: 64%; } }
        .ai-chat__bar { display: flex; align-items: center; gap: 8px; font-size: .75rem; color: rgba(232, 237, 255, .65); margin-bottom: 10px; }
        .ai-chat__dot { width: 8px; height: 8px; border-radius: 50%; background: #34d399; box-shadow: 0 0 0 3px rgba(52, 211, 153, .2); }
        .ai-msg { font-size: .92rem; line-height: 1.45; border-radius: 14px; padding: 10px 12px; margin-top: 8px; }
        .ai-msg small { display: block; font-size: .7rem; font-weight: 700; letter-spacing: .02em; opacity: .7; margin-bottom: 2px; }
        .ai-msg--you { background: var(--ai-blue); color: #fff; margin-left: 14%; border-bottom-right-radius: 4px; }
        .ai-msg--ai { background: rgba(255, 255, 255, .1); color: #eef2ff; margin-right: 10%; border-bottom-left-radius: 4px; }
        .ai-tool { display: flex; align-items: center; gap: 8px; margin-top: 8px; font-size: .78rem; color: rgba(232, 237, 255, .7); }
        .ai-tool code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: var(--ai-sky); }
        .ai-tool__spin { width: 12px; height: 12px; border-radius: 50%; border: 2px solid rgba(180, 197, 255, .3); border-top-color: var(--ai-sky); animation: ai-spin .8s linear infinite; }
        @keyframes ai-spin { to { transform: rotate(360deg); } }
        .ai-caret::after { content: ""; display: inline-block; width: 2px; height: 1em; margin-left: 2px; vertical-align: -2px; background: currentColor; animation: ai-blink 1s steps(1) infinite; }
        @keyframes ai-blink { 50% { opacity: 0; } }
        .ai-fade { transition: opacity .45s var(--ai-ease), transform .45s var(--ai-ease); }
        .ai-fade[data-off] { opacity: 0; transform: translateY(6px); }

        .ai-menu { position: relative; z-index: 1; background: var(--ai-paper); color: var(--ai-text); border-radius: 22px; padding: 22px 22px 18px; box-shadow: 0 40px 80px -30px rgba(0, 0, 0, .7), 0 2px 0 rgba(255, 255, 255, .6) inset; }
        @media (min-width: 640px) { .ai-menu { margin: -34px 0 0 22%; padding-top: 50px; } }
        .ai-menu__head { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; border-bottom: 2px solid var(--ai-text); padding-bottom: 10px; }
        .ai-menu__venue { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 800; font-size: 1.25rem; letter-spacing: -0.02em; }
        .ai-menu__tag { font-size: .7rem; font-weight: 700; color: var(--ai-muted); text-transform: uppercase; letter-spacing: .08em; }
        .ai-sec { margin-top: 14px; }
        .ai-sec__name { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .1em; color: var(--ai-blue); }
        .ai-row { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; padding: 7px 8px; margin: 2px -8px 0; border-radius: 10px; font-size: .95rem; transition: background .5s var(--ai-ease); }
        .ai-row__dots { flex: 1; border-bottom: 1px dotted #c7ccd6; transform: translateY(-4px); }
        .ai-row__sub { display: block; font-size: .74rem; color: var(--ai-muted); }
        .ai-price { font-variant-numeric: tabular-nums; font-weight: 700; white-space: nowrap; }
        .ai-price s { color: #94a3b8; font-weight: 500; margin-right: 6px; text-decoration-thickness: 2px; }
        .ai-new-tag { display: inline-block; margin-left: 6px; font-size: .65rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--ai-ok); background: var(--ai-ok-bg); padding: 1px 6px; border-radius: 6px; vertical-align: 2px; }

        /* Estados de cada cambio: (ninguno) = antes · is-pending = propuesta · is-applied = aceptado */
        [data-change] .ai-price .new { display: none; }
        [data-change].is-pending { background: #f0fdf4; }
        [data-change].is-pending .ai-price s { display: inline; }
        [data-change].is-pending .ai-price .new { display: inline; color: var(--ai-ok); }
        [data-change].is-pending .ai-price .old-plain { display: none; }
        [data-change] .ai-price s { display: none; }
        [data-change].is-applied .ai-price .old-plain { display: none; }
        [data-change].is-applied .ai-price .new { display: inline; }
        .ai-add { display: grid; grid-template-rows: 0fr; opacity: 0; transition: grid-template-rows .6s var(--ai-ease), opacity .5s var(--ai-ease); }
        .ai-add > div { overflow: hidden; }
        .ai-add.is-pending, .ai-add.is-applied { grid-template-rows: 1fr; opacity: 1; }
        .ai-add.is-pending .ai-row, .ai-add.is-pending.ai-row { background: #f0fdf4; }
        .ai-add .ai-new-tag { display: none; }
        .ai-add.is-pending .ai-new-tag { display: inline-block; }

        .ai-approve { position: relative; z-index: 3; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #fff; color: var(--ai-text); border-radius: 16px; padding: 12px 12px 12px 16px; box-shadow: 0 24px 50px -20px rgba(0, 0, 0, .65); border: 1px solid var(--ai-line); }
        @media (min-width: 640px) { .ai-approve { width: min(340px, 62%); margin: -26px -12px 0 auto; } }
        .ai-approve__label { font-size: .72rem; font-weight: 700; color: var(--ai-muted); }
        .ai-approve__title { font-weight: 700; font-size: .92rem; }
        .ai-stamp { display: inline-flex; align-items: center; gap: 5px; font-size: .72rem; font-weight: 800; padding: 3px 8px; border-radius: 999px; margin-top: 4px; transition: background .4s, color .4s; }
        .ai-stamp[data-state="pending"] { background: var(--ai-wait-bg); color: var(--ai-wait); }
        .ai-stamp[data-state="approved"] { background: var(--ai-ok-bg); color: var(--ai-ok); }
        .ai-approve__btn { flex: none; border: 0; border-radius: 12px; padding: 10px 16px; font-weight: 800; font-size: .9rem; color: #fff; background: var(--ai-blue); transition: transform .18s var(--ai-ease), background .3s; }
        .ai-approve__btn.is-pressed { transform: scale(.92); background: var(--ai-ok); }
        .ai-approve[data-state="approved"] .ai-approve__btn { background: var(--ai-ok); }

        .ai-steps { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; }
        .ai-step { position: relative; overflow: hidden; border: 1px solid rgba(180, 197, 255, .3); background: rgba(255, 255, 255, .06); color: rgba(232, 237, 255, .85); border-radius: 999px; padding: 8px 14px; font-size: .82rem; font-weight: 700; cursor: pointer; }
        .ai-step[aria-pressed="true"] { color: #fff; border-color: var(--ai-sky); }
        .ai-step__fill { position: absolute; inset: 0; background: rgba(180, 197, 255, .18); transform-origin: left; transform: scaleX(0); }
        .ai-step span { position: relative; }
        .ai-sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }

        /* ---------- Secciones claras ---------- */
        .ai-section { padding: 88px 0; }
        .ai-section--tight { padding: 64px 0; }
        .ai-flow { position: relative; display: grid; gap: 36px; margin-top: 48px; }
        @media (min-width: 900px) { .ai-flow { grid-template-columns: repeat(3, 1fr); gap: 40px; } }
        .ai-flow__line { display: none; }
        @media (min-width: 900px) { .ai-flow__line { display: block; position: absolute; left: 64px; width: calc(100% - 64px - 26%); top: 31px; height: 2px; } }
        .ai-flow__line path { stroke-dasharray: 6 8; animation: ai-dash 1.4s linear infinite; }
        @keyframes ai-dash { to { stroke-dashoffset: -28; } }
        .ai-node { position: relative; }
        .ai-node__icon { position: relative; z-index: 1; display: grid; place-items: center; width: 64px; height: 64px; border-radius: 20px; background: var(--ai-paper); border: 1px solid var(--ai-line); color: var(--ai-blue); box-shadow: 0 14px 30px -18px rgba(0, 53, 148, .45); }
        .ai-node__icon .material-symbols-outlined { font-size: 30px; }
        .ai-node--me .ai-node__icon { background: var(--ai-blue); color: #fff; border-color: var(--ai-blue); }
        .ai-node h3 { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 800; font-size: 1.3rem; letter-spacing: -0.02em; margin: 20px 0 8px; }
        .ai-node p { margin: 0; color: var(--ai-muted); line-height: 1.6; max-width: 40ch; }

        .ai-asks { columns: 1; column-gap: 16px; margin-top: 36px; }
        @media (min-width: 768px) { .ai-asks { columns: 2; } }
        .ai-ask { break-inside: avoid; display: flex; gap: 12px; align-items: flex-start; margin: 0 0 14px; padding: 14px 16px; border-radius: 18px 18px 18px 6px; background: var(--ai-paper); border: 1px solid var(--ai-line); font-size: 1.02rem; line-height: 1.5; color: var(--ai-text); }
        .ai-ask .material-symbols-outlined { color: var(--ai-blue); font-size: 22px; flex: none; margin-top: 1px; }

        .ai-connect { background: var(--ai-paper); border: 1px solid var(--ai-line); border-radius: 28px; padding: 28px 20px; margin-top: 28px; box-shadow: 0 30px 60px -40px rgba(0, 53, 148, .35); }
        @media (min-width: 768px) { .ai-connect { padding: 40px; } }

        .ai-trust { display: grid; gap: 0; margin-top: 36px; border-top: 1px solid var(--ai-line); }
        @media (min-width: 900px) { .ai-trust { grid-template-columns: repeat(3, 1fr); border-top: 0; } }
        .ai-trust__item { display: flex; gap: 16px; padding: 22px 0; border-bottom: 1px solid var(--ai-line); }
        @media (min-width: 900px) { .ai-trust__item { flex-direction: column; padding: 4px 28px 4px 0; border-bottom: 0; } .ai-trust__item + .ai-trust__item { padding-left: 28px; border-left: 1px solid var(--ai-line); } }
        .ai-trust__item .material-symbols-outlined { color: var(--ai-ok); font-size: 30px; }
        .ai-trust__item h3 { font-weight: 800; font-size: 1.1rem; margin: 0 0 6px; }
        .ai-trust__item p { margin: 0; color: var(--ai-muted); line-height: 1.6; }

        .ai-faq { margin-top: 28px; border-top: 1px solid var(--ai-line); max-width: 820px; }
        .ai-faq details { border-bottom: 1px solid var(--ai-line); }
        .ai-faq summary { list-style: none; cursor: pointer; display: flex; justify-content: space-between; gap: 16px; align-items: center; padding: 20px 0; font-weight: 700; font-size: 1.08rem; }
        .ai-faq summary::-webkit-details-marker { display: none; }
        .ai-faq summary .material-symbols-outlined { transition: transform .3s var(--ai-ease); color: var(--ai-blue); }
        .ai-faq details[open] summary .material-symbols-outlined { transform: rotate(45deg); }
        .ai-faq details p { margin: 0 0 20px; color: var(--ai-muted); line-height: 1.65; max-width: 68ch; }

        .ai-final { color: #fff; text-align: center; padding: 80px 0; }
        .ai-final .ai-h2 { color: #fff; max-width: 22ch; margin: 0 auto; }
        .ai-final p { color: rgba(232, 237, 255, .85); margin: 18px auto 30px; max-width: 56ch; line-height: 1.6; }

        .ai-foot { background: var(--ai-ground); border-top: 1px solid var(--ai-line); }
        .ai-foot__in { display: flex; flex-direction: column; gap: 16px; justify-content: space-between; padding: 36px 0; font-size: .9rem; color: var(--ai-muted); }
        @media (min-width: 768px) { .ai-foot__in { flex-direction: row; } }
        .ai-foot a { color: inherit; text-decoration: none; margin-right: 22px; }
        .ai-foot a:hover { color: var(--ai-blue); }

        @media (prefers-reduced-motion: reduce) {
            .ai-page *, .ai-page *::before, .ai-page *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body class="bg-background text-on-surface text-body-md ai-page">

@include('landing.partials.site-nav', ['registerUrl' => $registerUrl, 'navCta' => $t('nav_cta')])

<main>
    {{-- Primer pantallazo: titular + la carta que se edita sola --}}
    <section class="ai-stage" aria-labelledby="ai-title">
        <div class="ai-wrap ai-stage__grid">
            <div>
                <nav class="ai-lang" aria-label="{{ $t('switch_label') }}">
                    @foreach (\App\Http\Controllers\AiAssistantController::LOCALE_PATHS as $code => $path)
                        @if ($code === $locale)
                            <span aria-current="true" lang="{{ $code }}">{{ strtoupper($code) }}</span>
                        @else
                            <a href="{{ url($path) }}" hreflang="{{ $code }}" lang="{{ $code }}">{{ strtoupper($code) }}</a>
                        @endif
                    @endforeach
                </nav>
                <h1 id="ai-title" class="ai-title">{{ $t('hero.title') }}</h1>
                <p class="ai-stage__lead">{{ $t('hero.lead') }}</p>
                <div class="ai-stage__actions">
                    <a href="{{ $registerUrl }}" class="ai-btn ai-btn--primary" data-wn-analytics-cta="asistente_ia_hero_register">{{ $t('hero.cta') }}</a>
                    <a href="#conectar" class="ai-btn ai-btn--ghost">{{ $t('hero.secondary') }}</a>
                </div>
                <p class="ai-stage__note">{{ $t('hero.note') }}</p>
                <div class="ai-works">
                    <span>{{ $t('hero.works_with') }}</span>
                    <strong>Claude</strong><strong>ChatGPT</strong><strong>Gemini</strong>
                    <code>MCP</code>
                </div>
            </div>

            <figure class="ai-demo" data-ai-demo>
                <figcaption class="ai-sr">{{ $t('demo.label') }}: {{ collect($steps)->pluck('ask')->implode(' ') }}</figcaption>
                <div class="ai-demo__scene" aria-hidden="true">
                    <div class="ai-chat">
                        <div class="ai-chat__bar"><span class="ai-chat__dot"></span>{{ $t('demo.assistant') }} · Webnu</div>
                        <div class="ai-msg ai-msg--you ai-fade"><small>{{ $t('demo.you') }}</small><span data-ai-ask>{{ end($steps)['ask'] }}</span></div>
                        <div class="ai-tool ai-fade" data-ai-tool data-off><span class="ai-tool__spin"></span>{{ $t('demo.reading') }} <code>webnu_menu_detail</code></div>
                        <div class="ai-msg ai-msg--ai ai-fade" data-ai-reply><small>{{ $t('demo.assistant') }}</small><span data-ai-reply-text>{{ end($steps)['reply'] }}</span></div>
                    </div>

                    <div class="ai-menu">
                        <div class="ai-menu__head">
                            <span class="ai-menu__venue">{{ $t('demo.venue') }}</span>
                            <span class="ai-menu__tag">{{ $t('demo.label') }}</span>
                        </div>
                        <div class="ai-sec">
                            <div class="ai-sec__name">{{ $t('demo.sections.coffee') }}</div>
                            @foreach ([['espresso', 140], ['cortado', 160], ['latte', 180]] as [$key, $cents])
                                <div class="ai-row is-applied" data-change="0">
                                    <span>{{ $t('demo.items.' . $key) }}</span><span class="ai-row__dots"></span>
                                    <span class="ai-price"><s>{{ $price($cents) }}</s><span class="old-plain">{{ $price($cents) }}</span><span class="new">{{ $price($cents + 50) }}</span></span>
                                </div>
                            @endforeach
                        </div>
                        <div class="ai-sec">
                            <div class="ai-sec__name">{{ $t('demo.sections.starters') }}</div>
                            <div class="ai-row">
                                <span>{{ $t('demo.items.bravas') }}</span><span class="ai-row__dots"></span><span class="ai-price">{{ $price(650) }}</span>
                            </div>
                            <div class="ai-add is-applied" data-change="1"><div>
                                <div class="ai-row">
                                    <span>{{ $t('demo.items.croquetas') }}<span class="ai-new-tag">{{ $t('demo.new') }}</span><span class="ai-row__sub">{{ $t('demo.allergens') }}</span></span><span class="ai-row__dots"></span><span class="ai-price">{{ $price(850) }}</span>
                                </div>
                            </div></div>
                        </div>
                        <div class="ai-add is-applied" data-change="2"><div>
                            <div class="ai-sec">
                                <div class="ai-sec__name">{{ $t('demo.sections.desserts') }}<span class="ai-new-tag">{{ $t('demo.new') }}</span></div>
                                <div class="ai-row"><span>{{ $t('demo.items.cheesecake') }}</span><span class="ai-row__dots"></span><span class="ai-price">{{ $price(550) }}</span></div>
                                <div class="ai-row"><span>{{ $t('demo.items.flan') }}</span><span class="ai-row__dots"></span><span class="ai-price">{{ $price(400) }}</span></div>
                            </div>
                        </div></div>
                    </div>

                    <div class="ai-approve" data-ai-approve data-state="approved">
                        <div>
                            <div class="ai-approve__label">Webnu · {{ __('ai_assistant.meta.breadcrumb') }}</div>
                            <div class="ai-approve__title" data-ai-approve-title>{{ $t('demo.sections.desserts') }}</div>
                            <span class="ai-stamp" data-ai-stamp data-state="approved" data-pending="{{ $t('demo.pending') }}" data-approved="{{ $t('demo.approved') }}">{{ $t('demo.approved') }}</span>
                        </div>
                        <span class="ai-approve__btn" data-ai-accept>{{ $t('demo.accept') }}</span>
                    </div>
                </div>

                <div class="ai-steps" role="group" aria-label="{{ $t('demo.label') }}">
                    @foreach ($steps as $i => $step)
                        <button type="button" class="ai-step" data-ai-step="{{ $i }}" aria-pressed="{{ $loop->last ? 'true' : 'false' }}" data-ask="{{ $step['ask'] }}" data-reply="{{ $step['reply'] }}" data-title="{{ [$t('demo.sections.coffee'), $t('demo.items.croquetas'), $t('demo.sections.desserts')][$i] }}">
                            <span class="ai-step__fill" data-ai-fill></span><span>{{ $i + 1 }} · {{ [$isEs ? 'Precios' : 'Prices', $isEs ? 'Plato nuevo' : 'New dish', $isEs ? 'Sección nueva' : 'New section'][$i] }}</span>
                        </button>
                    @endforeach
                </div>
            </figure>
        </div>
    </section>

    {{-- Cómo funciona: el recorrido de una petición --}}
    <section class="ai-section" aria-labelledby="ai-how">
        <div class="ai-wrap">
            <h2 id="ai-how" class="ai-h2">{{ $t('story.title') }}</h2>
            <p class="ai-lead" style="margin-top:14px">{{ $t('story.caption') }}</p>
            <div class="ai-flow">
                <svg class="ai-flow__line" viewBox="0 0 100 2" preserveAspectRatio="none" aria-hidden="true"><path d="M0 1 H100" stroke="#b4c5ff" stroke-width="2" vector-effect="non-scaling-stroke" fill="none"/></svg>
                @foreach ($how as $i => $item)
                    <div class="ai-node {{ $i === 2 ? 'ai-node--me' : '' }}">
                        <div class="ai-node__icon"><span class="material-symbols-outlined" aria-hidden="true">{{ ['forum', 'edit_note', 'task_alt'][$i] }}</span></div>
                        <h3>{{ $item['t'] }}</h3>
                        <p>{{ $item['d'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Ejemplos de peticiones --}}
    <section class="ai-section--tight" style="background:#f3f3f9" aria-labelledby="ai-examples">
        <div class="ai-wrap">
            <h2 id="ai-examples" class="ai-h2">{{ $t('examples.title') }}</h2>
            <div class="ai-asks">
                @foreach (__('ai_assistant.examples.items') as $example)
                    <p class="ai-ask"><span class="material-symbols-outlined" aria-hidden="true">chat_bubble</span><span>«{{ $example }}»</span></p>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Conectar paso a paso --}}
    <section id="conectar" class="ai-section" style="scroll-margin-top:5rem" aria-labelledby="ai-connect">
        <div class="ai-wrap">
            <h2 id="ai-connect" class="ai-h2">{{ $t('connect.title') }}</h2>
            <p class="ai-lead" style="margin-top:14px">{{ $t('connect.lead') }}</p>
            <div class="ai-connect">
                @include('asistente-ia.partials.guide', ['mcpUrl' => $mcpUrl])
            </div>
        </div>
    </section>

    {{-- Seguridad --}}
    <section class="ai-section--tight" aria-labelledby="ai-trust">
        <div class="ai-wrap">
            <h2 id="ai-trust" class="ai-h2">{{ $t('trust.title') }}</h2>
            <div class="ai-trust">
                @foreach (__('ai_assistant.trust.items') as $i => $item)
                    <div class="ai-trust__item">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ ['draft', 'lock', 'link_off'][$i] }}</span>
                        <div><h3>{{ $item['t'] }}</h3><p>{{ $item['d'] }}</p></div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Preguntas frecuentes --}}
    <section class="ai-section" aria-labelledby="ai-faq">
        <div class="ai-wrap">
            <h2 id="ai-faq" class="ai-h2">{{ $t('faq.title') }}</h2>
            <div class="ai-faq">
                @foreach ($faq as $item)
                    <details>
                        <summary>{{ $item['q'] }}<span class="material-symbols-outlined" aria-hidden="true">add</span></summary>
                        <p>{{ $item['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Cierre --}}
    <section class="ai-stage ai-final" aria-labelledby="ai-final">
        <div class="ai-wrap" style="position:relative">
            <h2 id="ai-final" class="ai-h2">{{ $t('final.title') }}</h2>
            <p>{{ $t('final.lead') }}</p>
            <a href="{{ $registerUrl }}" class="ai-btn ai-btn--primary" data-wn-analytics-cta="asistente_ia_footer_register">{{ $t('final.cta') }}</a>
        </div>
    </section>
</main>

<footer class="ai-foot">
    <div class="ai-wrap ai-foot__in">
        <p style="margin:0">© {{ date('Y') }} Webnu.es</p>
        <div>
            <a href="{{ route('blog.hub') }}">{{ $t('footer.blog') }}</a>
            <a href="{{ route('legal.privacy') }}">{{ $t('footer.privacy') }}</a>
            <a href="{{ route('legal.terms') }}">{{ $t('footer.terms') }}</a>
            <a href="#" data-manage-cookies>{{ $t('footer.cookies') }}</a>
        </div>
    </div>
</footer>

<script>
(function () {
    var demo = document.querySelector('[data-ai-demo]');
    if (!demo) return;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var buttons = Array.prototype.slice.call(demo.querySelectorAll('[data-ai-step]'));
    var changes = Array.prototype.slice.call(demo.querySelectorAll('[data-change]'));
    var ask = demo.querySelector('[data-ai-ask]');
    var tool = demo.querySelector('[data-ai-tool]');
    var reply = demo.querySelector('[data-ai-reply]');
    var replyText = demo.querySelector('[data-ai-reply-text]');
    var approve = demo.querySelector('[data-ai-approve]');
    var approveTitle = demo.querySelector('[data-ai-approve-title]');
    var stamp = demo.querySelector('[data-ai-stamp]');
    var accept = demo.querySelector('[data-ai-accept]');
    var run = 0, paused = false, visible = true, current = buttons.length - 1;

    function wait(ms, id) {
        return new Promise(function (resolve, reject) {
            var left = ms, last = Date.now();
            (function tick() {
                if (id !== run) return reject();
                var now = Date.now();
                if (!paused && visible) left -= now - last;
                last = now;
                left <= 0 ? resolve() : setTimeout(tick, 40);
            })();
        });
    }
    function setChange(i, state) {
        changes.forEach(function (el) {
            if (+el.getAttribute('data-change') !== i) return;
            el.classList.remove('is-pending', 'is-applied');
            if (state) el.classList.add(state);
        });
    }
    function setStamp(state) {
        stamp.setAttribute('data-state', state);
        approve.setAttribute('data-state', state);
        stamp.textContent = stamp.getAttribute('data-' + state);
    }
    function fill(i, ms) {
        buttons.forEach(function (b, j) {
            b.setAttribute('aria-pressed', j === i ? 'true' : 'false');
            var f = b.querySelector('[data-ai-fill]');
            f.style.transition = 'none';
            f.style.transform = 'scaleX(' + (j < i ? 1 : 0) + ')';
            if (j === i && ms) { f.offsetWidth; f.style.transition = 'transform ' + ms + 'ms linear'; f.style.transform = 'scaleX(1)'; }
        });
    }

    async function play(i, id) {
        current = i;
        var b = buttons[i];
        for (var k = 0; k < changes.length; k++) setChange(k, k < i ? 'is-applied' : null);
        fill(i, reduce ? 0 : 7600);
        approveTitle.textContent = b.getAttribute('data-title');
        tool.setAttribute('data-off', ''); reply.setAttribute('data-off', ''); approve.style.opacity = reduce ? 1 : 0;
        var text = b.getAttribute('data-ask');
        if (reduce) {
            ask.textContent = text; replyText.textContent = b.getAttribute('data-reply');
            reply.removeAttribute('data-off'); setChange(i, 'is-pending'); setStamp('pending');
            return;
        }
        ask.textContent = ''; ask.classList.add('ai-caret');
        for (var c = 1; c <= text.length; c++) { ask.textContent = text.slice(0, c); await wait(26, id); }
        ask.classList.remove('ai-caret');
        await wait(300, id); tool.removeAttribute('data-off');
        await wait(1100, id); tool.setAttribute('data-off', '');
        setChange(i, 'is-pending'); setStamp('pending');
        replyText.textContent = b.getAttribute('data-reply'); reply.removeAttribute('data-off');
        approve.style.transition = 'opacity .45s cubic-bezier(.16,1,.3,1)'; approve.style.opacity = 1;
        await wait(1700, id);
        accept.classList.add('is-pressed'); await wait(180, id); accept.classList.remove('is-pressed');
        setStamp('approved'); setChange(i, 'is-applied');
        await wait(1900, id);
    }
    async function loop(start) {
        var id = ++run;
        try {
            for (var i = start; ; i = (i + 1) % buttons.length) {
                if (i === 0 && start !== 0) { start = 0; }
                await play(i, id);
                if (reduce) return;
                if (i === buttons.length - 1) await wait(1400, id);
            }
        } catch (e) { /* cancelado */ }
    }
    buttons.forEach(function (b, i) { b.addEventListener('click', function () { loop(i); }); });
    demo.addEventListener('mouseenter', function () { paused = true; });
    demo.addEventListener('mouseleave', function () { paused = false; });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) { visible = entries[0].isIntersecting; }).observe(demo);
    }
    if (!reduce) loop(0);
})();
</script>
</body>
</html>
