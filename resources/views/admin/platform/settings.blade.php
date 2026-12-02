@extends('admin.layout')

@section('page_title', 'Configuración de plataforma')
@section('page_subtitle', 'Integraciones, IA, correo y contacto')

@section('page_actions')
    <a href="{{ route('admin.platform.dashboard') }}" class="btn btn-outline-secondary btn-sm">Volver</a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="alert alert-info mb-4">
            <strong>Portal comercial.</strong>
            Gestiona roles, cierres de venta y métricas en
            <a href="{{ route('admin.platform.sales.index') }}" class="alert-link">Gestión comercial</a>.
            Los comerciales inician sesión en el
            <a href="{{ route('sales.login') }}" class="alert-link" target="_blank" rel="noopener">portal comercial</a>
            (<code>/comercial/login</code>).
            Asigna el rol «comercial» desde <a href="{{ route('admin.platform.users.index') }}" class="alert-link">Clientes</a>
            o desde Gestión comercial.
        </div>

        {{-- Marca: logos, isotipo, favicon, OG --}}
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Marca</h5>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    Sube tus logotipos y los archivos de identidad de la plataforma. Se usarán en el panel, las cartas y los emails.
                </p>
                <div class="row g-4">
                    @foreach ($brandAssets as $key => $asset)
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <div class="d-flex align-items-start gap-3 mb-2">
                                    <div class="bg-light border rounded d-flex align-items-center justify-content-center" style="width:96px;height:96px;flex-shrink:0;overflow:hidden;">
                                        <img src="{{ $asset['url'] }}" alt="{{ $asset['label'] }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">{{ $asset['label'] }}</h6>
                                        <p class="small text-muted mb-1">{{ $asset['recommended_size'] }}</p>
                                        @if ($asset['has_custom'])
                                            <span class="badge bg-success">Personalizado</span>
                                        @else
                                            <span class="badge bg-secondary">Por defecto</span>
                                        @endif
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('admin.platform.settings.brand.upload', $key) }}" enctype="multipart/form-data" class="mb-2">
                                    @csrf
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="file" accept="{{ $asset['accept'] }}" class="form-control" required>
                                        <button type="submit" class="btn btn-primary">Subir</button>
                                    </div>
                                </form>
                                @if ($asset['has_custom'])
                                    <form method="POST" action="{{ route('admin.platform.settings.brand.delete', $key) }}"
                                          onsubmit="return confirm('¿Restablecer este recurso al valor por defecto?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0">Eliminar y usar el por defecto</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.platform.settings.update') }}" id="platform-settings-form">
            @csrf
            @method('PUT')

            {{-- Integraciones (API keys) --}}
            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">Integraciones (API keys)</h5>
                    <a href="{{ route('admin.platform.billing.index') }}" class="btn btn-sm btn-outline-primary">Facturación Stripe</a>
                </div>
                <div class="card-body">
                    <p class="text-muted">
                        <strong>Aquí se configuran todas las claves de integración</strong> (Stripe, Google, Gemini, TVPik, Pre-Alta, etc.).
                        Los secretos se guardan cifrados en la base de datos y tienen prioridad sobre el <code>.env</code> (útil solo como respaldo en despliegues automatizados).
                        Tras cambiar de cuenta Stripe, borra el catálogo local en Facturación y vuelve a crear los precios.
                    </p>

                    <h6 class="text-primary mt-2">Stripe (pagos)</h6>
                    @if ($integrations['stripe_secret_configured'])
                        <div class="alert alert-success py-2">
                            <i class="ri-check-line me-1"></i> Clave secreta configurada
                            @if ($integrations['stripe_secret_hint'])
                                <span class="text-muted">({{ $integrations['stripe_secret_hint'] }})</span>
                            @endif
                        </div>
                    @else
                        <div class="alert alert-warning py-2 mb-3">
                            Sin clave secreta de Stripe. El checkout y la facturación no funcionarán hasta configurarla aquí.
                        </div>
                    @endif

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="stripe_key" class="form-label">Clave publicable (pk_…)</label>
                            <input type="text" name="stripe_key" id="stripe_key" class="form-control font-monospace"
                                   value="{{ old('stripe_key', $integrations['stripe_key']) }}" placeholder="pk_test_..." autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label for="stripe_secret" class="form-label">Clave secreta (sk_…)</label>
                            <input type="password" name="stripe_secret" id="stripe_secret" class="form-control font-monospace"
                                   placeholder="{{ $integrations['stripe_secret_configured'] ? 'Dejar vacío para no cambiar' : 'sk_test_...' }}"
                                   autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label for="stripe_webhook_secret" class="form-label">Webhook signing secret (whsec_…)</label>
                            <input type="password" name="stripe_webhook_secret" id="stripe_webhook_secret" class="form-control font-monospace"
                                   placeholder="{{ $integrations['stripe_webhook_configured'] ? 'Dejar vacío para no cambiar (' . ($integrations['stripe_webhook_hint'] ?? '') . ')' : 'whsec_...' }}"
                                   autocomplete="off">
                            <div class="form-text">Endpoint: <code>{{ url('stripe/webhook') }}</code></div>
                        </div>
                    </div>

                    @if ($integrations['stripe_secret_configured'])
                        <div class="form-check mb-2">
                            <input type="checkbox" class="form-check-input" name="clear_stripe_secret" value="1" id="clear_stripe_secret">
                            <label class="form-check-label text-danger" for="clear_stripe_secret">Eliminar clave secreta guardada</label>
                        </div>
                    @endif
                    @if ($integrations['stripe_webhook_configured'])
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" name="clear_stripe_webhook_secret" value="1" id="clear_stripe_webhook_secret">
                            <label class="form-check-label text-danger" for="clear_stripe_webhook_secret">Eliminar webhook secret guardado</label>
                        </div>
                    @endif

                    <button type="submit" class="btn btn-outline-primary mb-4"
                            formaction="{{ route('admin.platform.settings.test-stripe') }}"
                            formmethod="post">
                        <i class="ri-bank-card-line me-1"></i> Probar conexión con Stripe
                    </button>

                    <hr>

                    <h6 class="text-primary">Google (inicio de sesión OAuth)</h6>
                    @if ($integrations['google_oauth_configured'])
                        <div class="alert alert-success py-2">
                            <i class="ri-check-line me-1"></i> OAuth configurado
                            @if ($integrations['google_client_secret_hint'])
                                <span class="text-muted">(secreto {{ $integrations['google_client_secret_hint'] }})</span>
                            @endif
                        </div>
                    @else
                        <div class="alert alert-warning py-2 mb-3">
                            Falta Client ID o Client Secret. El botón «Continuar con Google» en <code>/login</code> no aparecerá hasta completar ambos.
                        </div>
                    @endif
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="google_client_id" class="form-label">Client ID</label>
                            <input type="text" name="google_client_id" id="google_client_id" class="form-control font-monospace"
                                   value="{{ old('google_client_id', $integrations['google_client_id']) }}"
                                   placeholder="xxxx.apps.googleusercontent.com" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label for="google_client_secret" class="form-label">Client Secret</label>
                            <input type="password" name="google_client_secret" id="google_client_secret" class="form-control font-monospace"
                                   placeholder="{{ $integrations['google_client_secret_configured'] ? 'Dejar vacío para no cambiar (' . ($integrations['google_client_secret_hint'] ?? '') . ')' : 'GOCSPX-...' }}"
                                   autocomplete="off">
                        </div>
                        <div class="col-12">
                            <label for="google_redirect_uri" class="form-label">URI de redirección autorizada</label>
                            <input type="url" name="google_redirect_uri" id="google_redirect_uri" class="form-control font-monospace"
                                   value="{{ old('google_redirect_uri', $integrations['google_redirect_uri']) }}"
                                   placeholder="{{ $integrations['google_redirect_uri_default'] }}">
                            <div class="form-text">
                                Debe coincidir exactamente con la URI en
                                <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Google Cloud Console</a>.
                                Si lo dejas vacío al guardar, se usa: <code>{{ $integrations['google_redirect_uri_effective'] }}</code>
                            </div>
                        </div>
                    </div>
                    @if ($integrations['google_client_secret_configured'])
                        <div class="form-check mb-4">
                            <input type="checkbox" class="form-check-input" name="clear_google_client_secret" value="1" id="clear_google_client_secret">
                            <label class="form-check-label text-danger" for="clear_google_client_secret">Eliminar Client Secret guardado</label>
                        </div>
                    @endif

                    <h6 class="text-primary">Pre-Alta / worker de captura</h6>
                    @if ($integrations['pre_alta_ingest_configured'])
                        <div class="alert alert-success py-2">
                            <i class="ri-check-line me-1"></i> Clave de ingesta configurada
                            @if ($integrations['pre_alta_ingest_hint'])
                                <span class="text-muted">({{ $integrations['pre_alta_ingest_hint'] }})</span>
                            @endif
                        </div>
                    @else
                        <div class="alert alert-warning py-2 mb-3">
                            Sin clave de ingesta. Los endpoints <code>/api/pre-alta/ingest</code> y el worker externo responderán 503.
                        </div>
                    @endif
                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label for="pre_alta_ingest_key" class="form-label">Clave de ingesta (PRE_ALTA)</label>
                            <input type="password" name="pre_alta_ingest_key" id="pre_alta_ingest_key" class="form-control font-monospace"
                                   placeholder="{{ $integrations['pre_alta_ingest_configured'] ? 'Dejar vacío para no cambiar (' . ($integrations['pre_alta_ingest_hint'] ?? '') . ')' : 'Clave larga aleatoria (mín. 16 caracteres)' }}"
                                   autocomplete="off">
                            <div class="form-text">Misma clave en el worker como <code>WEBNU_DEMO_API_KEY</code> o <code>PRE_ALTA_INGEST_KEY</code>.</div>
                        </div>
                    </div>
                    @if ($integrations['pre_alta_ingest_configured'])
                        <div class="form-check mb-4">
                            <input type="checkbox" class="form-check-input" name="clear_pre_alta_ingest_key" value="1" id="clear_pre_alta_ingest_key">
                            <label class="form-check-label text-danger" for="clear_pre_alta_ingest_key">Eliminar clave de ingesta guardada</label>
                        </div>
                    @endif

                    <hr>

                    <h6 class="text-primary">Blog — Content Connector</h6>
                    <p class="text-muted small mb-3">
                        API en Webnu: <code>/api/content-connector/health</code>, <code>GET /api/content-connector/categories</code>, <code>GET/POST/PUT /api/content-connector/posts</code>.
                        Sonartop (u otro origen) publica artículos firmados con HMAC-SHA256.
                        Ver <code>docs/CONNECTOR.md</code> en el repositorio.
                    </p>
                    @if ($integrations['content_connector_configured'])
                        <div class="alert alert-success py-2">
                            <i class="ri-check-line me-1"></i> Secreto del conector configurado
                            @if ($integrations['content_connector_hint'])
                                <span class="text-muted">({{ $integrations['content_connector_hint'] }})</span>
                            @endif
                        </div>
                    @else
                        <div class="alert alert-warning py-2 mb-3">
                            Sin secreto. Los endpoints firmados del Content Connector responderán 503.
                        </div>
                    @endif
                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label for="content_connector_secret" class="form-label">Secreto HMAC (Content Connector)</label>
                            <input type="password" name="content_connector_secret" id="content_connector_secret" class="form-control font-monospace"
                                   placeholder="{{ $integrations['content_connector_configured'] ? 'Dejar vacío para no cambiar (' . ($integrations['content_connector_hint'] ?? '') . ')' : 'Clave larga aleatoria (mín. 16 caracteres)' }}"
                                   autocomplete="off">
                            <div class="form-text">
                                Mismo valor que <code>connector_secret</code> en Sonartop. Firma HMAC en hex sin prefijo (<code>X-Connector-Signature</code>).
                                Health público:
                                <a href="{{ $integrations['content_connector_health_url'] }}" target="_blank" rel="noopener">{{ $integrations['content_connector_health_url'] }}</a>
                            </div>
                        </div>
                    </div>
                    @if ($integrations['content_connector_configured'])
                        <div class="form-check mb-4">
                            <input type="checkbox" class="form-check-input" name="clear_content_connector_secret" value="1" id="clear_content_connector_secret">
                            <label class="form-check-label text-danger" for="clear_content_connector_secret">Eliminar secreto del conector guardado</label>
                        </div>
                    @endif

                    <hr>

                    <h6 class="text-primary">TVPik (pantallas)</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="tvpik_api_url" class="form-label">URL API TVPik</label>
                            <input type="url" name="tvpik_api_url" id="tvpik_api_url" class="form-control"
                                   value="{{ old('tvpik_api_url', $integrations['tvpik_api_url']) }}" placeholder="https://api.tvpik.com/api/v1">
                        </div>
                        <div class="col-md-6">
                            <label for="tvpik_web_url" class="form-label">URL app TVPik</label>
                            <input type="url" name="tvpik_web_url" id="tvpik_web_url" class="form-control"
                                   value="{{ old('tvpik_web_url', $integrations['tvpik_web_url']) }}">
                        </div>
                        <div class="col-md-6">
                            <label for="tvpik_app_key" class="form-label">App key TVPik</label>
                            <input type="password" name="tvpik_app_key" id="tvpik_app_key" class="form-control font-monospace"
                                   placeholder="{{ $integrations['tvpik_app_key_configured'] ? 'Dejar vacío para no cambiar (' . ($integrations['tvpik_app_key_hint'] ?? '') . ')' : 'Clave compartida con TVPik' }}"
                                   autocomplete="off">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="tvpik_stub_screens" value="1" id="tvpik_stub_screens"
                                       @if(old('tvpik_stub_screens', $integrations['tvpik_stub_screens'])) checked @endif>
                                <label class="form-check-label" for="tvpik_stub_screens">Pantallas de demostración (desarrollo)</label>
                            </div>
                        </div>
                    </div>
                    @if ($integrations['tvpik_app_key_configured'])
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" name="clear_tvpik_app_key" value="1" id="clear_tvpik_app_key">
                            <label class="form-check-label text-danger" for="clear_tvpik_app_key">Eliminar app key TVPik guardada</label>
                        </div>
                    @endif

                    <h6 class="text-primary">Cartelería digital (API /api/signage)</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="digital_signage_app_key" class="form-label">App key cartelería</label>
                            <input type="password" name="digital_signage_app_key" id="digital_signage_app_key" class="form-control font-monospace"
                                   placeholder="{{ $integrations['digital_signage_app_key_configured'] ? 'Dejar vacío para no cambiar (' . ($integrations['digital_signage_app_key_hint'] ?? '') . ')' : 'DIGITAL_SIGNAGE_APP_KEY' }}"
                                   autocomplete="off">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="digital_signage_only_enabled" value="1" id="digital_signage_only_enabled"
                                       @if(old('digital_signage_only_enabled', $integrations['digital_signage_only_enabled'])) checked @endif>
                                <label class="form-check-label" for="digital_signage_only_enabled">Sincronizar solo productos activos</label>
                            </div>
                        </div>
                    </div>
                    @if ($integrations['digital_signage_app_key_configured'])
                        <div class="form-check mt-3">
                            <input type="checkbox" class="form-check-input" name="clear_digital_signage_app_key" value="1" id="clear_digital_signage_app_key">
                            <label class="form-check-label text-danger" for="clear_digital_signage_app_key">Eliminar app key cartelería guardada</label>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Escaneo IA --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Escaneo con IA (Gemini)</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">
                        Los restaurantes podrán escanear su carta desde el móvil. La API key se guarda cifrada en la base de datos.
                    </p>

                    @if ($geminiConfigured)
                        <div class="alert alert-success py-2">
                            <i class="ri-check-line me-1"></i> API configurada
                            @if ($geminiKeyHint)
                                <span class="text-muted">({{ $geminiKeyHint }})</span>
                            @endif
                        </div>
                    @else
                        <div class="alert alert-warning py-2">
                            Sin API key <strong>guardada</strong>. Pega la clave abajo y pulsa
                            <em>Probar conexión</em> (si va bien se guarda) o <em>Guardar cambios</em>.
                            Hasta entonces el escaneo con IA no estará disponible para los clientes.
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="gemini_api_key" class="form-label">API key de Gemini</label>
                        <input type="password" name="gemini_api_key" id="gemini_api_key" class="form-control font-monospace"
                               placeholder="{{ $geminiConfigured ? 'Dejar vacío para no cambiar' : 'Pega tu clave de Google AI Studio' }}"
                               autocomplete="off">
                        <div class="form-text">
                            Obtén la clave en
                            <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Google AI Studio</a>.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="gemini_model" class="form-label">Modelo</label>
                        <select name="gemini_model" id="gemini_model" class="form-select">
                            @foreach ($recommendedModels as $id => $label)
                                <option value="{{ $id }}" @if(old('gemini_model', $geminiModel) === $id) selected @endif>
                                    {{ $label }} ({{ $id }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($geminiConfigured)
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" name="clear_gemini_key" value="1" id="clear_gemini_key">
                            <label class="form-check-label text-danger" for="clear_gemini_key">Eliminar la API key guardada</label>
                        </div>
                    @endif

                    <button type="submit" class="btn btn-outline-primary"
                            formaction="{{ route('admin.platform.settings.test-gemini') }}"
                            formmethod="post">
                        <i class="ri-link me-1"></i> Probar conexión con Gemini
                    </button>
                    <p class="text-muted small mt-2 mb-0">
                        La prueba usa la API key y el modelo del formulario. Si la conexión es correcta,
                        se guardan automáticamente (no hace falta un Guardar aparte solo para Gemini).
                    </p>
                </div>
            </div>

            {{-- Correo SMTP --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Servidor de correo (SMTP)</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">
                        Configura el envío de emails de la plataforma (formularios de la landing, notificaciones, etc.).
                        Los valores guardados aquí tienen prioridad sobre <code>.env</code>.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="mail_mailer" class="form-label">Driver</label>
                            <select name="mail_mailer" id="mail_mailer" class="form-select">
                                @foreach (['smtp' => 'SMTP', 'log' => 'Log (solo desarrollo)', 'sendmail' => 'Sendmail'] as $value => $label)
                                    <option value="{{ $value }}" @if(old('mail_mailer', $mail['mail_mailer']) === $value) selected @endif>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="mail_host" class="form-label">Host SMTP</label>
                            <input type="text" name="mail_host" id="mail_host" class="form-control"
                                   value="{{ old('mail_host', $mail['mail_host']) }}" placeholder="smtp.mailgun.org">
                        </div>
                        <div class="col-md-3">
                            <label for="mail_port" class="form-label">Puerto</label>
                            <input type="number" name="mail_port" id="mail_port" class="form-control"
                                   value="{{ old('mail_port', $mail['mail_port']) }}" min="1" max="65535">
                        </div>
                        <div class="col-md-6">
                            <label for="mail_username" class="form-label">Usuario SMTP</label>
                            <input type="text" name="mail_username" id="mail_username" class="form-control"
                                   value="{{ old('mail_username', $mail['mail_username']) }}" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label for="mail_password" class="form-label">Contraseña SMTP</label>
                            <input type="password" name="mail_password" id="mail_password" class="form-control"
                                   placeholder="{{ $mail['mail_password_configured'] ? 'Dejar vacío para no cambiar (' . $mail['mail_password_hint'] . ')' : 'Contraseña del servidor SMTP' }}"
                                   autocomplete="new-password">
                        </div>
                        <div class="col-md-4">
                            <label for="mail_encryption" class="form-label">Cifrado</label>
                            <select name="mail_encryption" id="mail_encryption" class="form-select">
                                <option value="tls" @if(old('mail_encryption', $mail['mail_encryption']) === 'tls') selected @endif>TLS</option>
                                <option value="ssl" @if(old('mail_encryption', $mail['mail_encryption']) === 'ssl') selected @endif>SSL</option>
                                <option value="" @if(old('mail_encryption', $mail['mail_encryption']) === null || old('mail_encryption', $mail['mail_encryption']) === '') selected @endif>Sin cifrado</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="mail_from_address" class="form-label">Remitente (email)</label>
                            <input type="email" name="mail_from_address" id="mail_from_address" class="form-control"
                                   value="{{ old('mail_from_address', $mail['mail_from_address']) }}" placeholder="info@webnu.es">
                        </div>
                        <div class="col-md-4">
                            <label for="mail_from_name" class="form-label">Remitente (nombre)</label>
                            <input type="text" name="mail_from_name" id="mail_from_name" class="form-control"
                                   value="{{ old('mail_from_name', $mail['mail_from_name']) }}" placeholder="Webnu">
                        </div>
                    </div>

                    @if ($mail['mail_password_configured'])
                        <div class="form-check mt-3">
                            <input type="checkbox" class="form-check-input" name="clear_mail_password" value="1" id="clear_mail_password">
                            <label class="form-check-label text-danger" for="clear_mail_password">Eliminar la contraseña SMTP guardada</label>
                        </div>
                    @endif

                    <hr class="my-4">

                    <div class="row g-3 align-items-end">
                        <div class="col-md-8">
                            <label for="test_email" class="form-label">Probar envío de correo</label>
                            <input type="email" name="test_email" id="test_email" class="form-control"
                                   value="{{ old('test_email', auth()->user()->email) }}" placeholder="tu@email.com">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-outline-primary w-100"
                                    formaction="{{ route('admin.platform.settings.test-mail') }}"
                                    formmethod="post">
                                <i class="ri-mail-send-line me-1"></i> Enviar prueba
                            </button>
                        </div>
                    </div>
                    <p class="text-muted small mt-2 mb-0">La prueba usa los valores del formulario aunque no hayas guardado.</p>
                </div>
            </div>

            {{-- Medición y Search Console --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Medición y Search Console</h5>
                </div>
                <div class="card-body">
                    <input type="hidden" name="measurement_section" value="1">
                    <p class="text-muted mb-3">
                        Medición de la landing pública (Consent Mode v2 + Plausible vía proxy).
                        Las cartas de clientes no cargan estas herramientas.
                    </p>
                    @if(empty($measurement['plausible_configured']))
                        <div class="alert alert-danger" role="alert">
                            <strong>Plausible (Capa 1) no está activo.</strong>
                            Sin dominio + upstream URL no se envían pageviews a <code>/stats</code>
                            y los adblockers suelen tumbar Google Analytics. Rellena
                            <em>Plausible domain</em> (<code>webnu.es</code>) y
                            <em>upstream</em> (<code>https://plausible.io</code>), guarda, y verifica
                            en DevTools que existan hits a <code>/stats/api/event</code>.
                        </div>
                    @else
                        <div class="alert alert-success py-2" role="status">
                            Plausible Capa 1 activo: <code>{{ $measurement['plausible_domain'] }}</code>
                            → <code>{{ $measurement['plausible_upstream_url'] }}</code>
                        </div>
                    @endif
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="measurement_enabled" value="1" id="measurement_enabled"
                               @if(old('measurement_enabled', $measurement['measurement_enabled'])) checked @endif>
                        <label class="form-check-label" for="measurement_enabled">Activar medición Google / Clarity / marketing</label>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="cookie_banner_enabled" value="1" id="cookie_banner_enabled"
                               @if(old('cookie_banner_enabled', $measurement['cookie_banner_enabled'])) checked @endif>
                        <label class="form-check-label" for="cookie_banner_enabled">Mostrar banner de cookies (si hay herramientas con consentimiento)</label>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="load_google_before_consent" value="1" id="load_google_before_consent"
                               @if(old('load_google_before_consent', $measurement['load_google_before_consent'] ?? true)) checked @endif>
                        <label class="form-check-label" for="load_google_before_consent">Cargar Google en Consent Mode antes del consentimiento (recomendado)</label>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="google_site_verification" class="form-label">Google Search Console (meta verification)</label>
                            <input type="text" name="google_site_verification" id="google_site_verification" class="form-control"
                                   value="{{ old('google_site_verification', $measurement['google_site_verification']) }}"
                                   placeholder="código de verificación">
                        </div>
                        <div class="col-md-6">
                            <label for="gtag_measurement_id" class="form-label">Google Analytics 4 (G-XXXX)</label>
                            <input type="text" name="gtag_measurement_id" id="gtag_measurement_id" class="form-control"
                                   value="{{ old('gtag_measurement_id', $measurement['gtag_measurement_id']) }}"
                                   placeholder="G-XXXXXXXXXX">
                        </div>
                        <div class="col-md-6">
                            <label for="gtm_container_id" class="form-label">Google Tag Manager (GTM-XXXX)</label>
                            <input type="text" name="gtm_container_id" id="gtm_container_id" class="form-control"
                                   value="{{ old('gtm_container_id', $measurement['gtm_container_id']) }}"
                                   placeholder="GTM-XXXXXXX">
                            <div class="form-text">Opcional. Si hay GTM y gtag, se prioriza GTM.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="clarity_project_id" class="form-label">Microsoft Clarity (project id)</label>
                            <input type="text" name="clarity_project_id" id="clarity_project_id" class="form-control"
                                   value="{{ old('clarity_project_id', $measurement['clarity_project_id']) }}"
                                   placeholder="abc123xyz">
                        </div>
                        <div class="col-md-6">
                            <label for="meta_pixel_id" class="form-label">Meta Pixel (opcional)</label>
                            <input type="text" name="meta_pixel_id" id="meta_pixel_id" class="form-control"
                                   value="{{ old('meta_pixel_id', $measurement['meta_pixel_id'] ?? '') }}"
                                   placeholder="1234567890">
                        </div>
                        <div class="col-md-6">
                            <label for="linkedin_partner_id" class="form-label">LinkedIn Insight (opcional)</label>
                            <input type="text" name="linkedin_partner_id" id="linkedin_partner_id" class="form-control"
                                   value="{{ old('linkedin_partner_id', $measurement['linkedin_partner_id'] ?? '') }}"
                                   placeholder="123456">
                        </div>
                        <div class="col-md-6">
                            <label for="plausible_domain" class="form-label">Plausible domain</label>
                            <input type="text" name="plausible_domain" id="plausible_domain" class="form-control"
                                   value="{{ old('plausible_domain', $measurement['plausible_domain'] ?? '') }}"
                                   placeholder="webnu.es">
                        </div>
                        <div class="col-md-6">
                            <label for="plausible_upstream_url" class="form-label">Plausible upstream URL</label>
                            <input type="url" name="plausible_upstream_url" id="plausible_upstream_url" class="form-control"
                                   value="{{ old('plausible_upstream_url', $measurement['plausible_upstream_url'] ?? '') }}"
                                   placeholder="https://plausible.io">
                            <div class="form-text">
                                Obligatorio para Capa 1. Por defecto <code>https://plausible.io</code>.
                                Vacío solo si quieres desactivar Plausible (no recomendado).
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Contacto landing --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Formularios y contacto (landing)</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">
                        Destinos de los formularios públicos y email visible en la landing.
                    </p>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="contact_suggestions_email" class="form-label">Sugerencias de mejora</label>
                            <input type="email" name="contact_suggestions_email" id="contact_suggestions_email" class="form-control"
                                   value="{{ old('contact_suggestions_email', $contact['contact_suggestions_email']) }}" placeholder="hello@webnu.es" required>
                            <div class="form-text">Popup «Sugerir una mejora»</div>
                        </div>
                        <div class="col-md-4">
                            <label for="contact_leads_email" class="form-label">Leads «Te llamamos»</label>
                            <input type="email" name="contact_leads_email" id="contact_leads_email" class="form-control"
                                   value="{{ old('contact_leads_email', $contact['contact_leads_email']) }}" placeholder="hello@webnu.es" required>
                            <div class="form-text">Formulario de contacto comercial</div>
                        </div>
                        <div class="col-md-4">
                            <label for="contact_public_email" class="form-label">Email público</label>
                            <input type="email" name="contact_public_email" id="contact_public_email" class="form-control"
                                   value="{{ old('contact_public_email', $contact['contact_public_email']) }}" placeholder="hello@webnu.es" required>
                            <div class="form-text">Mostrado en FAQ y textos de la landing</div>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg">
                <i class="ri-save-line me-1"></i> Guardar configuración
            </button>
        </form>
    </div>
</div>
@endsection
