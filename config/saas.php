<?php

declare(strict_types=1);

use Colorful\Saas\Billing\NullInvoiceProvider;
use Colorful\Saas\Modules\Admin\Support\ChecksSuperAdminRole;
use Colorful\Saas\Modules\Analytics\DatabaseTrackDestination;
use Colorful\Saas\Modules\Analytics\NullTrackDestination;
use Colorful\Saas\Modules\Backups\NullBackupVerifier;
use Colorful\Saas\Modules\Backups\RecordBackupVerifier;
use Colorful\Saas\Modules\Backups\SpatieBackupVerifier;
use Colorful\Saas\Modules\Invoicing\LocalInvoiceProvider;
use Colorful\Saas\Modules\Marketing\LogMarketingTransport;
use Colorful\Saas\Modules\Marketing\NullMarketingTransport;
use Colorful\Saas\Modules\Marketing\ResendMarketingTransport;
use Colorful\Saas\Modules\Observability\LogErrorReporter;
use Colorful\Saas\Modules\Observability\NullErrorReporter;
use Colorful\Saas\Modules\Observability\SentryErrorReporter;

return [
    /*
    | Modelo de usuario del producto. Debe implementar los contratos del núcleo.
    */
    'user_model' => env('SAAS_USER_MODEL', \App\User::class),

    /*
    | Tokens Sanctum emitidos por el módulo auth (nombre y abilities por defecto).
    */
    'auth_token_name' => 'api',

    /** @var list<string> */
    'auth_token_abilities' => ['user'],

    /*
    | Guard con el que TenantResolver busca la cuenta. null usa el guard por defecto.
    | Un producto con Sanctum puede fijar "sanctum" sin sustituir el binding.
    */
    'auth_guard' => env('SAAS_AUTH_GUARD'),

    /*
    | Impersonación segura: caducidad del token y rutas sensibles bloqueadas.
    */
    'impersonation_ttl_minutes' => (int) env('SAAS_IMPERSONATION_TTL_MINUTES', 60),

    /**
     * @var list<array{methods: list<string>, pattern: string}>
     */
    /*
    | Exportación RGPD de cuenta (módulo auth).
    */
    'account_export_cooldown_hours' => (int) env('SAAS_ACCOUNT_EXPORT_COOLDOWN_HOURS', 24),

    'account_export_download_ttl_hours' => (int) env('SAAS_ACCOUNT_EXPORT_DOWNLOAD_TTL_HOURS', 72),

    'account_export_disk' => env('SAAS_ACCOUNT_EXPORT_DISK', 'local'),

    /*
    | Borrado diferido de cuenta (RGPD): días hasta la purga definitiva.
    */
    'account_deletion_grace_days' => (int) env('SAAS_ACCOUNT_DELETION_GRACE_DAYS', 30),

    'impersonation_forbidden_patterns' => [
        ['methods' => ['PUT', 'PATCH', 'POST'], 'pattern' => 'api/v1/auth/profile'],
        ['methods' => ['PUT', 'PATCH', 'POST'], 'pattern' => 'api/v1/auth/me'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/auth/export'],
        ['methods' => ['DELETE'], 'pattern' => 'api/v1/auth/account'],
        ['methods' => ['POST', 'PUT', 'PATCH', 'DELETE'], 'pattern' => 'api/v1/billing/*'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/analytics/consent'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/analytics/leads'],
        ['methods' => ['PUT', 'PATCH'], 'pattern' => 'api/v1/marketing/preferences'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/admin/seo/google/*'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/admin/seo/opportunities/*'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/account/api-keys'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/account/api-keys/*'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/account/webhooks'],
        ['methods' => ['POST', 'DELETE'], 'pattern' => 'api/v1/account/webhooks/*'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/account/tickets'],
        ['methods' => ['POST'], 'pattern' => 'api/v1/account/tickets/*'],
        ['methods' => ['DELETE'], 'pattern' => 'api/v1/auth/devices/*'],
    ],

    /*
    | Prefijo de las tablas del núcleo. Excepción documentada: personal_access_tokens
    | y password_reset_tokens conservan el nombre que exigen Sanctum y Laravel.
    */
    'table_prefix' => 'saas_',

    'modules' => [
        'settings' => true,
        'auth' => false,
        'audit' => true,
        'admin' => true,
        'billing' => true,
        'invoicing' => false,
        'entitlements' => false,
        'flags' => false,
        'keys' => true,
        'webhooks' => false,
        'security' => false,
        'backups' => false,
        'observability' => false,
        'support' => false,
        'mail_templates' => false,
        'notifications' => false,
        'marketing' => env('SAAS_MODULE_MARKETING', true),
        'analytics' => env('SAAS_MODULE_ANALYTICS', true),
        // Estrategia (objetivos, acciones, referidos, A/B): apagado hasta empezar con campañas.
        'growth' => env('SAAS_MODULE_GROWTH', false),
        'seo' => false,
        'blog' => false,
        'mcp' => true,
        // Conector de Claude/ChatGPT (claude.ai → Conectores): cada usuario aprueba su asistente.
        'oauth' => env('SAAS_MODULE_OAUTH', true),
        // Registro de gasto de IA del núcleo (tabla saas_ai_usage). Webnu añade el tope en euros y el ROI.
        'ai_usage' => true,
        'health' => true,
    ],

    /*
    | Complementos. Un módulo con saas.modules.<id> = true está instalado; este
    | bloque dice cómo arranca y qué puede cambiar el panel. Por cada id:
    |   'default' => true|false  Estado inicial si el panel no lo ha tocado (true si se omite).
    |   'locked'  => true        El panel no puede cambiarlo; vale 'default'.
    |   'installed' => false     Solo complementos del producto: no instalarlo.
    | Sin entradas, todo lo instalado está encendido y se puede apagar desde el panel
    | (salvo admin, auth, audit, settings, health y security, que no se apagan).
    | Ejemplo: 'billing' => ['locked' => true], 'marketing' => ['default' => false].
    */
    'addons' => [
        // Complementos del núcleo que usa Webnu; sus claves se editan en /panel/ajustes.
        'mail' => ['installed' => true],
        'contact' => ['installed' => true],
        'gemini' => ['installed' => true],
        'google_oauth' => ['installed' => true],
    ],

    /*
    | Claves de API. El secreto se muestra una vez y no se guarda.
    | scopes es la lista que un producto puede ampliar. rate_limit es
    | el cupo por minuto si la clave no trae el suyo. max_per_account
    | cuenta solo las que no están revocadas. El workbench activa keys
    | junto con mcp y siembra una clave de demo; en un producto sigue
    | apagado hasta activarlo aquí.
    */
    'keys' => [
        'rate_limit' => 60,
        'max_per_account' => 20,
        'scopes' => ['mcp:read'],
        // Scopes que solo emite un superadmin. mcp:read ya no hace falta aquí:
        // la clave actúa como su creador y el MCP solo le enseña sus cuentas
        // (AccountAccess); las herramientas de plataforma son solo de superadmin.
        'admin_scopes' => [],
    ],

    /*
    | Webhooks salientes. El secreto se muestra una vez y va cifrado.
    | events es la lista que un producto puede ampliar. Solo se aceptan
    | URLs https, sin IP ni localhost.
    */
    'webhooks' => [
        'events' => ['account.updated'],
        'max_endpoints' => 10,
    ],

    /*
    | Copias. El driver null no mira ningún disco: el producto registra
    | el suyo en backup_drivers. record lee saas.backups.record.
    | max_age_hours es la antigüedad máxima de una copia restaurable.
    | alert_to, si es un correo, recibe el aviso cuando la comprobación falla.
    */
    'backups' => [
        'driver' => 'null',
        'max_age_hours' => 26,
        'alert_to' => '',
        // Con el driver spatie el core programa backup:clean (01:30) y
        // backup:run (02:00). Pon false si el producto ya los programa.
        'schedule_spatie' => true,
        'record' => [
            'taken_at' => null,
            'restorable' => false,
        ],
    ],

    /*
    | Mapa de drivers de copias. El producto añade el suyo aquí
    | (nombre => clase BackupVerifier) sin editar el núcleo.
    |
    | @var array<string, class-string<Colorful\Saas\Contracts\BackupVerifier>>
    */
    'backup_drivers' => [
        'null' => NullBackupVerifier::class,
        'record' => RecordBackupVerifier::class,
        'spatie' => SpatieBackupVerifier::class,
    ],

    /*
    | Errores y métricas. El driver null no envía nada; log escribe en el
    | registro sin secretos. metrics_window_hours acota jobs fallidos
    | y entregas de webhooks en el panel de salud.
    */
    'observability' => [
        'driver' => 'null',
        'metrics_window_hours' => 24,
    ],

    /*
    | Soporte. max_open_per_user cuenta tickets que no están cerrados
    | ni resueltos. Los adjuntos van al disco attachment_disk.
    */
    'support' => [
        'max_open_per_user' => 20,
        'max_attachment_kb' => 5120,
        'attachment_mimes' => ['image/jpeg', 'image/png', 'application/pdf'],
        'attachment_disk' => env('SAAS_SUPPORT_DISK', 'local'),
    ],

    /*
    | Correos transaccionales editables. registry: clases con register(MailTemplateRegistry).
    | logo_url y primary_color alimentan el layout del correo.
    */
    'mail_templates' => [
        'registry' => [],
        'logo_url' => env('SAAS_MAIL_LOGO_URL', ''),
        'primary_color' => env('SAAS_MAIL_PRIMARY_COLOR', '#2563eb'),
        // CTA de billing.payment_failed / billing.trial_ending (absoluta o relativa a app.url).
        'billing_action_url' => env('SAAS_BILLING_ACTION_URL', '/billing'),
    ],

    /*
    | Contacto (complemento `contact`, opt-in con saas.addons.contact.installed):
    | direcciones de destino de formularios y avisos. Vacías caen en el correo
    | público y, al final, en el remitente (mail.from.address). Editables desde
    | Ajustes; ContactAddresses las lee.
    */
    'contact' => [
        'leads_email' => env('SAAS_CONTACT_LEADS_EMAIL', ''),
        'suggestions_email' => env('SAAS_CONTACT_SUGGESTIONS_EMAIL', ''),
        'public_email' => env('SAAS_CONTACT_PUBLIC_EMAIL', ''),
    ],

    /*
    | Branding de plataforma (nombre, logos, isotipo, favicon, imagen Open Graph,
    | colores). Valores también en PlatformSettings tipados (branding.*). La
    | subida guarda la URL pública en esas claves. GET /api/v1/branding los
    | publica para el frontend; el panel los usa si saas.panel no define los suyos.
    */
    'branding' => [
        'name' => env('SAAS_BRANDING_NAME', ''),
        'logo_url' => env('SAAS_BRANDING_LOGO_URL', ''),
        'logo_dark_url' => env('SAAS_BRANDING_LOGO_DARK_URL', ''),
        'isotype_url' => env('SAAS_BRANDING_ISOTYPE_URL', ''),
        'favicon_url' => env('SAAS_BRANDING_FAVICON_URL', ''),
        'og_image_url' => env('SAAS_BRANDING_OG_IMAGE_URL', ''),
        'primary_color' => env('SAAS_BRANDING_PRIMARY_COLOR', '#2563eb'),
        'accent_color' => env('SAAS_BRANDING_ACCENT_COLOR', '#0f172a'),
        'disk' => env('SAAS_BRANDING_DISK', 'public'),
    ],

    /*
    | Avisos in-app (canal database de Laravel). categories: cada producto
    | puede ampliar el mapa. required=true fuerza in_app. retention_days
    | borra avisos leídos antiguos (comando saas:notifications:purge-read).
    */
    'notifications' => [
        'retention_days' => (int) env('SAAS_NOTIFICATIONS_RETENTION_DAYS', 90),
        'dedupe_retention_days' => (int) env('SAAS_NOTIFICATIONS_DEDUPE_RETENTION_DAYS', 180),
        'categories' => [
            'security' => [
                'label' => 'Security',
                'channels' => ['in_app', 'mail'],
                'required' => true,
            ],
            'billing' => [
                'label' => 'Billing',
                'channels' => ['in_app', 'mail'],
                'required' => false,
            ],
            'support' => [
                'label' => 'Support',
                'channels' => ['in_app', 'mail'],
                'required' => false,
            ],
            'system' => [
                'label' => 'System',
                'channels' => ['in_app'],
                'required' => false,
            ],
        ],
    ],

    /*
    | Mapa de drivers de observabilidad. Sentry necesita aprobación previa.
    |
    | @var array<string, class-string<Colorful\Saas\Contracts\ErrorReporter>>
    */
    'observability_drivers' => [
        'null' => NullErrorReporter::class,
        'log' => LogErrorReporter::class,
        // Requiere sentry/sentry o sentry/sentry-laravel en el producto (sin dependencia dura).
        'sentry' => SentryErrorReporter::class,
    ],

    /*
    | Cabeceras y sesión. Un valor que no vale no se envía y saas:doctor
    | lo avisa. HSTS solo sale en https. En production también se avisa
    | si la cookie de sesión no es secure, same_site no es lax o strict,
    | o la vida no está entre 5 minutos y 30 días.
    */
    'security' => [
        'hsts' => true,
        'hsts_max_age' => 15_552_000,
        'frame_options' => 'DENY',
        'referrer_policy' => 'strict-origin-when-cross-origin',
        'csp' => "default-src 'self'; frame-ancestors 'none'; base-uri 'self'",
        // Rutas HTML con scripts en línea (panel Filament, Livewire). Un
        // producto añade las suyas (p. ej. el consentimiento OAuth).
        'csp_except' => ['admin', 'admin/*', 'livewire/*'],
        // Bloqueo progresivo de login por email + IP: fallos => segundos.
        'lockout' => [5 => 60, 10 => 900, 20 => 3600],
        // Rechaza contraseñas filtradas (Have I Been Pwned, k-anonimato) al
        // registrarse y al cambiarla.
        'check_leaked_passwords' => env('SAAS_SECURITY_CHECK_LEAKED_PASSWORDS', true),
    ],

    /*
    | MCP de solo lectura. max_rows acota cada herramienta de listado.
    | name sale en initialize para el conector de Claude. Hace falta
    | keys activo. El workbench lo activa; la guía está en docs/MCP.md.
    */
    /*
    | Estado detallado (/api/v1/health/details) para el vigilante. secret
    | firma las peticiones (mínimo 32 caracteres; sin él la ruta da 404).
    | checks son las comprobaciones del producto (clases HealthCheck).
    | app_version es la versión del producto que se muestra al vigilante.
    */
    'health' => [
        'secret' => env('SAAS_HEALTH_SECRET'),
        'app_version' => env('APP_VERSION'),
        'checks' => [],
    ],

    'mcp' => [
        'name' => env('SAAS_MCP_NAME', 'webnu'),
        'max_rows' => 50,
        // Herramientas del producto (clases Contracts\McpTool), servidas junto a las
        // del núcleo. Deben filtrar por McpPrincipal (cuentas del usuario).
        'tools' => [
            \App\Mcp\GrowthSummaryTool::class,
            \App\Mcp\AccountsSegmentTool::class,
            \App\Mcp\MyMenusTool::class,
            \App\Mcp\MenuDetailTool::class,
            \App\Mcp\ProposalsListTool::class,
            // Escritura: solo crean borradores; la persona los acepta en el chat o en Propuestas.
            \App\Mcp\ProposeProductUpdateTool::class,
            \App\Mcp\ProposeProductCreateTool::class,
            \App\Mcp\ProposePriceChangesTool::class,
            \App\Mcp\ProposeSectionTool::class,
            \App\Mcp\ProposeMenuCreateTool::class,
            // Aplicar o descartar borradores desde el chat, tras el «sí» de la persona.
            \App\Mcp\ReviewProposalsTool::class,
        ],
    ],

    /*
    | OAuth para conectores que no admiten clave (ChatGPT). Requiere laravel/passport
    | (ya lo trae el núcleo) y sus claves: PASSPORT_PRIVATE_KEY y PASSPORT_PUBLIC_KEY
    | o `php artisan passport:keys`. Solo código de autorización con PKCE S256.
    | Cada cliente lo crea un superadmin para una cuenta; solo un superadmin con
    | sesión en `guard` aprueba la conexión. login_url: adónde mandar sin sesión
    | (por defecto el login del panel admin).
    */
    'oauth' => [
        // users: cada usuario con sesión aprueba su propio asistente y llega a sus
        // cuentas (AccountAccess). super_admin: solo la agencia aprueba conexiones.
        'approvers' => 'users',
        // null: se detecta (el producto exige laravel/passport en su composer.json).
        // true: Passport es del producto y el núcleo no le quita sus rutas.
        // No actives el módulo oauth si el producto ya usa Passport por su cuenta.
        'product_owns_passport' => null,
        // Registro dinámico de clientes (RFC 7591): ChatGPT y Claude se registran
        // solos. Crea clientes públicos (PKCE) sin cuenta; solo con estas URLs de
        // retorno ({id} = un segmento). Documentación: claude.com/docs/connectors/
        // building/authentication y developers.openai.com/plugins/build/auth.
        'registration' => true,
        'registration_redirects' => [
            'https://chatgpt.com/connector_platform_oauth_redirect',
            'https://chatgpt.com/connector/oauth/{id}',
            'https://claude.ai/api/mcp/auth_callback',
        ],
        // http://localhost y 127.0.0.1 (Claude Desktop, Claude Code).
        'registration_loopback' => true,
        'path' => 'oauth',
        'guard' => 'web',
        // Login de Webnu (con el modal de 2FA); vuelve a «Permitir acceso» al entrar.
        'login_url' => env('SAAS_OAUTH_LOGIN_URL', '/login'),
        'access_token_minutes' => 60,
        'refresh_token_days' => 30,
    ],

    'invoice_driver' => 'null',

    /*
    | Mapa de drivers de facturas. El producto añade el suyo aquí
    | (nombre => clase InvoiceProvider) sin editar el núcleo.
    | `local` emite con el módulo invoicing. Apagado, no hay tablas ni factura.
    |
    | @var array<string, class-string<Colorful\Saas\Contracts\InvoiceProvider>>
    */
    'invoice_drivers' => [
        'null' => NullInvoiceProvider::class,
        'local' => LocalInvoiceProvider::class,
    ],

    /*
    | Facturación local. Los tipos de IVA están en VatRateCatalog.
    | El umbral OSS es 10.000 € sin IVA; el aviso sale al 80 %.
    | supplier_vat_id es el NIF-IVA del emisor: sin él no hay código de consulta
    | y no se aplica la exención de la UE. vies admite http o fake.
    | series es el código de la serie del producto (SON, WEB). Sin ella el
    | cobro de Stripe no puede numerar la factura. El nombre y la dirección
    | salen en el PDF. El panel del cliente es SaasCustomerPanelPlugin: con
    | el módulo apagado no registra páginas ni la descarga. Lo que el cliente
    | guarda queda en saas_tax_profiles y manda sobre Billable::taxProfile()
    | al emitir. HasSaasTaxProfile hace que el contrato lea esa fila.
    | El admin lista y rectifica en /admin/facturas, y exporta el trimestre.
    | ecb admite http (tipo de referencia del BCE) o fixed (tests).
    | ecb_rates: una cadena vale cualquier día; un mapa fecha => tipo usa
    | el último publicado en los siete días anteriores. EUR no se consulta.
    */
    'invoicing' => [
        'vies' => env('SAAS_INVOICING_VIES', 'http'),
        'ecb' => env('SAAS_INVOICING_ECB', 'http'),
        'ecb_rates' => [],
        'series' => env('SAAS_INVOICING_SERIES'),
        'supplier_name' => env('SAAS_INVOICING_SUPPLIER_NAME'),
        'supplier_vat_id' => env('SAAS_INVOICING_SUPPLIER_VAT_ID'),
        'supplier_address' => env('SAAS_INVOICING_SUPPLIER_ADDRESS'),
        'oss_threshold_cents' => 1_000_000,
        'oss_warn_cents' => 800_000,
        'vies_results' => [],
    ],

    /*
    | Pasarela de Stripe. `gateway` admite live (stripe-php) o fake (tests y workbench).
    | Con el módulo billing activo, las claves se registran en settings como secretas.
    */
    'stripe' => [
        'gateway' => env('SAAS_STRIPE_GATEWAY', 'live'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'publishable' => env('STRIPE_KEY'),
    ],

    /*
    | Checkout. La moneda elige el precio del catálogo; el cliente no envía el importe.
    | La prueba dura los días del plan. El ajuste global decide si pide tarjeta.
    |
    | Anti-abuso: el registro no se bloquea. Quien no es elegible (dominio desechable,
    | identidad en enfriamiento o cuenta que ya tuvo suscripción) hace el checkout
    | sin días de prueba. El enfriamiento empieza cuando el webhook confirma la
    | prueba. Hay que suscribir checkout.session.expired: suelta la reserva
    | provisional en cuanto la sesión caduca. Si ese evento no llega, la reserva
    | sin confirmar deja de bloquear a las trial_hold_hours (24 h).
    |
    | La IP de esa huella es Request::ip(). Laravel solo lee X-Forwarded-For si
    | el producto configura los proxies de confianza (TrustProxies o
    | trustProxies() en bootstrap/app.php). Sin eso, detrás de un proxy todas
    | las cuentas comparten la IP del proxy y una prueba las bloquea. Con
    | trial_check_ip en false no se guarda ni se consulta la IP. En IPv6
    | la huella es el prefijo /64. Una IPv4 se guarda entera, y una IPv6
    | mapeada (::ffff:a.b.c.d) cuenta como esa IPv4. Esa huella es un HMAC
    | con trial_identity_key, no con APP_KEY. Si la clave falta o está en
    | blanco, no hay prueba y no se guarda nada. El comando
    | saas:billing:purge-trial-identities borra las huellas confirmadas
    | cuyo enfriamiento ya pasó y deja las reservas sin confirmar.
    |
    | Un impago abre past_due durante grace_days. Al vencer, el comando
    | saas:billing:apply-expired-grace deja la cuenta en el plan gratuito.
    | Ese comando (cada hora) y saas:billing:purge-trial-identities (04:20)
    | quedan en el schedule aunque Schedule ya estuviera resuelto al arrancar.
    |
    | Al purgar la cuenta, una suscripción abierta se cancela en Stripe al momento.
    | Si la pasarela falla, se reintenta purge_cancel_attempts veces y la cuenta
    | no se borra. El historial de pago queda en saas_billing_retention.
    */
    'billing' => [
        'currency' => env('SAAS_BILLING_CURRENCY', 'eur'),
        'trial_requires_payment_method' => env('SAAS_BILLING_TRIAL_REQUIRES_PAYMENT_METHOD', true),
        'trial_cooldown_days' => (int) env('SAAS_BILLING_TRIAL_COOLDOWN_DAYS', 365),
        'trial_hold_hours' => (int) env('SAAS_BILLING_TRIAL_HOLD_HOURS', 24),
        /*
         * Clave HMAC de las huellas de email, IP y dispositivo. No es APP_KEY:
         * rotarla no cambia las huellas ya guardadas. Vacía, en blanco o
         * ausente: el checkout no da prueba y no guarda huellas. En el entorno
         * sobrevive a rotar APP_KEY. Si solo está cifrada en ajustes, ese
         * cifrado usa APP_KEY y hay que volver a guardarla tras rotarla.
         * saas:billing:purge-trial-identities borra a diario las huellas
         * confirmadas fuera del enfriamiento. Una reserva sin confirmar se queda.
         */
        'trial_identity_key' => env('SAAS_BILLING_TRIAL_IDENTITY_KEY'),
        /*
         * true: antes de llamar a Stripe el core ajusta el timeout del cliente
         * HTTP de stripe-php (CurlClient) por debajo del bloqueo de billing.
         * stripe-php no admite un cliente HTTP por StripeClient, así que el
         * ajuste es global: afecta también a otros usos de Stripe del
         * producto en el mismo proceso. false: el core no lo toca y el
         * producto se encarga de los timeouts.
         */
        'limit_stripe_transport' => (bool) env('SAAS_BILLING_LIMIT_STRIPE_TRANSPORT', true),
        /*
         * true: la IP entra en la huella de la prueba. El producto tiene que
         * configurar los proxies de confianza de Laravel; si no, Request::ip()
         * es la del proxy y una prueba bloquea a todo el mundo. false: no se
         * guarda ni se consulta la IP (siguen el email y el dispositivo).
         * Un valor que no es booleano deja la comprobación activa. En IPv6
         * se guarda el prefijo /64; una IPv4, la dirección entera.
         */
        'trial_check_ip' => env('SAAS_BILLING_TRIAL_CHECK_IP', true),
        'grace_days' => (int) env('SAAS_BILLING_GRACE_DAYS', 7),
        'purge_cancel_attempts' => (int) env('SAAS_BILLING_PURGE_CANCEL_ATTEMPTS', 3),
        /*
         * saas:billing:sync toma este bloqueo para que dos ejecuciones no creen
         * a la vez el mismo producto o precio. Si caduca a mitad de una llamada,
         * la clave de idempotencia de cada alta evita el duplicado.
         */
        'catalog_sync_lock_seconds' => (int) env('SAAS_BILLING_CATALOG_SYNC_LOCK_SECONDS', 120),
        'catalog_sync_lock_wait_seconds' => (int) env('SAAS_BILLING_CATALOG_SYNC_LOCK_WAIT_SECONDS', 5),
        /*
         * Bloqueo por cuenta de checkout, cancelar, reanudar y extender la prueba.
         * El checkout puede hacer hasta 3 llamadas a Stripe seguidas con el
         * bloqueo tomado. stripe-php espera 80 s por defecto. El timeout del
         * cliente se reparte entre esas llamadas, queda por debajo de este TTL
         * y no hay reintentos, para que el bloqueo no caduque a mitad del proceso.
         */
        'lock_seconds' => (int) env('SAAS_BILLING_LOCK_SECONDS', 90),
        'lock_wait_seconds' => (int) env('SAAS_BILLING_LOCK_WAIT_SECONDS', 5),
        'stripe_timeout' => (int) env('SAAS_BILLING_STRIPE_TIMEOUT', 20),
        /*
         * Hosts a los que pueden volver success_url, cancel_url y return_url.
         * Lista vacía: solo el host de app.url. Un subdominio no cuenta.
         * SAAS_BILLING_REDIRECT_HOSTS es una lista separada por comas.
         */
        'redirect_hosts' => array_values(array_filter(array_map(
            static fn (string $host): string => strtolower(trim($host)),
            explode(',', (string) env('SAAS_BILLING_REDIRECT_HOSTS', '')),
        ))),
        /** @var list<string> */
        'trial_disposable_domains' => [
            '10minutemail.com',
            'discard.email',
            'getnada.com',
            'grr.la',
            'guerrillamail.com',
            'guerrillamailblock.com',
            'mailinator.com',
            'sharklasers.com',
            'temp-mail.org',
            'tempmail.com',
            'trashmail.com',
            'yopmail.com',
        ],
    ],

    /*
    | Entitlements. El plan gratuito es una clave del catálogo, no un if.
    | El periodo de cada recurso es month, year o lifetime (month por defecto).
    */
    /*
    | Consumo de IA (módulo ai_usage). El núcleo registra y limita; el enrutado de
    | modelos y los prompts son de cada producto.
    |   caps.daily / caps.monthly: unidades por función y cuenta ('*' = todas; 0 = sin tope).
    |   pricing: dólares por millón de tokens de cada modelo, para estimar el coste
    |            (sin precio el coste queda vacío; no se inventa).
    | Topes por plan: el producto sustituye Colorful\Saas\Contracts\AiCapLimits.
    */
    'ai_usage' => [
        'caps' => [
            'daily' => [],
            'monthly' => [],
        ],
        'pricing' => [],
    ],

    'entitlements' => [
        'free_plan' => env('SAAS_ENTITLEMENTS_FREE_PLAN', 'free'),
        'default_period' => 'month',
        /** @var array<string, string> */
        'periods' => [],
        'lock_seconds' => 10,
        'lock_wait_seconds' => 5,
    ],

    /*
    | Analítica de producto. El destino por defecto es la tabla saas_track_events.
    | PostHog sigue abierto: el producto registra su clase en `drivers` sin editar
    | el núcleo. `null` no guarda nada. Con el módulo analytics inactivo,
    | Track::event() tampoco escribe. consent_policy_version es el texto
    | vigente: una decisión de una versión anterior no autoriza a terceros.
    |
    | @var array{driver: string, drivers: array<string, class-string<Colorful\Saas\Contracts\TrackDestination>>, consent_policy_version: string}
    */
    'analytics' => [
        'driver' => env('SAAS_ANALYTICS_DRIVER', 'database'),
        'drivers' => [
            'database' => DatabaseTrackDestination::class,
            'null' => NullTrackDestination::class,
        ],
        'consent_policy_version' => env('SAAS_ANALYTICS_CONSENT_POLICY_VERSION', '1'),
        /*
         * Medición del navegador (editable en Ajustes). GET /api/v1/analytics/measurement
         * publica lo que el frontend debe cargar y con qué señal de consentimiento.
         * GA4 y Meta Pixel se leen de `conversions` (mismo valor que la conversión servidor).
         * load_before_consent: el frontend puede cargar los scripts con Consent Mode
         * en `denied` antes de la decisión; false = solo tras consentir.
         */
        'measurement' => [
            'banner_enabled' => env('SAAS_ANALYTICS_BANNER_ENABLED', true),
            'load_before_consent' => env('SAAS_ANALYTICS_LOAD_BEFORE_CONSENT', false),
            'gtm_container_id' => env('GTM_CONTAINER_ID'),
            'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),
            'clarity_project_id' => env('CLARITY_PROJECT_ID'),
            'linkedin_partner_id' => env('LINKEDIN_PARTNER_ID'),
            'plausible_domain' => env('PLAUSIBLE_DOMAIN'),
        ],
        /*
         * Turnstile. `fake` acepta solo el token test-pass (tests). `turnstile`
         * llama a Cloudflare y, sin secreto, no deja pasar el formulario.
         */
        'turnstile' => [
            'driver' => env('SAAS_ANALYTICS_TURNSTILE_DRIVER', 'turnstile'),
            'secret' => env('TURNSTILE_SECRET'),
        ],
        /*
         * Conversión server-side. `fake` no llama a la red. `live` solo envía
         * si hay secreto. Sin consentimiento el relevo no llama al cliente.
         */
        'conversions' => [
            'driver' => env('SAAS_ANALYTICS_CONVERSIONS_DRIVER', 'live'),
            'meta' => [
                'pixel_id' => env('META_PIXEL_ID'),
                'access_token' => env('META_CAPI_TOKEN'),
            ],
            'ga4' => [
                'measurement_id' => env('GA4_MEASUREMENT_ID'),
                'api_secret' => env('GA4_API_SECRET'),
            ],
        ],
    ],

    /*
    | Marketing. El motor entrega la cola de las campañas active.
    | Fuera del horario o por encima del máximo diario el envío sigue
    | en queued. El día y la ventana se miden en saas.timezone.
    | La ventana es [window_start, window_end). window_days es ISO
    | (1 lunes … 7 domingo). Una config inválida no envía.
    | max_per_day 0 no envía. stale_minutes 0 no recupera un sending
    | parado. log y null no llaman a la red. resend llama a la API:
    | sin clave, sin remitente válido o si Resend no acepta, el job
    | reintenta. Sin consentimiento o con el email suprimido el envío
    | queda skipped y no se reintenta. El producto puede añadir otro
    | transporte en `transports` sin editar el núcleo.
    */
    'marketing' => [
        'transport' => env('SAAS_MARKETING_TRANSPORT', 'log'),
        /*
         | @var array<string, class-string<Colorful\Saas\Contracts\MarketingTransport>>
         */
        'transports' => [
            'log' => LogMarketingTransport::class,
            'null' => NullMarketingTransport::class,
            'resend' => ResendMarketingTransport::class,
        ],
        'consent_policy_version' => env('SAAS_MARKETING_CONSENT_POLICY_VERSION', '1'),
        'resend' => [
            'key' => env('RESEND_API_KEY'),
            'webhook_secret' => env('RESEND_WEBHOOK_SECRET'),
            'from' => env('SAAS_MARKETING_FROM', 'Webnu <hello@webnu.es>'),
            'endpoint' => env('SAAS_MARKETING_RESEND_ENDPOINT', 'https://api.resend.com'),
            'tolerance_seconds' => 300,
        ],
        'max_per_day' => (int) env('SAAS_MARKETING_MAX_PER_DAY', 1),
        'window_start' => env('SAAS_MARKETING_WINDOW_START', '09:00'),
        'window_end' => env('SAAS_MARKETING_WINDOW_END', '20:00'),
        /** @var list<int> */
        'window_days' => [1, 2, 3, 4, 5, 6, 7],
        'lock_seconds' => (int) env('SAAS_MARKETING_LOCK_SECONDS', 30),
        'lock_wait_seconds' => (int) env('SAAS_MARKETING_LOCK_WAIT_SECONDS', 5),
        'stale_minutes' => (int) env('SAAS_MARKETING_STALE_MINUTES', 15),
        /*
         | false no instala ni encola las secuencias del catálogo.
         | Una campaña en pausa tampoco encola sus pasos.
         */
        'sequences' => true,
        /*
         | false no fotografía broadcasts ni atribuye conversiones.
         | La apertura y el clic siguen llegando por el webhook.
         */
        'broadcasts' => true,
        /*
         | Días de [sent_at, sent_at + días] para la conversión.
         | Un valor que no es un entero mayor que cero usa 7.
         */
        'conversion_days' => (int) env('SAAS_MARKETING_CONVERSION_DAYS', 7),
    ],

    /*
    | Blog. Apagado, no carga migraciones, rutas, comando ni programación.
    | El workbench lo activa, junto con seo, y siembra el post
    | workbench-demo. En un producto sigue apagado hasta activarlo aquí.
    | words_per_minute calcula el tiempo de lectura. Un valor que no es
    | un entero mayor que cero usa 200. per_page y max_per_page acotan
    | la lista pública. cache_seconds es el max-age de las respuestas
    | 200; un valor inválido usa 60. El cuerpo se guarda escapando el
    | HTML suelto; el HTML que deriva el modelo no incluye scripts.
    */
    'blog' => [
        'words_per_minute' => (int) env('SAAS_BLOG_WORDS_PER_MINUTE', 200),
        'per_page' => 12,
        'max_per_page' => 50,
        'cache_seconds' => 60,
        /*
         | Avisos del admin, no errores. Un valor que no es un entero
         | mayor que cero usa 60 y 160. link_template arma la ruta
         | sugerida; solo se sustituyen {locale} y {slug}.
         */
        'title_recommended' => 60,
        'description_recommended' => 160,
        'link_template' => '/{locale}/{slug}',
        /*
         | Connector de ingesta. La firma es el HMAC-SHA256 en hex de
         | {id}.{timestamp}.{cuerpo} con el secreto actual o el anterior.
         | Un post nuevo usa connector_status; si no es draft, scheduled
         | o published, queda en borrador. tolerance_seconds inválido
         | (no es un entero mayor o igual que cero) usa 300. max_bytes y
         | per_minute inválidos (no son enteros mayores que cero) usan
         | 262144 y 30. El cupo de peticiones es uno solo para todas.
         */
        'connector_secret' => env('SAAS_BLOG_CONNECTOR_SECRET'),
        'connector_secret_previous' => env('SAAS_BLOG_CONNECTOR_SECRET_PREVIOUS'),
        'connector_status' => 'draft',
        'connector_tolerance_seconds' => 300,
        'connector_max_bytes' => 262144,
        'connector_per_minute' => 30,
        /*
         | Importación de artículos. Un valor que no es un entero mayor
         | que cero usa 5000 filas y 8000000 bytes. import_columns mapea
         | el campo del núcleo a la columna de la tabla del producto
         | (origen database). Vacío: la columna se llama igual que el campo.
         */
        'import_max_rows' => 5000,
        'import_max_bytes' => 8_000_000,
        'import_columns' => [],
    ],

    /*
    | SEO técnico. Apagado, no registra rutas, migraciones, comando ni panel.
    | base_url vacío usa app.url.
    | robots y llms admiten {sitemap}, {name} y {description}. cache_seconds
    | inválido usa 3600. Los mismos textos se pueden guardar en ajustes
    | (seo.robots, seo.llms, seo.name, seo.description) si settings está activo.
    | redirect_hosts: hosts absolutos permitidos como destino. Lista vacía:
    | solo el host de base_url (o app.url). Un subdominio no cuenta.
    | Las rutas relativas siempre valen. SAAS_SEO_REDIRECT_HOSTS va separada
    | por comas. not_found_max_rows es el tope de saas_seo_not_found: al
    | llegar, un 404 nuevo no se guarda y uno ya visto sigue sumando. Si
    | el valor no es un entero mayor que cero, se usan 10000.
    | indexnow_key (ajuste secreto seo.indexnow_key) avisa a IndexNow
    | al publicar. Si no son 8–128 letras, números o guiones, no se
    | envía nada. indexnow_endpoint tiene que ser https; si no, se usa
    | https://api.indexnow.org/indexnow.
    | Google Search Console: google_oauth es http o fake. El client id
    | y el secreto (ajuste seo.google_client_secret) no salen en las
    | respuestas. La URI de vuelta, si se fija, tiene que ser del mismo
    | host que app.url. El state caduca a los google_state_ttl segundos
    | (600 si el valor no es un entero entre 1 y 7200). Un access token
    | se renueva google_refresh_skew segundos antes (60; tope 3600).
    | google_return_path es una ruta relativa del propio sitio.
    | saas:seo:sync-search-console baja series diarias por página y por
    | consulta. search_lag_days (3, entre 0 y 14) deja fuera los días
    | que Google aún no cierra. search_sync_days (7, entre 1 y 480) es
    | la ventana que se vuelve a bajar. search_retention_days (480,
    | entre 1 y 3650) borra lo más viejo. search_row_limit (25000,
    | entre 1 y 25000) es el tamaño de cada página. Un valor fuera de
    | rango usa el de por defecto. El mismo google_oauth elige el
    | cliente http o fake. search_detect son los umbrales de las
    | oportunidades: días recientes y anteriores, impresiones mínimas,
    | banda de posición, crecimiento (milésimas: 2000 es el doble) y
    | similitud de trigramas. Un entero fuera de rango usa el defecto.
    | DataForSEO (dataforseo: http o fake) consulta la posición orgánica
    | del dominio y el volumen, la dificultad y el CPC. El login y la
    | contraseña son ajustes secretos (seo.dataforseo_login y
    | seo.dataforseo_password). La petición va siempre a
    | https://api.dataforseo.com. depth (20, entre 10 y 100) es hasta
    | qué puesto se busca. batch (10, entre 1 y 100) es el tamaño de
    | cada petición. dataforseo_metrics_days (30, entre 0 y 365; 0
    | refresca en cada ejecución) decide cuándo se vuelve a pedir el
    | volumen. keyword_retention_days (480, entre 1 y 3650) borra
    | posiciones más viejas. dataforseo_locations mapea el locale del
    | sitio a language_code y location_code. Las cuotas son límites del
    | plan: seo_tracked_keywords (cuántas se pueden guardar),
    | seo_keyword_positions y seo_keyword_metrics (consumo por
    | comprobación). El producto enlaza SeoBillableResolver. Sin cuenta,
    | o con billing o entitlements apagados, no hay llamada. Un valor
    | fuera de rango usa el de por defecto.
    */
    'seo' => [
        'cache_seconds' => 3600,
        'base_url' => env('SAAS_SEO_BASE_URL'),
        'name' => env('SAAS_SEO_NAME', 'SaaS'),
        'description' => env('SAAS_SEO_DESCRIPTION', ''),
        /*
        | Rutas estáticas del producto para sitemap-pages.xml (home, legales…).
        | Lista vacía: no se publica el tipo pages.
        |
        | @var list<string>
        */
        'pages' => [],
        'organization_name' => env('SAAS_SEO_ORGANIZATION_NAME'),
        'organization_url' => env('SAAS_SEO_ORGANIZATION_URL'),
        'organization_logo' => env('SAAS_SEO_ORGANIZATION_LOGO'),
        'robots' => "User-agent: *\nAllow: /\n\nSitemap: {sitemap}\n",
        'llms' => "# {name}\n\n> {description}\n",
        'redirect_hosts' => array_values(array_filter(array_map(
            static fn (string $host): string => strtolower(trim($host)),
            explode(',', (string) env('SAAS_SEO_REDIRECT_HOSTS', '')),
        ))),
        'not_found_max_rows' => (int) env('SAAS_SEO_NOT_FOUND_MAX_ROWS', 10000),
        'indexnow_key' => env('SAAS_SEO_INDEXNOW_KEY'),
        'indexnow_endpoint' => env('SAAS_SEO_INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow'),
        'google_oauth' => env('SAAS_SEO_GOOGLE_OAUTH', 'http'),
        'google_client_id' => env('SAAS_SEO_GOOGLE_CLIENT_ID'),
        'google_client_secret' => env('SAAS_SEO_GOOGLE_CLIENT_SECRET'),
        'google_redirect_uri' => env('SAAS_SEO_GOOGLE_REDIRECT_URI'),
        'google_return_path' => env('SAAS_SEO_GOOGLE_RETURN_PATH'),
        'google_state_ttl' => (int) env('SAAS_SEO_GOOGLE_STATE_TTL', 600),
        'google_refresh_skew' => (int) env('SAAS_SEO_GOOGLE_REFRESH_SKEW', 60),
        'google_scopes' => [
            'https://www.googleapis.com/auth/webmasters.readonly',
        ],
        'search_lag_days' => (int) env('SAAS_SEO_SEARCH_LAG_DAYS', 3),
        'search_sync_days' => (int) env('SAAS_SEO_SEARCH_SYNC_DAYS', 7),
        'search_retention_days' => (int) env('SAAS_SEO_SEARCH_RETENTION_DAYS', 480),
        'search_row_limit' => (int) env('SAAS_SEO_SEARCH_ROW_LIMIT', 25000),
        'search_detect' => [
            'recent_days' => (int) env('SAAS_SEO_DETECT_RECENT_DAYS', 7),
            'previous_days' => (int) env('SAAS_SEO_DETECT_PREVIOUS_DAYS', 7),
            'quick_win_min_impressions' => 50,
            'quick_win_min_position' => 4000,
            'quick_win_max_position' => 15000,
            'gap_min_impressions' => 20,
            'gap_min_slug' => 4,
            'emerging_min_impressions' => 10,
            'emerging_growth_millis' => 2000,
            'drop_min_millis' => 3000,
            'drop_min_impressions' => 20,
            'stagnation_days' => 14,
            'stagnation_band_millis' => 2000,
            'stagnation_min_position' => 5000,
            'stagnation_max_position' => 20000,
            'cannibal_min_millis' => 450,
            'cannibal_min_impressions' => 10,
        ],
        'dataforseo' => env('SAAS_SEO_DATAFORSEO', 'http'),
        'dataforseo_login' => env('SAAS_SEO_DATAFORSEO_LOGIN'),
        'dataforseo_password' => env('SAAS_SEO_DATAFORSEO_PASSWORD'),
        'dataforseo_depth' => (int) env('SAAS_SEO_DATAFORSEO_DEPTH', 20),
        'dataforseo_batch' => (int) env('SAAS_SEO_DATAFORSEO_BATCH', 10),
        'dataforseo_metrics_days' => (int) env('SAAS_SEO_DATAFORSEO_METRICS_DAYS', 30),
        'keyword_retention_days' => (int) env('SAAS_SEO_KEYWORD_RETENTION_DAYS', 480),
        'dataforseo_locations' => [
            'es' => ['language' => 'es', 'location' => 2724],
            'en' => ['language' => 'en', 'location' => 2840],
        ],
        'dataforseo_resources' => [
            'keywords' => 'seo_tracked_keywords',
            'positions' => 'seo_keyword_positions',
            'metrics' => 'seo_keyword_metrics',
        ],
        'page_fetcher' => env('SAAS_SEO_PAGE_FETCHER', 'http'),
        'page_audit_hours' => (int) env('SAAS_SEO_PAGE_AUDIT_HOURS', 24),
        'page_audit_max_urls' => (int) env('SAAS_SEO_PAGE_AUDIT_MAX_URLS', 20),
    ],

    'locales' => ['es', 'en', 'fr', 'it', 'pt'],

    'timezone' => 'Europe/Madrid',

    /*
    | Tema visual del panel de administración (Filament). Lo aplica
    | SaasPanelPlugin sin CSS propio del producto ni paso de compilación.
    | brand_name vacío usa app.name. Los logos y el favicon son una URL
    | absoluta (http/https) o una ruta que empiece por "/". default_mode:
    | light, dark o system. font: "system" o el nombre de una fuente (se carga
    | desde Bunny Fonts). Colores en hexadecimal (#rgb o #rrggbb).
    | Documentación: docs/PANEL-TEMA.md.
    */
    'panel' => [
        'enabled' => env('SAAS_PANEL_THEME', true),
        'brand_name' => env('SAAS_PANEL_BRAND_NAME', 'Webnu'),
        'logo_url' => env('SAAS_PANEL_LOGO_URL', '/adminlte/img/logo-color.png'),
        'logo_dark_url' => env('SAAS_PANEL_LOGO_DARK_URL', '/adminlte/img/logo-white.png'),
        'favicon_url' => env('SAAS_PANEL_FAVICON_URL', '/adminlte/img/isotipo-color.png'),
        'primary_color' => env('SAAS_PANEL_PRIMARY_COLOR', '#004ac6'),
        'accent_color' => env('SAAS_PANEL_ACCENT_COLOR', '#0ea5e9'),
        'default_mode' => env('SAAS_PANEL_DEFAULT_MODE', 'light'),
        'font' => env('SAAS_PANEL_FONT', 'system'),

        /*
        | Menú del panel (núcleo: Colorful\Saas\Filament\Navigation\AdminNavigation).
        | Webnu añade sus grupos «Webnu» (arriba) y «Blog» (junto a Contenido y SEO);
        | sus pantallas usan esas mismas etiquetas en $navigationGroup.
        */
        'navigation' => [
            'groups' => ['webnu', 'clients', 'billing', 'acquisition', 'strategy', 'marketing', 'content', 'blog', 'settings', 'operations'],
            'labels' => ['webnu' => 'Webnu', 'blog' => 'Blog'],
        ],

        /*
        | Extensiones de producto: Webnu suma sus funciones a las secciones del núcleo
        | (una sola sección de usuarios), sin crear secciones duplicadas.
        */
        'extensions' => [
            \Colorful\Saas\Filament\Resources\UserResource::class => [\App\Saas\Panel\WebnuUserExtension::class],
        ],
    ],

    /*
    | Decide si el usuario es superadmin. null deniega el acceso.
    | Acepta un callable o el nombre de una clase invocable.
    */
    'super_admin' => \App\Saas\ChecksWebnuSuperAdmin::class,

    /*
    | Código 2FA en el login web (núcleo): LoginController y GoogleAuthController llaman a
    | TwoFactorLogin::intercept() y el login pinta <x-saas::two-factor-login />.
    */
    'two_factor_login' => [
        'enabled' => true,
        'path' => 'two-factor/login',
        'login_route' => 'login',
        'redirect' => '/admin',
        'guard' => 'web',
        'ttl_seconds' => 300,
        'max_attempts_per_user' => 5,
        'max_attempts_per_ip' => 20,
    ],

    /*
    | Claves de platform settings registradas por el producto o módulos.
    | Cada entrada: key, type (string|bool), is_secret, config_path, env_key, required.
    */
    // Claves propias de Webnu (TVPik, cartelería, pre-alta, Stripe…): App\Saas\Settings\WebnuSettingKeys.
    'settings_keys' => App\Saas\Settings\WebnuSettingKeys::definitions(),
];
