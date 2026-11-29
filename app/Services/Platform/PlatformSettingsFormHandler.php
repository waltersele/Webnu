<?php

namespace App\Services\Platform;

use App\PlatformSetting;
use App\Services\MenuScan\GeminiMenuScanProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Guardado y pruebas de la configuración de plataforma de Webnu.
 * Lo usan el formulario del panel único (/panel/configuracion) y el controlador antiguo,
 * así ambos aplican exactamente la misma lógica.
 */
class PlatformSettingsFormHandler
{
    public const MAIL_KEYS = [
        'mail_mailer', 'mail_host', 'mail_port', 'mail_username', 'mail_password',
        'mail_encryption', 'mail_from_address', 'mail_from_name',
    ];

    public const CONTACT_KEYS = ['contact_leads_email', 'contact_suggestions_email', 'contact_public_email'];

    public const INTEGRATION_KEYS = [
        'stripe_key', 'stripe_secret', 'stripe_webhook_secret', 'google_client_id', 'google_client_secret',
        'google_redirect_uri', 'pre_alta_ingest_key', 'content_connector_secret', 'tvpik_api_url',
        'tvpik_web_url', 'tvpik_app_key', 'digital_signage_app_key',
        'resend_api_key', 'resend_webhook_secret', 'marketing_from',
    ];

    public const INTEGRATION_FLAGS = [
        'clear_stripe_secret', 'clear_stripe_webhook_secret', 'clear_google_client_secret',
        'clear_pre_alta_ingest_key', 'clear_content_connector_secret', 'clear_tvpik_app_key',
        'clear_digital_signage_app_key', 'tvpik_stub_screens', 'digital_signage_only_enabled',
        'clear_resend_api_key', 'clear_resend_webhook_secret', 'marketing_sending_enabled',
    ];

    public const MEASUREMENT_FLAGS = ['measurement_enabled', 'cookie_banner_enabled', 'load_google_before_consent'];

    public const MEASUREMENT_KEYS = [
        'google_site_verification', 'gtag_measurement_id', 'gtm_container_id', 'clarity_project_id',
        'meta_pixel_id', 'linkedin_partner_id', 'plausible_domain', 'plausible_upstream_url',
    ];

    public function __construct(
        private readonly PlatformSettingsService $settings,
    ) {
    }

    /** @return array<string, string> */
    public static function rules(): array
    {
        return [
            'gemini_api_key' => 'nullable|string|min:20|max:500',
            'gemini_model' => 'nullable|string|max:64',
            'clear_gemini_key' => 'nullable|boolean',
            'mail_mailer' => 'nullable|string|in:smtp,log,sendmail',
            'mail_host' => 'nullable|string|max:255',
            'mail_port' => 'nullable|integer|min:1|max:65535',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:500',
            'mail_encryption' => 'nullable|in:tls,ssl',
            'mail_from_address' => 'nullable|email|max:255',
            'mail_from_name' => 'nullable|string|max:255',
            'clear_mail_password' => 'nullable|boolean',
            'contact_leads_email' => 'required|email|max:255',
            'contact_suggestions_email' => 'required|email|max:255',
            'contact_public_email' => 'required|email|max:255',
            'stripe_key' => 'nullable|string|max:255',
            'stripe_secret' => 'nullable|string|max:500',
            'stripe_webhook_secret' => 'nullable|string|max:500',
            'clear_stripe_secret' => 'nullable|boolean',
            'clear_stripe_webhook_secret' => 'nullable|boolean',
            'google_client_id' => 'nullable|string|max:255',
            'google_client_secret' => 'nullable|string|max:500',
            'google_redirect_uri' => 'nullable|url|max:500',
            'clear_google_client_secret' => 'nullable|boolean',
            'pre_alta_ingest_key' => 'nullable|string|max:500',
            'clear_pre_alta_ingest_key' => 'nullable|boolean',
            'content_connector_secret' => 'nullable|string|min:16|max:500',
            'clear_content_connector_secret' => 'nullable|boolean',
            'tvpik_api_url' => 'nullable|url|max:500',
            'tvpik_web_url' => 'nullable|url|max:500',
            'tvpik_app_key' => 'nullable|string|max:500',
            'clear_tvpik_app_key' => 'nullable|boolean',
            'tvpik_stub_screens' => 'nullable|boolean',
            'resend_api_key' => 'nullable|string|starts_with:re_|max:500',
            'clear_resend_api_key' => 'nullable|boolean',
            'resend_webhook_secret' => 'nullable|string|starts_with:whsec_|max:500',
            'clear_resend_webhook_secret' => 'nullable|boolean',
            'marketing_from' => ['nullable', 'string', 'max:255', 'regex:/^(?:[^<>]+<\s*[^<>@\s]+@[^<>@\s]+\s*>|[^<>@\s]+@[^<>@\s]+)$/'],
            'marketing_sending_enabled' => 'nullable|boolean',
            'digital_signage_app_key' => 'nullable|string|max:500',
            'clear_digital_signage_app_key' => 'nullable|boolean',
            'digital_signage_only_enabled' => 'nullable|boolean',
            'measurement_section' => 'nullable|boolean',
            'measurement_enabled' => 'nullable|boolean',
            'cookie_banner_enabled' => 'nullable|boolean',
            'load_google_before_consent' => 'nullable|boolean',
            'google_site_verification' => 'nullable|string|max:128',
            'gtag_measurement_id' => 'nullable|string|max:32',
            'gtm_container_id' => 'nullable|string|max:32',
            'clarity_project_id' => 'nullable|string|max:64',
            'meta_pixel_id' => 'nullable|string|max:64',
            'linkedin_partner_id' => 'nullable|string|max:64',
            'plausible_domain' => 'nullable|string|max:255',
            'plausible_upstream_url' => 'nullable|url|max:500',
        ];
    }

