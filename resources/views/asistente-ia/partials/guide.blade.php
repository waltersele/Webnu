{{--
    Pasos para conectar Webnu con Claude, ChatGPT y Gemini. Se usa en la página pública
    (/asistente-ia) y en el panel (/admin/asistente-ia). Estilos propios (wn-ai-*) para que
    funcione igual con Tailwind (web) y con el CSS del panel.
    Parámetros: $mcpUrl.
    Textos en resources/lang/*/ai_assistant.php (guide.*).
--}}
<style>
    .wn-ai-url { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; background:#f8fafc; border:1px solid #e2e8f0; border-radius:.75rem; padding:.6rem .75rem; margin:.75rem 0; }
    .wn-ai-url code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size:.95rem; color:#0f172a; word-break:break-all; flex:1 1 14rem; }
    .wn-ai-copy { border:1px solid #cbd5e1; background:#fff; border-radius:.5rem; padding:.35rem .8rem; font-size:.85rem; font-weight:600; cursor:pointer; color:#0f172a; text-transform:none; }
    .wn-ai-copy:hover { border-color:#94a3b8; }
    .wn-ai-tabs { display:flex; flex-wrap:wrap; gap:.5rem; margin:1rem 0 1.25rem; }
    .wn-ai-tab { border:1px solid #e2e8f0; background:#fff; border-radius:999px; padding:.45rem 1rem; font-weight:600; font-size:.9rem; cursor:pointer; color:#334155; text-transform:none; }
    .wn-ai-tab[aria-selected="true"] { background:#0f172a; border-color:#0f172a; color:#fff; }
    .wn-ai-panel { border:1px solid #e2e8f0; border-radius:1rem; padding:1.25rem; background:#fff; }
    .wn-ai-panel[hidden] { display:none; }
    .wn-ai-panel h3 { font-size:1.15rem; font-weight:700; margin:0 0 .25rem; }
    .wn-ai-panel ol { margin:.75rem 0 0; padding-left:1.25rem; list-style:decimal; }
    .wn-ai-panel li { margin:.5rem 0; line-height:1.5; }
    .wn-ai-note { font-size:.85rem; color:#64748b; margin-top:.75rem; line-height:1.5; }
    .wn-ai-note a { color:inherit; text-decoration:underline; }
    .wn-ai-warn { background:#fffbeb; border:1px solid #fcd34d; color:#78350f; border-radius:.75rem; padding:.75rem 1rem; margin:.75rem 0; font-size:.9rem; line-height:1.5; }
</style>

@php
    $aiGuideTabs = [
        'claude' => 'https://support.claude.com/en/articles/11176164-use-connectors-to-extend-claude-s-capabilities',
        'chatgpt' => 'https://help.openai.com/en/articles/12584461-developer-mode-and-mcp-apps-in-chatgpt',
        'gemini' => null,
    ];
@endphp
<div data-wn-ai-guide data-copied-label="{{ __('ai_assistant.guide.copied') }}">
    <p style="margin:0;font-weight:600">{{ __('ai_assistant.guide.url_label') }}</p>
    <div class="wn-ai-url">
        <code data-wn-ai-url>{{ $mcpUrl }}</code>
        <button type="button" class="wn-ai-copy" data-wn-ai-copy>{{ __('ai_assistant.guide.copy') }}</button>
    </div>

    <div class="wn-ai-tabs" role="tablist">
        @foreach ($aiGuideTabs as $key => $help)
            <button type="button" class="wn-ai-tab" role="tab" id="wn-ai-tab-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="wn-ai-{{ $key }}" data-wn-ai-tab="{{ $key }}">{{ ['claude' => 'Claude', 'chatgpt' => 'ChatGPT', 'gemini' => 'Gemini'][$key] }}</button>
        @endforeach
    </div>

    @foreach ($aiGuideTabs as $key => $help)
        <section id="wn-ai-{{ $key }}" class="wn-ai-panel" role="tabpanel" aria-labelledby="wn-ai-tab-{{ $key }}" data-wn-ai-panel="{{ $key }}" @unless($loop->first) hidden @endunless>
            <h3>{{ __("ai_assistant.guide.$key.title") }}</h3>
            @if (\Illuminate\Support\Facades\Lang::has("ai_assistant.guide.$key.warning"))
                <div class="wn-ai-warn">{!! __("ai_assistant.guide.$key.warning") !!}</div>
            @endif
            <ol>
                @foreach (__("ai_assistant.guide.$key.steps") as $step)
                    <li>{!! $step !!}</li>
                @endforeach
            </ol>
            <p class="wn-ai-note">{{ __("ai_assistant.guide.$key.note") }}@if ($help) <a href="{{ $help }}" target="_blank" rel="noopener">{{ __('ai_assistant.guide.official_help') }}</a>.@endif</p>
        </section>
    @endforeach

    <p class="wn-ai-note">{{ __('ai_assistant.guide.menus_note') }}</p>
</div>

<script>
(function () {
    document.querySelectorAll('[data-wn-ai-guide]').forEach(function (root) {
        var copy = root.querySelector('[data-wn-ai-copy]');
        var url = root.querySelector('[data-wn-ai-url]');
        if (copy && url) copy.addEventListener('click', function () {
            var label = copy.textContent; var done = function () { copy.textContent = root.getAttribute('data-copied-label') || label; setTimeout(function () { copy.textContent = label; }, 2000); };
            if (navigator.clipboard) { navigator.clipboard.writeText(url.textContent.trim()).then(done, function () {}); }
        });
        root.querySelectorAll('[data-wn-ai-tab]').forEach(function (tab) {
            tab.addEventListener('click', function () {
                var key = tab.getAttribute('data-wn-ai-tab');
                root.querySelectorAll('[data-wn-ai-tab]').forEach(function (t) { t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
                root.querySelectorAll('[data-wn-ai-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-wn-ai-panel') !== key; });
            });
        });
    });
})();
</script>
