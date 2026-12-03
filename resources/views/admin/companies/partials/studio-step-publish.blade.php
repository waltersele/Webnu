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
                <p class="text-muted small mb-0">Muestra el botón para que los clientes reserven mesa desde la carta digital.</p>
            </div>
        </div>
    </div>

    <div class="card border mb-4">
        <div class="card-body">
            <h6 class="fw-semibold mb-1">Conectar con SHOOW</h6>
            <p class="text-muted small mb-3">Las peticiones de mesa llegarán a tu panel de reservas de SHOOW para confirmarlas con un clic, y el cliente recibirá la confirmación. Crea la clave en SHOOW → Mi cuenta → Conectar con Webnu y pégala aquí. Sin clave, las peticiones siguen llegando por email.</p>
            <p class="small mb-3">
                ¿Aún no tienes SHOOW? <a href="{{ rtrim(config('services.shoow.url'), '/') }}/register" target="_blank" rel="noopener">Crea tu cuenta</a>.
                ¿Ya la tienes? <a href="{{ rtrim(config('services.shoow.url'), '/') }}/profile" target="_blank" rel="noopener">Abre Mi cuenta en SHOOW</a> para crear la clave.
            </p>
            @if($company->shoow_api_key)
                <p class="small mb-2"><span class="badge bg-label-success">Conectado</span></p>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" name="shoow_disconnect" value="1" id="company-shoow-disconnect">
                    <label class="form-check-label small" for="company-shoow-disconnect">Desconectar SHOOW</label>
                </div>
            @endif
            <label class="form-label" for="company-shoow-key">{{ $company->shoow_api_key ? 'Cambiar la clave' : 'Clave de SHOOW' }}</label>
            <input type="password" class="form-control @error('shoow_api_key') is-invalid @enderror" name="shoow_api_key" id="company-shoow-key" placeholder="sk_..." autocomplete="off">
            @error('shoow_api_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
        </div>
    </div>
</div>