    private static function flag(array $input, string $key): bool
    {
        return filter_var($input[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    private static function filled(array $input, string $key): bool
    {
        return isset($input[$key]) && trim((string) $input[$key]) !== '';
    }

    /**
     * Aplica el formulario ya validado. Los secretos vacíos se conservan; se borran
     * solo con su casilla clear_*. La medición solo se toca si measurement_section es verdadero.
     */
    public function save(array $input): void
    {
        if (self::flag($input, 'clear_gemini_key')) {
            $this->settings->clearGeminiApiKey();
        } elseif (self::filled($input, 'gemini_api_key')) {
            $this->settings->updateGemini($input['gemini_api_key'], $input['gemini_model'] ?? null);
        } elseif (self::filled($input, 'gemini_model')) {
            $this->settings->updateGemini(null, $input['gemini_model']);
        }

        if (self::flag($input, 'clear_mail_password')) {
            $this->settings->clearMailPassword();
        }

        $this->settings->updateMail(array_intersect_key($input, array_flip(self::MAIL_KEYS)));
        $this->settings->updateContact(array_intersect_key($input, array_flip(self::CONTACT_KEYS)));

        $integrations = array_intersect_key($input, array_flip(self::INTEGRATION_KEYS));
        foreach (self::INTEGRATION_FLAGS as $flag) {
            $integrations[$flag] = self::flag($input, $flag);
        }
        $this->settings->updateIntegrations($integrations);

        if (self::flag($input, 'measurement_section')) {
            $measurement = [];
            foreach (self::MEASUREMENT_FLAGS as $flag) {
                $measurement[$flag] = self::flag($input, $flag);
            }
            foreach (self::MEASUREMENT_KEYS as $key) {
                $measurement[$key] = $input[$key] ?? null;
            }
            app(MeasurementSettingsService::class)->update($measurement);
        }

        $this->applyRuntimeConfig();
    }

    public function applyRuntimeConfig(): void
    {
        app(PlatformMailConfigurator::class)->apply();
        app(PlatformStripeConfigurator::class)->apply();
        app(PlatformGoogleConfigurator::class)->apply();
        app(PlatformIntegrationsConfigurator::class)->apply();
    }

    /** @return array{ok: bool, message: string} */
    public function testGemini(?string $formKey, ?string $formModel): array
    {
        $fromForm = $formKey !== null && trim($formKey) !== '';
        $apiKey = $fromForm ? trim($formKey) : $this->settings->geminiApiKey();
        $model = ($formModel !== null && trim($formModel) !== '')
            ? PlatformSetting::resolveGeminiModel(trim($formModel))
            : $this->settings->geminiModel();

        $result = GeminiMenuScanProvider::testConnection($apiKey, $model);
        $message = $result['message'];
        if ($result['ok']) {
            // Se guarda lo probado para que el aviso «Sin API de Gemini» coincida con la prueba.
            $this->settings->updateGemini($fromForm ? $apiKey : null, $model);
            if ($fromForm) {
                $message .= ' La API key se ha guardado cifrada.';
            } elseif ($formModel !== null && trim($formModel) !== '') {
                $message .= ' Modelo guardado.';
            }
        }

        return ['ok' => (bool) $result['ok'], 'message' => $message];
    }

    /** @return array{ok: bool, message: string} */
    public function testMail(string $to, array $mailOverrides = []): array
    {
        app(PlatformMailConfigurator::class)->apply(array_intersect_key($mailOverrides, array_flip(self::MAIL_KEYS)));

        try {
            Mail::raw(
                'Correo de prueba enviado desde el panel de superadmin de Webnu. Si lo recibes, la configuración SMTP es correcta.',
                fn ($message) => $message->to($to)->subject('Prueba de correo — Webnu')
            );
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'message' => 'No se pudo enviar el correo de prueba: ' . $e->getMessage()];
        }

        return ['ok' => true, 'message' => 'Correo de prueba enviado a ' . $to . '.'];
    }

    /** @return array{ok: bool, message: string} */
    public function testStripe(?string $formKey, ?string $formSecret): array
    {
        $secret = ($formSecret !== null && trim($formSecret) !== '') ? trim($formSecret) : PlatformSetting::stripeSecret();
        if ($formKey !== null && trim($formKey) !== '') {
            config(['services.stripe.key' => trim($formKey)]);
        }
        if ($secret) {
            config(['services.stripe.secret' => $secret]);
        } else {
            app(PlatformStripeConfigurator::class)->apply();
        }

        $result = app(StripeConnectionTester::class)->test($secret);

        return ['ok' => (bool) $result['ok'], 'message' => (string) $result['message']];
    }

    /** @return array<string, array{label: string, recommended_size: string, accept: string}> */
    public static function brandAssetKeys(): array
    {
        return [
            'logo' => ['label' => 'Logotipo (texto + isotipo)', 'recommended_size' => 'PNG/SVG, máx 1 MB. Ideal 400×120 px.', 'accept' => 'image/png,image/jpeg,image/svg+xml,image/webp'],
            'isotipo' => ['label' => 'Isotipo (solo símbolo)', 'recommended_size' => 'PNG/SVG cuadrado, máx 1 MB. Ideal 512×512 px.', 'accept' => 'image/png,image/jpeg,image/svg+xml,image/webp'],
            'favicon' => ['label' => 'Favicon', 'recommended_size' => 'PNG 32×32 o 64×64. Máx 256 KB.', 'accept' => 'image/png,image/x-icon,image/svg+xml'],
            'og' => ['label' => 'Open Graph (compartir en redes)', 'recommended_size' => 'PNG/JPG 1200×630. Máx 1 MB.', 'accept' => 'image/png,image/jpeg,image/webp'],
        ];
    }

    public function storeBrandAsset(string $key, UploadedFile $file): void
    {
        abort_unless(array_key_exists($key, self::brandAssetKeys()), 404);

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'png';
        $targetDir = public_path('img/brand');
        if (! is_dir($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }
        foreach (File::glob($targetDir . DIRECTORY_SEPARATOR . $key . '.*') as $existing) {
            @unlink($existing);
        }
        $filename = $key . '.' . $extension;
        $file->move($targetDir, $filename);
        PlatformSetting::setValue('brand_' . $key . '_path', 'img/brand/' . $filename . '?v=' . substr((string) Str::uuid(), 0, 8));
    }

    public function deleteBrandAsset(string $key): void
    {
        abort_unless(array_key_exists($key, self::brandAssetKeys()), 404);

        $targetDir = public_path('img/brand');
        if (is_dir($targetDir)) {
            foreach (File::glob($targetDir . DIRECTORY_SEPARATOR . $key . '.*') as $existing) {
                @unlink($existing);
            }
        }
        PlatformSetting::setValue('brand_' . $key . '_path', null);
    }
}
