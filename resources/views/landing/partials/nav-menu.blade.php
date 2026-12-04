{{--
    Botón de menú y panel desplegable para pantallas estrechas (portada y landings).
    En anchos grandes los enlaces van en línea en la barra y este bloque se oculta.

    Parámetros:
    - $navLinks: [[href, texto], …] — los mismos enlaces que la barra.
    - $navExtraLinks (opcional): [[href, texto], …] — p. ej. «Iniciar sesión» si en móvil no se ve.
    - $navBreakpoint: 'lg' (desde 1024 px se oculta) o 'md' (desde 768 px).
--}}
@php
    $navExtraLinks = $navExtraLinks ?? [];
    $navBreakpoint = in_array($navBreakpoint ?? 'lg', ['md', 'lg'], true) ? $navBreakpoint : 'lg';
    $navMenuId = 'wn-nav-menu';
@endphp
<div class="wn-menu wn-menu--{{ $navBreakpoint }}" data-wn-menu>
    <button type="button"
            class="wn-menu__toggle"
            aria-expanded="false"
            aria-controls="{{ $navMenuId }}"
            aria-label="{{ __('landing.nav.menu') }}"
            data-label-open="{{ __('landing.nav.menu') }}"
            data-label-close="{{ __('landing.nav.menu_close') }}">
        <svg class="wn-menu__icon wn-menu__icon--open" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <svg class="wn-menu__icon wn-menu__icon--close" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
    <div class="wn-menu__panel" id="{{ $navMenuId }}" hidden>
        <ul class="wn-menu__list">
            @foreach($navLinks as [$href, $label])
                <li><a class="wn-menu__link" href="{{ $href }}">{{ $label }}</a></li>
            @endforeach
            @foreach($navExtraLinks as [$href, $label])
                <li class="wn-menu__extra"><a class="wn-menu__link" href="{{ $href }}">{{ $label }}</a></li>
            @endforeach
        </ul>
    </div>
</div>

@once
<style>
    .wn-menu__toggle {
        display: inline-flex; align-items: center; justify-content: center;
        width: 2.5rem; height: 2.5rem; flex: none;
        border: 1px solid #e2e6ef; border-radius: .5rem; background: #fff; color: #0f172a;
        cursor: pointer;
    }
    .wn-menu__toggle:hover { background: #f4f6fb; }
    .wn-menu__toggle:focus-visible { outline: 2px solid #004ac6; outline-offset: 2px; }
    .wn-menu__icon--close { display: none; }
    .wn-menu.is-open .wn-menu__icon--open { display: none; }
    .wn-menu.is-open .wn-menu__icon--close { display: block; }
    .wn-menu__panel {
        position: absolute; top: 100%; left: 0; right: 0;
        background: #fff; border-bottom: 1px solid #e2e6ef;
        box-shadow: 0 12px 24px -12px rgba(15, 23, 42, .25);
        padding: .5rem 1rem 1rem;
    }
    .wn-menu__panel[hidden] { display: none; }
    .wn-menu__list { list-style: none; margin: 0 auto; padding: 0; max-width: 40rem; }
    .wn-menu__link {
        display: block; padding: .85rem .25rem; border-bottom: 1px solid #eef1f6;
        color: #0f172a; font-weight: 500; font-size: 1rem; text-decoration: none;
    }
    .wn-menu__list li:last-child .wn-menu__link { border-bottom: 0; }
    .wn-menu__link:hover, .wn-menu__link:focus-visible { color: #004ac6; }
    .wn-menu__extra .wn-menu__link { color: #004ac6; }
    @media (min-width: 768px) { .wn-menu--md { display: none; } .wn-menu__extra { display: none; } }
    @media (min-width: 1024px) { .wn-menu--lg { display: none; } }
</style>
<script>
(function () {
    function init(root) {
        var btn = root.querySelector('.wn-menu__toggle');
        var panel = root.querySelector('.wn-menu__panel');
        if (!btn || !panel) return;
        function setOpen(open, focusButton) {
            root.classList.toggle('is-open', open);
            panel.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            btn.setAttribute('aria-label', open ? btn.dataset.labelClose : btn.dataset.labelOpen);
            if (!open && focusButton) btn.focus();
        }
        btn.addEventListener('click', function () { setOpen(panel.hidden); });
        panel.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !panel.hidden) setOpen(false, true);
        });
        document.addEventListener('click', function (e) {
            if (!panel.hidden && !root.contains(e.target)) setOpen(false);
        });
        window.addEventListener('resize', function () {
            if (!panel.hidden && getComputedStyle(root).display === 'none') setOpen(false);
        });
    }
    function boot() { document.querySelectorAll('[data-wn-menu]').forEach(init); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
</script>
@endonce
