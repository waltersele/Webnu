{{--
    Portada: el asistente de IA (MCP) que el visitante prueba él mismo.
    Simulado en el navegador: no llama a ninguna IA. Reutiliza los textos de
    la demo de /asistente-ia (ai_assistant.demo.*) en los 6 idiomas.
--}}
@php
    $aiLocale = app()->getLocale();
    $aiT = fn (string $key) => __('ai_assistant.demo.' . $key);
    $aiPrice = fn (int $cents) => $aiLocale !== 'en'
        ? number_format($cents / 100, 2, ',', '.') . ' €'
        : '€' . number_format($cents / 100, 2);
    $aiSteps = array_values((array) __('ai_assistant.demo.steps'));
    $aiTitles = [$aiT('sections.coffee'), $aiT('items.croquetas'), $aiT('sections.desserts')];
    $aiAccept = $aiT('accept');
@endphp
<style>
    .hero-ai-notice { display: inline-flex; align-items: flex-start; gap: 8px; padding: 6px 2px; color: #004ac6; font-weight: 600; font-size: .95rem; text-decoration: none; }
    .hero-ai-notice__text { text-decoration: underline; text-decoration-color: rgba(0, 74, 198, .35); text-decoration-thickness: 2px; text-underline-offset: 5px; transition: text-decoration-color .2s; }
    .hero-ai-notice:hover .hero-ai-notice__text { text-decoration-color: currentColor; }
    .hero-ai-notice__icon { font-size: 20px; }
    .hero-ai-notice__end { white-space: nowrap; }
    .hero-ai-notice__arrow { font-size: 18px; margin-left: 4px; vertical-align: -4px; text-decoration: none; display: inline-block; transition: transform .25s cubic-bezier(.16, 1, .3, 1); }
    .hero-ai-notice:hover .hero-ai-notice__arrow { transform: translateY(3px); }
    .wn-ai { --ai-ink: #0a1433; --ai-ink-2: #0f2160; --ai-blue: #004ac6; --ai-blue-deep: #003594; --ai-sky: #b4c5ff; --ai-text: #141b2b; --ai-muted: #5b6477; --ai-line: #e5e7eb; --ai-ok: #15803d; --ai-ok-bg: #dcfce7; --ai-wait: #92400e; --ai-wait-bg: #fef3c7; --ai-ease: cubic-bezier(.16, 1, .3, 1); scroll-margin-top: 88px; }
    .wn-ai__stage { position: relative; overflow: hidden; color: #fff; border-radius: 28px; padding: 32px 18px 28px; background:
        radial-gradient(900px 460px at 85% 10%, rgba(0, 74, 198, .55), transparent 65%),
        radial-gradient(700px 400px at 0% 110%, rgba(0, 53, 148, .6), transparent 70%),
        linear-gradient(180deg, var(--ai-ink) 0%, var(--ai-ink-2) 100%);
        box-shadow: 0 40px 80px -48px rgba(10, 20, 51, .8); }
    @media (min-width: 768px) { .wn-ai__stage { border-radius: 36px; padding: 56px 48px 48px; } }
    .wn-ai ::selection { background: var(--ai-sky); color: var(--ai-ink); }
    .wn-ai :focus-visible { outline: 3px solid var(--ai-sky); outline-offset: 3px; border-radius: 10px; }

    .wn-ai__intro { display: grid; gap: 18px; }
    @media (min-width: 1024px) { .wn-ai__intro { grid-template-columns: minmax(0, 6fr) minmax(0, 5fr); gap: 56px; align-items: end; } }
    .wn-ai__title { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 800; font-size: clamp(2rem, 4.2vw, 3.4rem); line-height: 1.04; letter-spacing: -0.035em; margin: 0; text-wrap: balance; color: #fff; }
    .wn-ai__lead { margin: 0; font-size: 1.08rem; line-height: 1.6; color: rgba(232, 237, 255, .86); max-width: 54ch; text-wrap: pretty; }
    .wn-ai__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 18px; margin-top: 18px; }
    .wn-ai__cta { display: inline-flex; align-items: center; gap: .5rem; min-height: 50px; padding: 0 1.4rem; border-radius: 14px; background: #fff; color: var(--ai-blue-deep); font-weight: 700; text-decoration: none; box-shadow: 0 10px 30px -10px rgba(0, 0, 0, .55); transition: transform .2s var(--ai-ease), box-shadow .2s var(--ai-ease); }
    .wn-ai__cta:hover { transform: translateY(-2px); box-shadow: 0 16px 36px -12px rgba(0, 0, 0, .6); }
    .wn-ai__cta .material-symbols-outlined { font-size: 20px; }
    .wn-ai__plans { font-size: .88rem; color: rgba(232, 237, 255, .72); }
    .wn-ai__works { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 16px; margin-top: 18px; font-size: .85rem; color: rgba(232, 237, 255, .7); }
    .wn-ai__works strong { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-size: 1.05rem; color: #fff; letter-spacing: -0.01em; }

    .wn-ai__play { display: grid; gap: 22px; margin-top: 36px; padding-top: 32px; border-top: 1px solid rgba(180, 197, 255, .18); }
    @media (min-width: 1024px) { .wn-ai__play { grid-template-columns: minmax(0, 4fr) minmax(0, 7fr); gap: 40px; margin-top: 48px; padding-top: 40px; } }
    .wn-ai__try { margin: 0 0 12px; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 800; font-size: 1.15rem; letter-spacing: -0.01em; color: #fff; }
    .wn-ai__asks { display: grid; gap: 10px; }
    .wn-ai-ask { display: flex; align-items: flex-start; gap: 10px; width: 100%; text-align: left; padding: 14px 16px; border-radius: 18px 18px 18px 6px; border: 1px solid rgba(180, 197, 255, .3); background: rgba(255, 255, 255, .06); color: #eef2ff; font: inherit; font-size: .98rem; line-height: 1.45; cursor: pointer; transition: background .25s var(--ai-ease), border-color .25s, transform .2s var(--ai-ease); }
    .wn-ai-ask:hover:not([aria-disabled="true"]):not([data-state="active"]) { background: rgba(180, 197, 255, .14); border-color: var(--ai-sky); transform: translateY(-1px); }
    .wn-ai-ask .material-symbols-outlined { flex: none; font-size: 20px; color: var(--ai-sky); margin-top: 1px; }
    .wn-ai-ask .wn-ai-ask__done { display: none; color: #4ade80; }
    .wn-ai-ask[data-state="active"] { background: var(--ai-blue); border-color: var(--ai-blue); }
    .wn-ai-ask[data-state="active"] .material-symbols-outlined { color: #fff; }
    .wn-ai-ask[data-state="applied"] { cursor: default; color: rgba(232, 237, 255, .7); background: transparent; border-style: dashed; }
    .wn-ai-ask[data-state="applied"] .wn-ai-ask__icon { display: none; }
    .wn-ai-ask[data-state="applied"] .wn-ai-ask__done { display: inline; }
    .wn-ai-ask[aria-disabled="true"]:not([data-state="applied"]):not([data-state="active"]) { opacity: .55; cursor: wait; }
    .wn-ai__status { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 14px; min-height: 44px; margin: 12px 0 0; font-size: .95rem; font-weight: 600; color: rgba(232, 237, 255, .88); }
    .wn-ai__status[data-tone="turn"] { color: #fde68a; }
    .wn-ai__status[data-tone="ok"] { color: #86efac; }
    .wn-ai__reset { border: 1px solid rgba(180, 197, 255, .45); background: transparent; color: #fff; border-radius: 12px; padding: 8px 14px; font: inherit; font-size: .88rem; font-weight: 700; cursor: pointer; }
    .wn-ai__reset:hover { background: rgba(180, 197, 255, .12); }
    .wn-ai__reset { display: inline-flex; align-items: center; gap: 6px; }
    .wn-ai__reset .material-symbols-outlined { font-size: 18px; }
    .wn-ai__reset[hidden] { display: none; }
    @media (min-width: 1024px) { [data-wn-ai-next] { display: none !important; } }

    .wn-ai__scene { display: grid; gap: 14px; align-items: start; }
    @media (min-width: 768px) { .wn-ai__scene { grid-template-columns: minmax(0, 5fr) minmax(0, 6fr); gap: 18px; } }
    .wn-ai-chat { scroll-margin-top: 88px; background: rgba(10, 20, 51, .72); border: 1px solid rgba(180, 197, 255, .22); border-radius: 20px; padding: 14px; box-shadow: 0 30px 60px -30px rgba(0, 0, 0, .8); min-height: 236px; }
    .wn-ai-chat__bar { display: flex; align-items: center; gap: 8px; font-size: .75rem; color: rgba(232, 237, 255, .7); margin-bottom: 6px; }
    .wn-ai-chat__dot { width: 8px; height: 8px; border-radius: 50%; background: #34d399; box-shadow: 0 0 0 3px rgba(52, 211, 153, .2); }
    .wn-ai-msg { font-size: .92rem; line-height: 1.45; border-radius: 14px; padding: 10px 12px; margin-top: 8px; }
    .wn-ai-msg small { display: block; font-size: .7rem; font-weight: 700; opacity: .75; margin-bottom: 2px; }
    .wn-ai-msg--you { background: var(--ai-blue); color: #fff; margin-left: 12%; border-bottom-right-radius: 4px; }
    .wn-ai-msg--ai { background: rgba(255, 255, 255, .1); color: #eef2ff; margin-right: 8%; border-bottom-left-radius: 4px; }
    .wn-ai-tool { display: flex; align-items: center; gap: 8px; margin-top: 10px; font-size: .78rem; color: rgba(232, 237, 255, .75); }
    .wn-ai-tool code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: var(--ai-sky); }
    .wn-ai-tool__spin { width: 12px; height: 12px; border-radius: 50%; border: 2px solid rgba(180, 197, 255, .3); border-top-color: var(--ai-sky); animation: wn-ai-spin .8s linear infinite; }
    @keyframes wn-ai-spin { to { transform: rotate(360deg); } }
    .wn-ai-caret::after { content: ""; display: inline-block; width: 2px; height: 1em; margin-left: 2px; vertical-align: -2px; background: currentColor; animation: wn-ai-blink 1s steps(1) infinite; }
    @keyframes wn-ai-blink { 50% { opacity: 0; } }
    .wn-ai [data-hide] { display: none; }
    .wn-ai-in { animation: wn-ai-in .45s var(--ai-ease) both; }
    @keyframes wn-ai-in { from { opacity: 0; transform: translateY(6px); } }

    .wn-ai-menu { background: #fff; color: var(--ai-text); border-radius: 22px; padding: 20px 20px 16px; box-shadow: 0 40px 80px -30px rgba(0, 0, 0, .7); }
    .wn-ai-menu__head { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; border-bottom: 2px solid var(--ai-text); padding-bottom: 10px; }
    .wn-ai-menu__venue { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-weight: 800; font-size: 1.2rem; letter-spacing: -0.02em; }
    .wn-ai-menu__tag { text-align: right; font-size: .7rem; font-weight: 700; color: var(--ai-muted); text-transform: uppercase; letter-spacing: .08em; }
    .wn-ai-sec { margin-top: 12px; }
    .wn-ai-sec__name { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; font-size: .76rem; font-weight: 800; text-transform: uppercase; letter-spacing: .1em; color: var(--ai-blue); }
    .wn-ai-row { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; padding: 6px 8px; margin: 2px -8px 0; border-radius: 10px; font-size: .93rem; transition: background .5s var(--ai-ease); }
    .wn-ai-row__dots { flex: 1; border-bottom: 1px dotted #c7ccd6; transform: translateY(-4px); }
    .wn-ai-row__sub { display: block; font-size: .74rem; color: var(--ai-muted); }
    .wn-ai-price { font-variant-numeric: tabular-nums; font-weight: 700; white-space: nowrap; }
    .wn-ai-price s { color: #64748b; font-weight: 500; margin-right: 6px; text-decoration-thickness: 2px; }
    .wn-ai-new { display: inline-block; margin-left: 6px; font-size: .65rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--ai-ok); background: var(--ai-ok-bg); padding: 1px 6px; border-radius: 6px; vertical-align: 2px; }

    /* Estados: (ninguno) = antes · is-pending = propuesta · is-applied = aceptado */
    .wn-ai [data-change] .wn-ai-price s, .wn-ai [data-change] .wn-ai-price .new { display: none; }
    .wn-ai [data-change].is-pending { background: #f0fdf4; }
    .wn-ai [data-change].is-pending .wn-ai-price s { display: inline; }
    .wn-ai [data-change].is-pending .wn-ai-price .new { display: inline; color: var(--ai-ok); }
    .wn-ai [data-change].is-pending .wn-ai-price .old, .wn-ai [data-change].is-applied .wn-ai-price .old { display: none; }
    .wn-ai [data-change].is-applied .wn-ai-price .new { display: inline; }
    .wn-ai-add { display: grid; grid-template-rows: 0fr; opacity: 0; transition: grid-template-rows .6s var(--ai-ease), opacity .5s var(--ai-ease); }
    .wn-ai-add > div { overflow: hidden; }
    .wn-ai-add.is-pending, .wn-ai-add.is-applied { grid-template-rows: 1fr; opacity: 1; }
    .wn-ai-add.is-pending .wn-ai-row { background: #f0fdf4; }
    .wn-ai-add .wn-ai-new { display: none; }
    .wn-ai-add.is-pending .wn-ai-new { display: inline-block; }

    .wn-ai-approve { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 12px; background: #fff; color: var(--ai-text); border-radius: 16px; padding: 12px 12px 12px 16px; border: 1px solid var(--ai-line); box-shadow: 0 24px 50px -20px rgba(0, 0, 0, .65); }
    .wn-ai-approve__label { font-size: .72rem; font-weight: 700; color: var(--ai-muted); }
    .wn-ai-approve__title { font-weight: 700; font-size: .92rem; }
    .wn-ai-stamp { display: inline-flex; align-items: center; gap: 5px; font-size: .72rem; font-weight: 800; padding: 3px 8px; border-radius: 999px; margin-top: 4px; transition: background .4s, color .4s; }
    .wn-ai-stamp[data-state="pending"] { background: var(--ai-wait-bg); color: var(--ai-wait); }
    .wn-ai-stamp[data-state="approved"] { background: var(--ai-ok-bg); color: var(--ai-ok); }
    .wn-ai-accept { flex: none; min-height: 44px; border: 0; border-radius: 12px; padding: 0 18px; font: inherit; font-weight: 800; font-size: .92rem; color: #fff; background: var(--ai-blue); cursor: pointer; transition: transform .18s var(--ai-ease), background .3s, box-shadow .3s; }
    .wn-ai-accept:hover:not(:disabled) { background: var(--ai-blue-deep); }
    .wn-ai-accept:active:not(:disabled) { transform: scale(.94); }
    .wn-ai-accept[data-ready] { box-shadow: 0 0 0 0 rgba(0, 74, 198, .55); animation: wn-ai-ping 1.6s var(--ai-ease) infinite; }
    @keyframes wn-ai-ping { 70% { box-shadow: 0 0 0 12px rgba(0, 74, 198, 0); } 100% { box-shadow: 0 0 0 0 rgba(0, 74, 198, 0); } }
    .wn-ai-approve[data-state="approved"] .wn-ai-accept { display: none; }
    .wn-ai-accept[aria-disabled="true"] { cursor: default; }
    .wn-ai-sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    @media (prefers-reduced-motion: reduce) {
        .wn-ai *, .wn-ai *::after { animation: none !important; transition: none !important; }
    }
</style>

<section id="asistente-ia" class="wn-ai py-4 md:py-8" aria-labelledby="wn-ai-title">
    <div class="wn-ai__stage">
        <div class="wn-ai__intro">
            <h2 id="wn-ai-title" class="wn-ai__title">{{ __('landing.ai.title') }}</h2>
            <div>
                <p class="wn-ai__lead">{{ __('landing.ai.lead') }}</p>
                <div class="wn-ai__actions">
                    <a href="{{ \App\Http\Controllers\AiAssistantController::urlFor($aiLocale) }}" data-wn-analytics-cta="home_ai_assistant" class="wn-ai__cta">{{ __('landing.ai.cta') }} <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
                    <span class="wn-ai__plans">{{ __('landing.ai.plans') }}</span>
                </div>
                <p class="wn-ai__works">{{ __('landing.ai.works_with') }} <strong>Claude</strong> <strong>ChatGPT</strong> <strong>Gemini</strong></p>
            </div>
        </div>

        <div class="wn-ai__play" data-wn-ai
             data-turn="{{ __('landing.ai.your_turn', ['accept' => $aiAccept]) }}"
             data-done="{{ __('landing.ai.done') }}"
             data-all-done="{{ __('landing.ai.all_done') }}">
            <div>
                <p class="wn-ai__try" id="wn-ai-try">{{ __('landing.ai.try') }}</p>
                <div class="wn-ai__asks" role="group" aria-labelledby="wn-ai-try">
                    @foreach ($aiSteps as $i => $step)
                        <button type="button" class="wn-ai-ask" data-wn-ai-ask="{{ $i }}" data-state="idle" data-ask="{{ $step['ask'] }}" data-reply="{{ $step['reply'] }}" data-title="{{ $aiTitles[$i] ?? '' }}" data-wn-analytics-cta="home_ai_try_{{ $i + 1 }}">
                            <span class="material-symbols-outlined wn-ai-ask__icon" aria-hidden="true">chat_bubble</span>
                            <span class="material-symbols-outlined wn-ai-ask__done" aria-hidden="true">check_circle</span>
                            <span>{{ $step['ask'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="wn-ai__scene">
                <div class="wn-ai-chat">
                    <div class="wn-ai-chat__bar"><span class="wn-ai-chat__dot" aria-hidden="true"></span>{{ $aiT('assistant') }} · Webnu</div>
                    <div class="wn-ai-msg wn-ai-msg--ai" data-wn-ai-idle><small>{{ $aiT('assistant') }}</small>{{ __('landing.ai.idle') }}</div>
                    <div class="wn-ai-msg wn-ai-msg--you" data-wn-ai-you data-hide><small>{{ $aiT('you') }}</small><span data-wn-ai-you-text></span></div>
                    <div class="wn-ai-tool" data-wn-ai-tool data-hide><span class="wn-ai-tool__spin" aria-hidden="true"></span>{{ $aiT('reading') }} <code>webnu_menu_detail</code></div>
                    <div class="wn-ai-msg wn-ai-msg--ai" data-wn-ai-reply data-hide><small>{{ $aiT('assistant') }}</small><span data-wn-ai-reply-text></span></div>
                </div>

                <div>
                    <div class="wn-ai-menu" aria-label="{{ $aiT('label') }}: {{ $aiT('venue') }}" role="group">
                        <div class="wn-ai-menu__head">
                            <span class="wn-ai-menu__venue">{{ $aiT('venue') }}</span>
                            <span class="wn-ai-menu__tag">{{ $aiT('label') }}</span>
                        </div>
                        <div class="wn-ai-sec">
                            <div class="wn-ai-sec__name">{{ $aiT('sections.coffee') }}</div>
                            @foreach ([['espresso', 140], ['cortado', 160], ['latte', 180]] as [$key, $cents])
                                <div class="wn-ai-row" data-change="0">
                                    <span>{{ $aiT('items.' . $key) }}</span><span class="wn-ai-row__dots" aria-hidden="true"></span>
                                    <span class="wn-ai-price"><s>{{ $aiPrice($cents) }}</s><span class="old">{{ $aiPrice($cents) }}</span><span class="new">{{ $aiPrice($cents + 50) }}</span></span>
                                </div>
                            @endforeach
                        </div>
                        <div class="wn-ai-sec">
                            <div class="wn-ai-sec__name">{{ $aiT('sections.starters') }}</div>
                            <div class="wn-ai-row">
                                <span>{{ $aiT('items.bravas') }}</span><span class="wn-ai-row__dots" aria-hidden="true"></span><span class="wn-ai-price">{{ $aiPrice(650) }}</span>
                            </div>
                            <div class="wn-ai-add" data-change="1"><div>
                                <div class="wn-ai-row">
                                    <span>{{ $aiT('items.croquetas') }}<span class="wn-ai-new">{{ $aiT('new') }}</span><span class="wn-ai-row__sub">{{ $aiT('allergens') }}</span></span><span class="wn-ai-row__dots" aria-hidden="true"></span><span class="wn-ai-price">{{ $aiPrice(850) }}</span>
                                </div>
                            </div></div>
                        </div>
                        <div class="wn-ai-add" data-change="2"><div>
                            <div class="wn-ai-sec">
                                <div class="wn-ai-sec__name">{{ $aiT('sections.desserts') }}<span class="wn-ai-new">{{ $aiT('new') }}</span></div>
                                <div class="wn-ai-row"><span>{{ $aiT('items.cheesecake') }}</span><span class="wn-ai-row__dots" aria-hidden="true"></span><span class="wn-ai-price">{{ $aiPrice(550) }}</span></div>
                                <div class="wn-ai-row"><span>{{ $aiT('items.flan') }}</span><span class="wn-ai-row__dots" aria-hidden="true"></span><span class="wn-ai-price">{{ $aiPrice(400) }}</span></div>
                            </div>
                        </div></div>
                    </div>

                    <div class="wn-ai-approve" data-wn-ai-approve data-hide>
                        <div>
                            <div class="wn-ai-approve__label">Webnu · {{ __('ai_assistant.meta.breadcrumb') }}</div>
                            <div class="wn-ai-approve__title" data-wn-ai-approve-title></div>
                            <span class="wn-ai-stamp" data-wn-ai-stamp data-state="pending" data-pending="{{ $aiT('pending') }}" data-approved="{{ $aiT('approved') }}">{{ $aiT('pending') }}</span>
                        </div>
                        <button type="button" class="wn-ai-accept" data-wn-ai-accept disabled data-wn-analytics-cta="home_ai_accept" data-label="{{ $aiAccept }}" data-done-label="{{ $aiT('approved') }}">{{ $aiAccept }}</button>
                    </div>

                    <div class="wn-ai__status" data-wn-ai-status>
                        <span data-wn-ai-status-text></span>
                        <button type="button" class="wn-ai__reset" data-wn-ai-next hidden>{{ __('landing.ai.next') }} <span class="material-symbols-outlined" aria-hidden="true">arrow_upward</span></button>
                        <button type="button" class="wn-ai__reset" data-wn-ai-reset hidden>{{ __('landing.ai.reset') }}</button>
                    </div>
                    <p class="wn-ai-sr" data-wn-ai-live role="status" aria-live="polite"></p>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    var root = document.querySelector('[data-wn-ai]');
    if (!root) return;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var asks = Array.prototype.slice.call(root.querySelectorAll('[data-wn-ai-ask]'));
    var $ = function (s) { return root.querySelector(s); };
    var idle = $('[data-wn-ai-idle]'), you = $('[data-wn-ai-you]'), youText = $('[data-wn-ai-you-text]');
    var tool = $('[data-wn-ai-tool]'), reply = $('[data-wn-ai-reply]'), replyText = $('[data-wn-ai-reply-text]');
    var approve = $('[data-wn-ai-approve]'), approveTitle = $('[data-wn-ai-approve-title]');
    var stamp = $('[data-wn-ai-stamp]'), accept = $('[data-wn-ai-accept]');
    var status = $('[data-wn-ai-status]'), statusText = $('[data-wn-ai-status-text]'), reset = $('[data-wn-ai-reset]'), next = $('[data-wn-ai-next]'), live = $('[data-wn-ai-live]');
    var chat = $('.wn-ai-chat'), small = window.matchMedia('(max-width: 1023px)');
    function bring(el) { var r = el.getBoundingClientRect(); if (r.top < 70 || r.top > window.innerHeight * 0.5) el.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' }); }
    var run = 0, pending = null, applied = {}, busy = false;
    function off(el, yes) { yes ? el.setAttribute('aria-disabled', 'true') : el.removeAttribute('aria-disabled'); }
    function setAccept(state) {
        off(accept, state !== 'ready');
        state === 'ready' ? accept.setAttribute('data-ready', '') : accept.removeAttribute('data-ready');
        accept.textContent = accept.getAttribute(state === 'done' ? 'data-done-label' : 'data-label');
    }

    function show(el, on) { on ? el.removeAttribute('data-hide') : el.setAttribute('data-hide', ''); if (on && !reduce) { el.classList.remove('wn-ai-in'); void el.offsetWidth; el.classList.add('wn-ai-in'); } }
    function wait(ms, id) { return new Promise(function (ok, no) { setTimeout(function () { id === run ? ok() : no(); }, reduce ? 0 : ms); }); }
    function setChange(i, state) {
        root.querySelectorAll('[data-change="' + i + '"]').forEach(function (el) {
            el.classList.remove('is-pending', 'is-applied');
            if (state) el.classList.add(state);
        });
    }
    function say(text, tone, spoken) {
        statusText.textContent = text;
        tone ? status.setAttribute('data-tone', tone) : status.removeAttribute('data-tone');
        live.textContent = spoken || text;
    }
    function setStamp(state) { stamp.setAttribute('data-state', state); approve.setAttribute('data-state', state); stamp.textContent = stamp.getAttribute('data-' + state); }
    function lockAsks(lock, active) {
        asks.forEach(function (b, i) {
            var done = applied[i];
            b.setAttribute('data-state', done ? 'applied' : (i === active ? 'active' : 'idle'));
            b.disabled = !!done;
            off(b, lock && !done);
            b.setAttribute('aria-pressed', i === active ? 'true' : 'false');
        });
    }

    async function ask(i, kb) {
        if (busy || applied[i]) return;
        busy = true;
        var id = ++run, b = asks[i];
        if (pending !== null && pending !== i) setChange(pending, null);
        pending = null;
        lockAsks(true, i);
        accept.disabled = false; setAccept('wait');
        show(approve, false); show(tool, false); show(reply, false); show(idle, false);
        say(''); next.hidden = true;
        if (small.matches) bring(chat);
        var text = b.getAttribute('data-ask');
        show(you, true);
        try {
            if (reduce) { youText.textContent = text; }
            else {
                youText.textContent = ''; youText.classList.add('wn-ai-caret');
                for (var c = 1; c <= text.length; c++) { youText.textContent = text.slice(0, c); await wait(18, id); }
                youText.classList.remove('wn-ai-caret');
            }
            await wait(250, id); show(tool, true);
            await wait(1000, id); show(tool, false);
            replyText.textContent = b.getAttribute('data-reply'); show(reply, true);
            setChange(i, 'is-pending'); pending = i;
            approveTitle.textContent = b.getAttribute('data-title');
            setStamp('pending'); show(approve, true);
            setAccept('ready'); busy = false;
            say(root.getAttribute('data-turn'), 'turn', b.getAttribute('data-reply') + ' ' + root.getAttribute('data-turn'));
            lockAsks(false, i);
            if (kb) accept.focus({ preventScroll: true });
        } catch (e) { youText.classList.remove('wn-ai-caret'); busy = false; }
    }

    accept.addEventListener('click', function () {
        if (pending === null) return;
        var i = pending; pending = null;
        setAccept('done');
        setStamp('approved'); setChange(i, 'is-applied'); applied[i] = true;
        var all = asks.every(function (_, j) { return applied[j]; });
        lockAsks(false, -1);
        say(root.getAttribute(all ? 'data-all-done' : 'data-done'), 'ok');
        reset.hidden = !all; next.hidden = all;
        var first = asks.filter(function (_, j) { return !applied[j]; })[0];
        (small.matches ? (all ? reset : next) : (first || reset)).focus({ preventScroll: true });
    });
    asks.forEach(function (b, i) { b.addEventListener('click', function (e) { ask(i, e.detail === 0); }); });
    next.addEventListener('click', function () {
        var first = asks.filter(function (_, j) { return !applied[j]; })[0] || asks[0];
        bring(root); first.focus({ preventScroll: true });
    });
    reset.addEventListener('click', function () {
        run++; pending = null; applied = {}; busy = false;
        asks.forEach(function (_, i) { setChange(i, null); });
        show(you, false); show(tool, false); show(reply, false); show(approve, false); show(idle, true);
        reset.hidden = true; next.hidden = true; say('');
        if (small.matches) bring(root);
        lockAsks(false, -1);
        asks[0].focus({ preventScroll: true });
    });
})();
</script>
