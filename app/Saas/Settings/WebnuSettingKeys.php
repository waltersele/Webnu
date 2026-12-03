<?php

namespace App\Saas\Settings;

use Colorful\Saas\Modules\Addons\AddonManifest;

/**
 * Claves y configuraciones de Webnu en los Ajustes del núcleo (/panel/ajustes).
 *
 * Regla de todos los SaaS: claves y configuraciones se guardan en el almacén del
 * núcleo (saas_platform_settings, cifrado) y se editan desde su backend.
 * - Lo común usa las claves del núcleo: correo, contacto, Gemini, Google, analítica, Resend, Stripe (billing).
 * - Lo propio de Webnu se declara aquí como complementos del producto.
 * - Lo que se edita en su propia pantalla (precios Stripe, comercial, marca) se guarda
 *   también en el núcleo, con el prefijo webnu.*, sin mostrarse en Ajustes.
 */
final class WebnuSettingKeys
{
    /** Clave antigua de Webnu (tabla platform_settings) → clave del núcleo. */
    public const MAP = [
        'gemini_api_key' => 'integrations.gemini.api_key',
        'gemini_model' => 'integrations.gemini.model',
        'mail_mailer' => 'mail.mailer',
        'mail_host' => 'mail.host',
        'mail_port' => 'mail.port',
        'mail_encryption' => 'mail.scheme',
        'mail_username' => 'mail.username',
        'mail_password' => 'mail.password',
        'mail_from_address' => 'mail.from_address',
        'mail_from_name' => 'mail.from_name',
        'contact_leads_email' => 'contact.leads_email',
        'contact_suggestions_email' => 'contact.suggestions_email',
        'contact_public_email' => 'contact.public_email',
        'google_client_id' => 'integrations.google_oauth.client_id',
        'google_client_secret' => 'integrations.google_oauth.client_secret',
        'google_redirect_uri' => 'integrations.google_oauth.redirect_uri',
        'stripe_key' => 'stripe.publishable',
        'stripe_secret' => 'stripe.secret',
        'stripe_webhook_secret' => 'stripe.webhook_secret',
        'cookie_banner_enabled' => 'analytics.banner_enabled',
        'load_google_before_consent' => 'analytics.load_before_consent',
        'gtag_measurement_id' => 'analytics.ga4_measurement_id',
        'gtm_container_id' => 'analytics.gtm_container_id',
        'google_site_verification' => 'analytics.google_site_verification',
        'clarity_project_id' => 'analytics.clarity_project_id',
        'meta_pixel_id' => 'analytics.meta_pixel_id',
        'linkedin_partner_id' => 'analytics.linkedin_partner_id',
        'plausible_domain' => 'analytics.plausible_domain',
        'measurement_enabled' => 'measurement.enabled',
        'plausible_upstream_url' => 'measurement.plausible_upstream_url',
        'tvpik_api_url' => 'tvpik.api_url',
        'tvpik_web_url' => 'tvpik.web_url',
        'tvpik_app_key' => 'tvpik.app_key',
        'tvpik_stub_screens' => 'tvpik.stub_screens',
        'digital_signage_app_key' => 'signage.app_key',
        'digital_signage_only_enabled' => 'signage.only_enabled',
        'pre_alta_ingest_key' => 'pre_alta.ingest_key',
        'content_connector_secret' => 'content_connector.secret',
        'ai_costs_public_daily_budget_usd' => 'ai_costs.public_daily_budget_usd',
        'ai_costs_input_per_million' => 'ai_costs.input_per_million',
        'ai_costs_output_per_million' => 'ai_costs.output_per_million',
        'ai_costs_grounded_per_request' => 'ai_costs.grounded_per_request',
        'ai_costs_grounded_free_per_day' => 'ai_costs.grounded_free_per_day',
        'ai_costs_usd_to_eur' => 'ai_costs.usd_to_eur',
        'turnstile_site_key' => 'turnstile.site_key',
        'turnstile_secret' => 'turnstile.secret',
        'shoow_partner_secret' => 'shoow.partner_secret',
        // Marca: las mismas claves que usa el núcleo (panel, API de marca).
        'brand_logo_path' => 'branding.logo_url',
        'brand_isotipo_path' => 'branding.isotype_url',
        'brand_favicon_path' => 'branding.favicon_url',
        'brand_og_path' => 'branding.og_image_url',
    ];

