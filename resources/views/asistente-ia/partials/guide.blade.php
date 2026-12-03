{{--
    Pasos para conectar Webnu con Claude, ChatGPT y Gemini. Se usa en la página pública
    (/asistente-ia) y en el panel (/admin/asistente-ia). Estilos propios (wn-ai-*) para que
    funcione igual con Tailwind (web) y con el CSS del panel.
    Parámetros: $mcpUrl.
    Los nombres de los menús son los de la ayuda oficial de cada asistente en diciembre de 2026.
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

<div data-wn-ai-guide>
    <p style="margin:0;font-weight:600">Dirección del conector de Webnu</p>
    <div class="wn-ai-url">
        <code data-wn-ai-url>{{ $mcpUrl }}</code>
        <button type="button" class="wn-ai-copy" data-wn-ai-copy>Copiar</button>
    </div>

    <div class="wn-ai-tabs" role="tablist">
        <button type="button" class="wn-ai-tab" role="tab" aria-selected="true" aria-controls="wn-ai-claude" data-wn-ai-tab="claude">Claude</button>
        <button type="button" class="wn-ai-tab" role="tab" aria-selected="false" aria-controls="wn-ai-chatgpt" data-wn-ai-tab="chatgpt">ChatGPT</button>
        <button type="button" class="wn-ai-tab" role="tab" aria-selected="false" aria-controls="wn-ai-gemini" data-wn-ai-tab="gemini">Gemini</button>
    </div>

    <section id="wn-ai-claude" class="wn-ai-panel" role="tabpanel" data-wn-ai-panel="claude">
        <h3>Claude (claude.ai, escritorio o móvil)</h3>
        <ol>
            <li>Entra en <strong>claude.ai</strong> y abre <strong>Personalizar → Conectores</strong>.</li>
            <li>Pulsa <strong>+</strong> y elige <strong>Añadir conector personalizado</strong>.</li>
            <li>Nombre: <strong>Webnu</strong>. URL: pega la dirección de arriba. Pulsa <strong>Añadir</strong>.</li>
            <li>Pulsa <strong>Conectar</strong>: se abre Webnu, inicias sesión con tu cuenta y pulsas <strong>Autorizar</strong>.</li>
            <li>En una conversación, abre el menú <strong>+</strong> → <strong>Conectores</strong> y comprueba que Webnu está activado. Ya puedes pedirle cosas.</li>
        </ol>
        <p class="wn-ai-note">Funciona en todos los planes de Claude (en el gratuito, un conector personalizado). En planes Team o Enterprise lo añade el administrador de la organización. <a href="https://support.claude.com/en/articles/11176164-use-connectors-to-extend-claude-s-capabilities" target="_blank" rel="noopener">Ayuda oficial de Claude</a>.</p>
    </section>

    <section id="wn-ai-chatgpt" class="wn-ai-panel" role="tabpanel" data-wn-ai-panel="chatgpt" hidden>
        <h3>ChatGPT (chatgpt.com)</h3>
        <ol>
            <li>En <strong>chatgpt.com</strong>, abre <strong>Configuración → Aplicaciones</strong> (en algunas cuentas, «Apps y conectores») → <strong>Configuración avanzada</strong> y activa el <strong>Modo desarrollador</strong>.</li>
            <li>Vuelve a Aplicaciones y pulsa <strong>Crear</strong>.</li>
            <li>Nombre: <strong>Webnu</strong>. URL del servidor MCP: pega la dirección de arriba. Autenticación: <strong>OAuth</strong>. Acepta el aviso y pulsa <strong>Crear</strong>.</li>
            <li>Se abre Webnu: inicias sesión y pulsas <strong>Autorizar</strong>.</li>
            <li>En una conversación, elige Webnu en el menú <strong>+</strong>. ChatGPT te pedirá confirmación antes de cada acción que cree un borrador.</li>
        </ol>
        <p class="wn-ai-note">El modo desarrollador depende de tu plan de ChatGPT: OpenAI lo indica para Business, Enterprise y Edu, y en otros planes de pago puede aparecer como beta. Si no ves la opción, tu plan aún no la tiene. <a href="https://help.openai.com/en/articles/12584461-developer-mode-and-mcp-apps-in-chatgpt" target="_blank" rel="noopener">Ayuda oficial de OpenAI</a>.</p>
    </section>

    <section id="wn-ai-gemini" class="wn-ai-panel" role="tabpanel" data-wn-ai-panel="gemini" hidden>
        <h3>Gemini (gemini.google.com)</h3>
        <div class="wn-ai-warn"><strong>Aviso:</strong> hoy Google solo permite conectar servidores propios en la web de Gemini, para cuentas personales, en Estados Unidos y en inglés. Desde España todavía no aparece la opción. En cuanto Google la abra aquí, estos son los pasos.</div>
        <ol>
            <li>En <strong>gemini.google.com</strong> (en el ordenador), abre <strong>Ajustes → Apps</strong>.</li>
            <li>Añade una app personalizada (servidor MCP) con el nombre <strong>Webnu</strong> y pega la dirección de arriba.</li>
            <li>Inicia sesión en Webnu cuando te lo pida y pulsa <strong>Autorizar</strong>.</li>
        </ol>
        <p class="wn-ai-note">Mientras tanto, puedes usar Claude o ChatGPT con tu misma cuenta de Webnu.</p>
    </section>

    <p class="wn-ai-note">Los nombres de los menús son los de cada asistente a diciembre de 2026 y pueden cambiar. Si algo no coincide, escríbenos y te ayudamos.</p>
</div>

<script>
(function () {
    document.querySelectorAll('[data-wn-ai-guide]').forEach(function (root) {
        var copy = root.querySelector('[data-wn-ai-copy]');
        var url = root.querySelector('[data-wn-ai-url]');
        if (copy && url) copy.addEventListener('click', function () {
            var done = function () { copy.textContent = '¡Copiado!'; setTimeout(function () { copy.textContent = 'Copiar'; }, 2000); };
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
