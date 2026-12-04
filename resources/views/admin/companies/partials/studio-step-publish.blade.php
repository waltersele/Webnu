<div class="wn-studio-step d-none" data-step="publish">
    <div class="mb-4">
        <h5 class="fw-semibold mb-1">Publicación</h5>
        <p class="text-muted small mb-0">Controla si la carta es visible y qué pueden hacer tus clientes.</p>
    </div>

    <div class="card border mb-3">
        <div class="card-body d-flex align-items-start gap-3">
            <div class="form-check form-switch flex-shrink-0 mt-1">
                <input type="checkbox" class="form-check-input" name="enabled" value="1" id="company-enabled-switch" {{ $company->enabled ? 'checked' : '' }}>
            </div>
            <div>
                <label class="form-check-label fw-semibold d-block mb-1" for="company-enabled-switch">Carta publicada</label>
                <p class="text-muted small mb-0">Si está desactivada, los clientes no podrán ver la carta en tu enlace público.</p>
            </div>
        </div>
    </div>

    <div class="card border mb-4">
        <div class="card-body d-flex align-items-start gap-3">
            <div class="form-check form-switch flex-shrink-0 mt-1">
                <input type="checkbox" class="form-check-input" name="reservation" value="1" id="company-reservation-switch" {{ $company->reservation ? 'checked' : '' }}>
            </div>
            <div>
                <label class="form-check-label fw-semibold d-block mb-1" for="company-reservation-switch">Reservas desde la carta</label>
                <p class="text-muted small mb-0">Añade un enlace discreto «Reservar mesa» al pie de la carta y activa tu página de reservas, que puedes compartir en Google, Instagram o WhatsApp.</p>
            </div>
        </div>
    </div>

    @php
        $shoowStatus = $shoowStatus ?? ($company->shoow_api_key ? 'unknown' : 'disconnected');
        $shoowUrl = rtrim((string) config('services.shoow.url'), '/');
    @endphp
    <div class="card border mb-4" id="wn-shoow-card" data-shoow-status="{{ $shoowStatus }}">
        <style>#wn-shoow-card .btn{text-transform:none}</style>
        <div class="card-body">
            <h6 class="fw-semibold mb-1">Reservas con SHOOW</h6>
            @if (session('shoow-connected'))
                <div class="alert alert-success small py-2 mb-3">{{ session('shoow-connected') }}</div>
            @endif
            @if (session('shoow-error'))
                <div class="alert alert-danger small py-2 mb-3">{{ session('shoow-error') }}</div>
            @endif

            @if ($shoowStatus === 'disconnected')
                <p class="text-muted small mb-3">Conecta tu carta con SHOOW y las peticiones de mesa llegarán a tu panel de reservas, con tus horas libres, tus mesas y la confirmación al cliente. Si ya tienes cuenta en SHOOW, entra con ella; si no, se crea en un minuto con los datos de tu carta. Sin conectar, las peticiones siguen llegando por email.</p>
                @if (\App\Support\ShoowPartner::configured())
                    <a href="{{ route('admin.shoow.start', ['company' => $company->id]) }}" class="btn btn-primary" data-shoow-connect>Conectar con SHOOW</a>
                @else
                    <p class="small mb-0"><span class="badge bg-label-secondary">La conexión con SHOOW estará disponible muy pronto</span></p>
                @endif
            @else
                <p class="small mb-2">
                    @switch($shoowStatus)
                        @case('ready')
                            <span class="badge bg-label-success">Conectado · recibiendo reservas</span>
                            @break
                        @case('pending_onboarding')
                            <span class="badge bg-label-warning">Conectado · termina tu alta en SHOOW</span>
                            @break
                        @case('revoked')
                            <span class="badge bg-label-danger">La conexión ya no es válida</span>
                            @break
                        @default
                            <span class="badge bg-label-secondary">Conectado</span>
                    @endswitch
                </p>

                @if ($shoowStatus === 'pending_onboarding')
                    <p class="text-muted small mb-3">Falta poner tu horario y aforo en SHOOW. Hasta entonces, las peticiones siguen llegando por email.</p>
                    <a href="{{ $shoowUrl }}/onboarding" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Terminar el alta en SHOOW</a>
                @elseif ($shoowStatus === 'revoked')
                    <p class="text-muted small mb-3">Se desconectó desde SHOOW. Vuelve a conectar para recibir allí las reservas; mientras, llegan por email.</p>
                    @if (\App\Support\ShoowPartner::configured())
                        <a href="{{ route('admin.shoow.start', ['company' => $company->id]) }}" class="btn btn-primary btn-sm" data-shoow-connect>Volver a conectar</a>
                    @endif
                @else
                    <a href="{{ $shoowUrl }}/dashboard" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Abrir SHOOW</a>
                @endif

                <p class="text-muted small mt-3 mb-2">Consejo: instala SHOOW en tu móvil (ábrelo y pulsa «Instalar app») para ver las reservas al momento.</p>
                <div class="form-check mb-0">
                    <input type="checkbox" class="form-check-input" name="shoow_disconnect" value="1" id="company-shoow-disconnect">
                    <label class="form-check-label small" for="company-shoow-disconnect">Desconectar SHOOW al guardar</label>
                </div>
            @endif
        </div>
    </div>

    <div class="card bg-label-secondary border-0 mb-4">
        <div class="card-body">
            <h6 class="fw-semibold mb-2">Enlace de tu carta</h6>
            <p class="text-muted small mb-3">URL limpia y permanente para QR, cartelería y redes. Si el nombre ya existe, añadimos ciudad o un número (<code>la-brasa-2</code>).</p>
            <label class="form-label" for="company-slug">URL pública</label>
            <div class="input-group mb-2">
                <span class="input-group-text text-muted">{{ url('/carta') }}/</span>
                <input
                    type="text"
                    id="company-slug"
                    name="slug"
                    class="form-control font-monospace {{ $errors->has('slug') ? 'is-invalid' : '' }}"
                    value="{{ old('slug', $company->slug) }}"
                    pattern="[a-z0-9]+(-[a-z0-9]+)*"
                    maxlength="64"
                    autocomplete="off"
                    spellcheck="false"
                    @if ($company->isPublicSlugLocked()) readonly @endif
                >
                <a href="{{ $company->publicUrl() }}" target="_blank" rel="noopener" class="btn btn-primary">Abrir</a>
            </div>
            @error('slug')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @if ($company->isPublicSlugLocked())
                <p class="text-muted small mb-0">La URL queda fija al publicar para no romper los QR impresos. Si necesitas cambiarla, escríbenos a <a href="mailto:{{ \App\PlatformSetting::contactPublicEmail() }}">{{ \App\PlatformSetting::contactPublicEmail() }}</a>.</p>
            @else
                <p class="text-muted small mb-0">Solo minúsculas, números y guiones. Cambiarla invalida QR ya impresos con la URL anterior.</p>
            @endif

            @if ($company->reservation && filled($company->slug))
                @php $reservationUrl = route('public.company.reservation', ['companySlug' => $company->slug]); @endphp
                <hr class="my-3">
                <label class="form-label" for="company-reservation-url">Página de reservas</label>
                <div class="input-group mb-2">
                    <input type="text" id="company-reservation-url" class="form-control font-monospace" value="{{ $reservationUrl }}" readonly>
                    <button type="button" class="btn btn-outline-secondary" data-copy-target="#company-reservation-url">Copiar</button>
                    <a href="{{ $reservationUrl }}" target="_blank" rel="noopener" class="btn btn-primary">Abrir</a>
                </div>
                <p class="text-muted small mb-2">Separada de la carta: compártela en Google, Instagram o WhatsApp. La carta solo la enlaza desde el pie.</p>
                <a href="{{ route('admin.qrgenerator', ['company' => $company->id, 'target' => 'reservation', 'download' => 1]) }}" class="btn btn-sm btn-outline-primary">Descargar QR de reservas</a>
            @endif
        </div>
    </div>
</div>
<script>
document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.querySelector(btn.getAttribute('data-copy-target'));
        if (!input) { return; }
        var done = function () { var t = btn.textContent; btn.textContent = 'Copiado'; setTimeout(function () { btn.textContent = t; }, 1500); };
        if (navigator.clipboard) { navigator.clipboard.writeText(input.value).then(done); } else { input.select(); document.execCommand('copy'); done(); }
    });
});
</script>