    /** Complementos del producto que aparecen en Ajustes: id => [nombre, descripción, claves]. */
    public const ADDONS = [
        'tvpik' => ['TVPik', 'Conexión con TVPik para mostrar la carta en pantallas.', ['tvpik.api_url', 'tvpik.web_url', 'tvpik.app_key', 'tvpik.stub_screens']],
        'signage' => ['Cartelería digital', 'Clave de la app de cartelería que lee las cartas.', ['signage.app_key', 'signage.only_enabled']],
        'pre_alta' => ['Pre-alta comercial', 'Clave con la que el equipo comercial envía pre-altas de restaurantes.', ['pre_alta.ingest_key']],
        'content_connector' => ['Content connector (blog)', 'Secreto del conector que publica artículos en el blog de Webnu.', ['content_connector.secret']],
        'ai_costs' => ['Gasto de IA', 'Tope diario (USD) de «Tu carta en 1 minuto» y precios de Gemini para calcular el gasto. Vacío = valores por defecto.', ['ai_costs.public_daily_budget_usd', 'ai_costs.input_per_million', 'ai_costs.output_per_million', 'ai_costs.grounded_per_request', 'ai_costs.grounded_free_per_day', 'ai_costs.usd_to_eur']],
        'turnstile' => ['Captcha (Cloudflare Turnstile)', 'Protege «Tu carta en 1 minuto» de bots. Claves gratis en dash.cloudflare.com → Turnstile. Vacío = sin captcha.', ['turnstile.site_key', 'turnstile.secret']],
        'shoow' => ['SHOOW (reservas)', 'Secreto compartido con SHOOW para que los restaurantes conecten su carta en un clic. Debe ser igual a WEBNU_PARTNER_SECRET en SHOOW.', ['shoow.partner_secret']],
        'measurement' => ['Medición propia', 'Analítica propia de Webnu y proxy de Plausible.', ['measurement.enabled', 'measurement.plausible_upstream_url']],
    ];

    /** Complementos del núcleo que usa Webnu (opt-in). */
    public const CORE_ADDONS = ['mail', 'contact', 'gemini', 'google_oauth'];

    public static function coreKey(string $legacyKey): string
    {
        return self::MAP[$legacyKey] ?? 'webnu.' . $legacyKey;
    }

    /** mail.scheme del núcleo usa smtp/smtps; Webnu guardaba tls/ssl. */
    public static function normalize(string $legacyKey, ?string $value): ?string
    {
        // La marca del núcleo guarda URLs; Webnu guardaba rutas relativas a public/.
        if (str_starts_with($legacyKey, 'brand_') && $value !== null && $value !== ''
            && ! preg_match('#^(https?:)?//#i', $value) && ! str_starts_with($value, '/')) {
            return asset($value);
        }

        if ($legacyKey === 'mail_encryption' && $value !== null) {
            return match (strtolower(trim($value))) {
                'ssl', 'smtps' => 'smtps',
                'tls', 'starttls', 'smtp' => 'smtp',
                default => null,
            };
        }

        return $value;
    }

    /**
     * Definiciones de las claves propias (saas.settings_keys). Sin config_path: Webnu
     * las aplica con sus configuradores, como hasta ahora.
     *
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        $d = static fn (string $key, bool $secret, ?string $env = null, string $type = 'string'): array => [
            'key' => $key, 'type' => $type, 'is_secret' => $secret, 'env_key' => $env, 'required' => false,
        ];

        return [
            $d('tvpik.api_url', false, 'TVPIK_API_URL'),
            $d('tvpik.web_url', false, 'TVPIK_WEB_URL'),
            $d('tvpik.app_key', true, 'TVPIK_APP_KEY'),
            $d('tvpik.stub_screens', false, 'TVPIK_STUB_SCREENS', 'bool'),
            $d('signage.app_key', true, 'DIGITAL_SIGNAGE_APP_KEY'),
            $d('signage.only_enabled', false, 'DIGITAL_SIGNAGE_ONLY_ENABLED', 'bool'),
            $d('pre_alta.ingest_key', true, 'PRE_ALTA_INGEST_KEY'),
            $d('content_connector.secret', true, 'CONTENT_CONNECTOR_SECRET'),
            $d('measurement.enabled', false, null, 'bool'),
            $d('ai_costs.public_daily_budget_usd', false),
            $d('ai_costs.input_per_million', false),
            $d('ai_costs.output_per_million', false),
            $d('ai_costs.grounded_per_request', false),
            $d('ai_costs.grounded_free_per_day', false),
            $d('ai_costs.usd_to_eur', false),
            $d('turnstile.site_key', false, 'TURNSTILE_SITE_KEY'),
            $d('turnstile.secret', true, 'TURNSTILE_SECRET'),
            $d('shoow.partner_secret', true, 'SHOOW_PARTNER_SECRET'),
            $d('measurement.plausible_upstream_url', false, 'PLAUSIBLE_UPSTREAM_URL'),
        ];
    }

    /** @return list<AddonManifest> */
    public static function manifests(): array
    {
        $manifests = [];
        foreach (self::ADDONS as $id => [$name, $description, $keys]) {
            $manifests[] = new AddonManifest(
                id: $id,
                name: $name,
                description: $description,
                type: AddonManifest::TYPE_INTEGRATION,
                group: 'platform',
                origin: AddonManifest::ORIGIN_PRODUCT,
                settings: $keys,
                switchable: false,
            );
        }

        return $manifests;
    }
}
