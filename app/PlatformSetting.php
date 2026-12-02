<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Saas\Settings\WebnuSettingKeys;
use Colorful\Saas\Contracts\PlatformSettings;
use Colorful\Saas\Modules\Settings\Models\PlatformSetting as CorePlatformSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class PlatformSetting extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected static $encryptedKeys = [
        'gemini_api_key',
        'mail_password',
        'stripe_secret',
        'stripe_webhook_secret',
        'google_client_secret',
        'pre_alta_ingest_key',
        'content_connector_secret',
        'tvpik_app_key',
        'digital_signage_app_key',
    ];

    /**
     * Lee una clave. Las claves y configuraciones viven en el almacén del núcleo
     * (saas_platform_settings, /panel/ajustes); la tabla antigua platform_settings
     * solo se lee como respaldo si la clave aún no se ha copiado (nunca se borra).
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (static::coreStoreReady()) {
            $row = CorePlatformSetting::query()->where('key', WebnuSettingKeys::coreKey($key))->first();
            if ($row !== null) {
                $payload = $row->getAttribute('value_encrypted');
                if (! is_string($payload) || $payload === '') {
                    return $default;
                }

                try {
                    $value = Crypt::decryptString($payload);
                } catch (\Throwable $e) {
                    return $default;
                }

                return $value === '' ? $default : $value;
            }
        }

        return static::legacyValue($key, $default);
    }

    /** Escribe en el almacén del núcleo (cifrado). Vacío = sin valor. */
    public static function setValue(string $key, ?string $value): void
    {
        $value = WebnuSettingKeys::normalize($key, $value === '' ? null : $value);

        if (! static::coreStoreReady()) {
            static::legacySetValue($key, $value);

            return;
        }

        app(PlatformSettings::class)->put(WebnuSettingKeys::coreKey($key), $value);
    }

    /** Valor en la tabla antigua (solo lectura de respaldo y para la copia al núcleo). */
    public static function legacyValue(string $key, ?string $default = null): ?string
    {
        if (! static::legacyStoreReady()) {
            return $default;
        }

        $row = static::find($key);
        if (! $row || $row->value === null || $row->value === '') {
            return $default;
        }

        if (in_array($key, static::$encryptedKeys, true)) {
            try {
                return Crypt::decryptString($row->value);
            } catch (\Throwable $e) {
                return $default;
            }
        }

        return $row->value;
    }

    private static function legacySetValue(string $key, ?string $value): void
    {
        if ($value === null) {
            static::where('key', $key)->delete();

            return;
        }

        static::updateOrCreate(
            ['key' => $key],
            ['value' => in_array($key, static::$encryptedKeys, true) ? Crypt::encryptString($value) : $value]
        );
    }

    private static ?bool $coreStoreReady = null;

    private static ?bool $legacyStoreReady = null;

    public static function coreStoreReady(): bool
    {
        if (static::$coreStoreReady !== true) {
            try {
                static::$coreStoreReady = config('saas.modules.settings') === true && Schema::hasTable('saas_platform_settings');
            } catch (\Throwable $e) {
                return false;
            }
        }

        return static::$coreStoreReady;
    }

    private static function legacyStoreReady(): bool
    {
        if (static::$legacyStoreReady !== true) {
            try {
                static::$legacyStoreReady = Schema::hasTable('platform_settings');
            } catch (\Throwable $e) {
                return false;
            }
        }

        return static::$legacyStoreReady;
    }

    public static function geminiApiKey(): ?string
    {
        $fromDb = static::getValue('gemini_api_key');
        if ($fromDb) {
            return trim($fromDb);
        }

        $fromEnv = static::envValue('GEMINI_API_KEY');

        return $fromEnv !== null && $fromEnv !== '' ? trim($fromEnv) : null;
    }

    public static function geminiModel(): string
    {
        $default = config('menu_scan.default_gemini_model', 'gemini-2.5-flash-lite');
        $model = static::getValue('gemini_model') ?? static::envValue('GEMINI_MODEL', $default);
        $model = trim($model) !== '' ? trim($model) : $default;

        return static::resolveGeminiModel($model);
    }

    public static function resolveGeminiModel(string $model): string
    {
        $aliases = config('menu_scan.gemini_model_aliases', []);

        return $aliases[$model] ?? $model;
    }

    /**
     * Modelos a probar en orden (preferido + respaldos verificados en generateContent).
     *
     * @return array<int, string>
     */
    public static function geminiModelsToTry(?string $preferred = null): array
    {
        $preferred = static::resolveGeminiModel(trim($preferred ?? static::geminiModel()));
        $fallbacks = config('menu_scan.gemini_model_fallbacks', []);

        $models = array_merge([$preferred], $fallbacks);
        $resolved = [];
        foreach ($models as $model) {
            $model = static::resolveGeminiModel($model);
            if ($model !== '' && ! in_array($model, $resolved, true)) {
                $resolved[] = $model;
            }
        }

        return $resolved;
    }

    public static function hasGeminiApiKey(): bool
    {
        return static::geminiApiKey() !== null && static::geminiApiKey() !== '';
    }

    public static function geminiApiKeyHint(): ?string
    {
        $key = static::geminiApiKey();
        if (! $key || strlen($key) < 8) {
            return null;
        }

        return '••••' . substr($key, -4);
    }

    protected static function stringSetting(string $key, string $configPath, string $fallback): string
    {
        $value = static::getValue($key);
        if ($value !== null && $value !== '') {
            return $value;
        }

        $fromConfig = config($configPath);
        if ($fromConfig !== null && $fromConfig !== '') {
            return (string) $fromConfig;
        }

        return $fallback;
    }

    public static function mailMailer(): string
    {
        return static::stringSetting('mail_mailer', 'platform.mail.mailer', 'smtp');
    }

    public static function mailHost(): ?string
    {
        return static::getValue('mail_host') ?? config('platform.mail.host');
    }

    public static function mailPort(): int
    {
        $port = static::getValue('mail_port') ?? config('platform.mail.port', 587);

        return (int) $port;
    }

    public static function mailUsername(): ?string
    {
        return static::getValue('mail_username') ?? config('platform.mail.username');
    }

    public static function mailPassword(): ?string
    {
        $fromDb = static::getValue('mail_password');
        if ($fromDb !== null && $fromDb !== '') {
            return $fromDb;
        }

        $fromEnv = static::envValue('MAIL_PASSWORD');

        return $fromEnv !== null && $fromEnv !== '' ? $fromEnv : null;
    }

    public static function mailEncryption(): ?string
    {
        $value = static::getValue('mail_encryption');
        if ($value !== null) {
            return $value === '' ? null : $value;
        }

        $fromConfig = config('platform.mail.encryption');

        return $fromConfig === null || $fromConfig === '' ? null : $fromConfig;
    }

    public static function mailFromAddress(): string
    {
        return static::stringSetting('mail_from_address', 'platform.mail.from_address', 'info@webnu.es');
    }

    public static function mailFromName(): string
    {
        return static::stringSetting('mail_from_name', 'platform.mail.from_name', 'Webnu');
    }

    public static function contactLeadsEmail(): string
    {
        return static::stringSetting('contact_leads_email', 'platform.contact.leads_email', 'hello@webnu.es');
    }

    public static function contactSuggestionsEmail(): string
    {
        return static::stringSetting('contact_suggestions_email', 'platform.contact.suggestions_email', 'hello@webnu.es');
    }

    public static function contactPublicEmail(): string
    {
        return static::stringSetting('contact_public_email', 'platform.contact.public_email', 'hello@webnu.es');
    }

    public static function mailPasswordHint(): ?string
    {
        $password = static::mailPassword();
        if (! $password || strlen($password) < 4) {
            return null;
        }

        return '••••' . substr($password, -2);
    }

    public static function hasMailPassword(): bool
    {
        return static::mailPassword() !== null && static::mailPassword() !== '';
    }

    /** URL pública de un asset de marca (clave en config platform.brand). */
    public static function brandUrl(string $key = 'logo'): string
    {
        $custom = static::getValue('brand_' . $key . '_path');
        if (is_string($custom) && $custom !== '') {
            return preg_match('#^(https?:)?//#i', $custom) ? $custom : asset(ltrim($custom, '/'));
        }

        $paths = config('platform.brand', []);
        $path = $paths[$key] ?? $paths['logo'] ?? 'adminlte/img/logo-color.png';

        return asset($path);
    }

    /** Ruta absoluta en disco para PDF/QR (misma clave que brandUrl). */
    public static function brandPath(string $key = 'logo'): string
    {
        $custom = static::getValue('brand_' . $key . '_path');
        if (is_string($custom) && $custom !== '') {
            // URL (marca del núcleo) o ruta relativa antigua: se resuelve dentro de public/.
            $custom = ltrim((string) (parse_url($custom, PHP_URL_PATH) ?? ''), '/');
            $clean = preg_replace('/\?.*$/', '', $custom);
            if (is_string($clean) && $clean !== '') {
                return public_path($clean);
            }
        }

        $paths = config('platform.brand', []);
        $path = $paths[$key] ?? $paths['logo'] ?? 'adminlte/img/logo-color.png';

        return public_path($path);
    }

    public static function salesHandoffPlanKey(): string
    {
        $key = static::getValue('sales_handoff_plan_key');

        return $key !== null && $key !== '' ? $key : (string) config('plans.trial_tier', 'pro');
    }

    public static function salesHandoffTrialDays(): int
    {
        $days = static::getValue('sales_handoff_trial_days');

        return $days !== null && $days !== '' ? max(1, (int) $days) : (int) config('plans.trial_days', 14);
    }

    public static function salesDemoMaxPhotoProducts(): int
    {
        $max = static::getValue('sales_demo_max_photo_products');

        return $max !== null && $max !== '' ? max(1, (int) $max) : 2;
    }

    public static function secretHint(?string $value): ?string
    {
        if (! $value || strlen($value) < 8) {
            return null;
        }

        return '••••' . substr($value, -4);
    }

    /**
     * Variable del .env -> clave de config donde queda (sobrevive a config:cache; env() no).
     *
     * @var array<string, string>
     */
    protected const ENV_CONFIG = [
        'GEMINI_API_KEY' => 'menu_scan.gemini.api_key',
        'GEMINI_MODEL' => 'menu_scan.default_gemini_model',
        'MAIL_PASSWORD' => 'mail.mailers.smtp.password',
        'STRIPE_KEY' => 'services.stripe.key',
        'STRIPE_SECRET' => 'services.stripe.secret',
        'STRIPE_WEBHOOK_SECRET' => 'services.stripe.webhook_secret',
        'TVPIK_API_URL' => 'tvpik.api_url',
        'TVPIK_APP_KEY' => 'tvpik.app_key',
        'DIGITAL_SIGNAGE_APP_KEY' => 'digital_signage.app_key',
        'TVPIK_WEB_URL' => 'tvpik.web_app_url',
        'TVPIK_STUB_SCREENS' => 'tvpik.stub_screens',
        'DIGITAL_SIGNAGE_ONLY_ENABLED' => 'digital_signage.only_enabled',
        'GOOGLE_CLIENT_ID' => 'services.google.client_id',
        'GOOGLE_CLIENT_SECRET' => 'services.google.client_secret',
        'GOOGLE_REDIRECT_URI' => 'services.google.redirect',
        'PRE_ALTA_INGEST_KEY' => 'pre_alta.ingest_key',
        'CONTENT_CONNECTOR_SECRET' => 'blog.connector.secret',
    ];

    /**
     * Respaldo del .env cuando Ajustes no tiene valor. Con config:cache (el despliegue
     * lo hace) env() devuelve null fuera de config/: se lee la clave de config equivalente.
     */
    protected static function envValue(string $key, mixed $default = null): mixed
    {
        $configKey = static::ENV_CONFIG[$key] ?? null;
        if ($configKey !== null) {
            $value = config($configKey);
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        $value = env($key);

        return $value !== null && $value !== '' ? $value : $default;
    }

    protected static function secretFromDbOrEnv(string $dbKey, string $envKey): ?string
    {
        $fromDb = static::getValue($dbKey);
        if ($fromDb !== null && trim($fromDb) !== '') {
            return trim($fromDb);
        }

        $fromEnv = static::envValue($envKey);

        return $fromEnv !== null && $fromEnv !== '' ? trim($fromEnv) : null;
    }

    public static function stripeKey(): ?string
    {
        $fromDb = static::getValue('stripe_key');
        if ($fromDb !== null && trim($fromDb) !== '') {
            return trim($fromDb);
        }

        $fromEnv = static::envValue('STRIPE_KEY');

        return $fromEnv !== null && $fromEnv !== '' ? trim($fromEnv) : null;
    }

    public static function stripeSecret(): ?string
    {
        return static::secretFromDbOrEnv('stripe_secret', 'STRIPE_SECRET');
    }

    public static function stripeWebhookSecret(): ?string
    {
        return static::secretFromDbOrEnv('stripe_webhook_secret', 'STRIPE_WEBHOOK_SECRET');
    }

    public static function hasStripeSecret(): bool
    {
        $secret = static::stripeSecret();

        return $secret !== null && $secret !== '';
    }

    public static function stripeSecretHint(): ?string
    {
        return static::secretHint(static::stripeSecret());
    }

    public static function stripeWebhookHint(): ?string
    {
        return static::secretHint(static::stripeWebhookSecret());
    }

    public static function tvpikApiUrl(): ?string
    {
        $fromDb = static::getValue('tvpik_api_url');
        if ($fromDb !== null && trim($fromDb) !== '') {
            return rtrim(trim($fromDb), '/');
        }

        $fromEnv = static::envValue('TVPIK_API_URL');

        return $fromEnv !== null && $fromEnv !== '' ? rtrim(trim($fromEnv), '/') : null;
    }

    public static function tvpikAppKey(): ?string
    {
        $fromDb = static::getValue('tvpik_app_key');
        if ($fromDb !== null && trim($fromDb) !== '') {
            return trim($fromDb);
        }

        $fromEnv = static::envValue('TVPIK_APP_KEY') ?: static::envValue('DIGITAL_SIGNAGE_APP_KEY');

        return $fromEnv !== null && $fromEnv !== '' ? trim($fromEnv) : null;
    }

    public static function tvpikWebUrl(): string
    {
        $fromDb = static::getValue('tvpik_web_url');
        if ($fromDb !== null && trim($fromDb) !== '') {
            return rtrim(trim($fromDb), '/');
        }

        return rtrim((string) static::envValue('TVPIK_WEB_URL', 'https://app.tvpik.com'), '/');
    }

    public static function tvpikStubScreens(): bool
    {
        $fromDb = static::getValue('tvpik_stub_screens');
        if ($fromDb !== null && $fromDb !== '') {
            return filter_var($fromDb, FILTER_VALIDATE_BOOLEAN);
        }

        return filter_var(static::envValue('TVPIK_STUB_SCREENS', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function tvpikAppKeyHint(): ?string
    {
        return static::secretHint(static::tvpikAppKey());
    }

    public static function digitalSignageAppKey(): ?string
    {
        $fromDb = static::getValue('digital_signage_app_key');
        if ($fromDb !== null && trim($fromDb) !== '') {
            return trim($fromDb);
        }

        $fromEnv = static::envValue('DIGITAL_SIGNAGE_APP_KEY');

        return $fromEnv !== null && $fromEnv !== '' ? trim($fromEnv) : null;
    }

    public static function digitalSignageOnlyEnabled(): bool
    {
        $fromDb = static::getValue('digital_signage_only_enabled');
        if ($fromDb !== null && $fromDb !== '') {
            return filter_var($fromDb, FILTER_VALIDATE_BOOLEAN);
        }

        return filter_var(static::envValue('DIGITAL_SIGNAGE_ONLY_ENABLED', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function digitalSignageAppKeyHint(): ?string
    {
        return static::secretHint(static::digitalSignageAppKey());
    }

    public static function googleClientId(): ?string
    {
        $fromDb = static::getValue('google_client_id');
        if ($fromDb !== null && trim($fromDb) !== '') {
            return trim($fromDb);
        }

        $fromEnv = static::envValue('GOOGLE_CLIENT_ID');

        return $fromEnv !== null && $fromEnv !== '' ? trim($fromEnv) : null;
    }

    public static function googleClientSecret(): ?string
    {
        return static::secretFromDbOrEnv('google_client_secret', 'GOOGLE_CLIENT_SECRET');
    }

    public static function googleRedirectUri(): string
    {
        $fromDb = static::getValue('google_redirect_uri');
        if ($fromDb !== null && trim($fromDb) !== '') {
            return rtrim(trim($fromDb), '/');
        }

        $fromEnv = static::envValue('GOOGLE_REDIRECT_URI');
        if ($fromEnv !== null && trim($fromEnv) !== '') {
            return rtrim(trim($fromEnv), '/');
        }

        return rtrim((string) config('app.url'), '/') . '/auth/google/callback';
    }

    public static function hasGoogleOAuth(): bool
    {
        $id = static::googleClientId();
        $secret = static::googleClientSecret();

        return $id !== null && $id !== '' && $secret !== null && $secret !== '';
    }

    public static function googleClientSecretHint(): ?string
    {
        return static::secretHint(static::googleClientSecret());
    }

    public static function preAltaIngestKey(): ?string
    {
        return static::secretFromDbOrEnv('pre_alta_ingest_key', 'PRE_ALTA_INGEST_KEY');
    }

    public static function hasPreAltaIngestKey(): bool
    {
        $key = static::preAltaIngestKey();

        return $key !== null && $key !== '';
    }

    public static function preAltaIngestKeyHint(): ?string
    {
        return static::secretHint(static::preAltaIngestKey());
    }

    public static function contentConnectorSecret(): ?string
    {
        return static::secretFromDbOrEnv('content_connector_secret', 'CONTENT_CONNECTOR_SECRET');
    }

    public static function hasContentConnectorSecret(): bool
    {
        $secret = static::contentConnectorSecret();

        return $secret !== null && $secret !== '';
    }

    public static function contentConnectorSecretHint(): ?string
    {
        return static::secretHint(static::contentConnectorSecret());
    }
}
