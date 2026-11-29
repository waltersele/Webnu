<?php

namespace App\Services\Platform;

use App\PlatformSetting;

class PlatformSettingsService
{
    public function geminiApiKey(): ?string
    {
        return PlatformSetting::geminiApiKey();
    }

    public function geminiModel(): string
    {
        return PlatformSetting::geminiModel();
    }

    public function hasGeminiApiKey(): bool
    {
        return PlatformSetting::hasGeminiApiKey();
    }

    public function geminiApiKeyHint(): ?string
    {
        return PlatformSetting::geminiApiKeyHint();
    }

    public function updateGemini(?string $apiKey, ?string $model): void
    {
        if ($apiKey !== null && $apiKey !== '') {
            PlatformSetting::setValue('gemini_api_key', trim($apiKey));
        }

        if ($model !== null && $model !== '') {
            PlatformSetting::setValue('gemini_model', PlatformSetting::resolveGeminiModel(trim($model)));
        }
    }

    public function clearGeminiApiKey(): void
    {
        PlatformSetting::where('key', 'gemini_api_key')->delete();
    }

    public function mailSettingsForForm(): array
    {
        return [
            'mail_mailer' => PlatformSetting::mailMailer(),
            'mail_host' => PlatformSetting::mailHost(),
            'mail_port' => PlatformSetting::mailPort(),
            'mail_username' => PlatformSetting::mailUsername(),
            'mail_encryption' => PlatformSetting::mailEncryption(),
            'mail_from_address' => PlatformSetting::mailFromAddress(),
            'mail_from_name' => PlatformSetting::mailFromName(),
            'mail_password_configured' => PlatformSetting::hasMailPassword(),
            'mail_password_hint' => PlatformSetting::mailPasswordHint(),
        ];
    }

    public function contactSettingsForForm(): array
    {
        return [
            'contact_leads_email' => PlatformSetting::contactLeadsEmail(),
            'contact_suggestions_email' => PlatformSetting::contactSuggestionsEmail(),
            'contact_public_email' => PlatformSetting::contactPublicEmail(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMail(array $data): void
    {
        $simpleFields = [
            'mail_mailer',
            'mail_host',
            'mail_port',
            'mail_username',
            'mail_encryption',
            'mail_from_address',
            'mail_from_name',
        ];

        foreach ($simpleFields as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];
            PlatformSetting::setValue($field, $value === null || $value === '' ? null : trim((string) $value));
        }

        if (! empty($data['mail_password'])) {
            PlatformSetting::setValue('mail_password', trim((string) $data['mail_password']));
        }
    }

    public function clearMailPassword(): void
    {
        PlatformSetting::where('key', 'mail_password')->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateContact(array $data): void
    {
        foreach (['contact_leads_email', 'contact_suggestions_email', 'contact_public_email'] as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            PlatformSetting::setValue($field, trim((string) $data[$field]));
        }
    }

    public function salesSettingsForForm(): array
    {
        return [
            'sales_handoff_plan_key' => PlatformSetting::salesHandoffPlanKey(),
            'sales_handoff_trial_days' => PlatformSetting::salesHandoffTrialDays(),
            'sales_demo_max_photo_products' => PlatformSetting::salesDemoMaxPhotoProducts(),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function availablePlanKeys(): array
    {
        return array_keys(config('plans.tiers', []));
    }

    /**
     * Planes válidos para cierre comercial (sin plan gratuito).
     *
     * @return array<int, string>
     */
    public function handoffPlanKeys(): array
    {
        return array_values(array_filter($this->availablePlanKeys(), function ($key) {
            return $key !== 'free';
        }));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function integrationsSettingsForForm(): array
    {
        return [
            'stripe_key' => PlatformSetting::stripeKey() ?? '',
            'stripe_secret_configured' => PlatformSetting::hasStripeSecret(),
            'stripe_secret_hint' => PlatformSetting::stripeSecretHint(),
            'stripe_webhook_configured' => PlatformSetting::stripeWebhookSecret() !== null,
            'stripe_webhook_hint' => PlatformSetting::stripeWebhookHint(),
            'google_client_id' => PlatformSetting::googleClientId() ?? '',
            'google_oauth_configured' => PlatformSetting::hasGoogleOAuth(),
            'google_client_secret_configured' => PlatformSetting::googleClientSecret() !== null,
            'google_client_secret_hint' => PlatformSetting::googleClientSecretHint(),
            'google_redirect_uri' => PlatformSetting::getValue('google_redirect_uri') ?? '',
            'google_redirect_uri_effective' => PlatformSetting::googleRedirectUri(),
            'google_redirect_uri_default' => rtrim((string) config('app.url'), '/') . '/auth/google/callback',
            'pre_alta_ingest_configured' => PlatformSetting::hasPreAltaIngestKey(),
            'pre_alta_ingest_hint' => PlatformSetting::preAltaIngestKeyHint(),
            'content_connector_configured' => PlatformSetting::hasContentConnectorSecret(),
            'content_connector_hint' => PlatformSetting::contentConnectorSecretHint(),
            'content_connector_health_url' => rtrim((string) config('app.url'), '/') . '/api/content-connector/health',
            'tvpik_api_url' => PlatformSetting::tvpikApiUrl() ?? '',
            'tvpik_web_url' => PlatformSetting::tvpikWebUrl(),
            'tvpik_app_key_configured' => PlatformSetting::tvpikAppKey() !== null,
            'tvpik_app_key_hint' => PlatformSetting::tvpikAppKeyHint(),
            'tvpik_stub_screens' => PlatformSetting::tvpikStubScreens(),
            'digital_signage_app_key_configured' => PlatformSetting::digitalSignageAppKey() !== null,
            'digital_signage_app_key_hint' => PlatformSetting::digitalSignageAppKeyHint(),
            'digital_signage_only_enabled' => PlatformSetting::digitalSignageOnlyEnabled(),
            'marketing_sending_enabled' => PlatformSetting::marketingSendingEnabled(),
            'marketing_from' => PlatformSetting::marketingFrom(),
            'resend_api_key_configured' => PlatformSetting::resendApiKey() !== null,
            'resend_api_key_hint' => PlatformSetting::secretHint(PlatformSetting::resendApiKey()),
            'resend_webhook_secret_configured' => PlatformSetting::resendWebhookSecret() !== null,
            'resend_webhook_secret_hint' => PlatformSetting::secretHint(PlatformSetting::resendWebhookSecret()),
            'resend_webhook_url' => rtrim((string) config('app.url'), '/') . '/api/v1/marketing/resend/webhook',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateIntegrations(array $data): void
    {
        if (array_key_exists('stripe_key', $data)) {
            $key = trim((string) $data['stripe_key']);
            PlatformSetting::setValue('stripe_key', $key === '' ? null : $key);
        }

        if (! empty($data['stripe_secret'])) {
            PlatformSetting::setValue('stripe_secret', trim((string) $data['stripe_secret']));
        }

        if ($data['clear_stripe_secret'] ?? false) {
            PlatformSetting::where('key', 'stripe_secret')->delete();
        }

        if (! empty($data['stripe_webhook_secret'])) {
            PlatformSetting::setValue('stripe_webhook_secret', trim((string) $data['stripe_webhook_secret']));
        }

        if ($data['clear_stripe_webhook_secret'] ?? false) {
            PlatformSetting::where('key', 'stripe_webhook_secret')->delete();
        }

        if (array_key_exists('google_client_id', $data)) {
            $id = trim((string) $data['google_client_id']);
            PlatformSetting::setValue('google_client_id', $id === '' ? null : $id);
        }

        if (! empty($data['google_client_secret'])) {
            PlatformSetting::setValue('google_client_secret', trim((string) $data['google_client_secret']));
        }

        if ($data['clear_google_client_secret'] ?? false) {
            PlatformSetting::where('key', 'google_client_secret')->delete();
        }

        if (array_key_exists('google_redirect_uri', $data)) {
            $uri = trim((string) $data['google_redirect_uri']);
            PlatformSetting::setValue('google_redirect_uri', $uri === '' ? null : rtrim($uri, '/'));
        }

        if (! empty($data['pre_alta_ingest_key'])) {
            PlatformSetting::setValue('pre_alta_ingest_key', trim((string) $data['pre_alta_ingest_key']));
        }

        if ($data['clear_pre_alta_ingest_key'] ?? false) {
            PlatformSetting::where('key', 'pre_alta_ingest_key')->delete();
        }

        if (! empty($data['content_connector_secret'])) {
            PlatformSetting::setValue('content_connector_secret', trim((string) $data['content_connector_secret']));
        }

        if ($data['clear_content_connector_secret'] ?? false) {
            PlatformSetting::where('key', 'content_connector_secret')->delete();
        }

        if (array_key_exists('tvpik_api_url', $data)) {
            $url = trim((string) $data['tvpik_api_url']);
            PlatformSetting::setValue('tvpik_api_url', $url === '' ? null : rtrim($url, '/'));
        }

        if (array_key_exists('tvpik_web_url', $data)) {
            $url = trim((string) $data['tvpik_web_url']);
            PlatformSetting::setValue('tvpik_web_url', $url === '' ? null : rtrim($url, '/'));
        }

        if (! empty($data['tvpik_app_key'])) {
            PlatformSetting::setValue('tvpik_app_key', trim((string) $data['tvpik_app_key']));
        }

        if ($data['clear_tvpik_app_key'] ?? false) {
            PlatformSetting::where('key', 'tvpik_app_key')->delete();
        }

        PlatformSetting::setValue(
            'tvpik_stub_screens',
            ! empty($data['tvpik_stub_screens']) ? '1' : '0'
        );

        if (! empty($data['digital_signage_app_key'])) {
            PlatformSetting::setValue('digital_signage_app_key', trim((string) $data['digital_signage_app_key']));
        }

        if ($data['clear_digital_signage_app_key'] ?? false) {
            PlatformSetting::where('key', 'digital_signage_app_key')->delete();
        }

        PlatformSetting::setValue(
            'digital_signage_only_enabled',
            ! empty($data['digital_signage_only_enabled']) ? '1' : '0'
        );

        if (! empty($data['resend_api_key'])) {
            PlatformSetting::setValue('resend_api_key', trim((string) $data['resend_api_key']));
        }

        if ($data['clear_resend_api_key'] ?? false) {
            PlatformSetting::where('key', 'resend_api_key')->delete();
        }

        if (! empty($data['resend_webhook_secret'])) {
            PlatformSetting::setValue('resend_webhook_secret', trim((string) $data['resend_webhook_secret']));
        }

        if ($data['clear_resend_webhook_secret'] ?? false) {
            PlatformSetting::where('key', 'resend_webhook_secret')->delete();
        }

        if (array_key_exists('marketing_from', $data)) {
            $from = trim((string) $data['marketing_from']);
            PlatformSetting::setValue('marketing_from', $from === '' ? null : $from);
        }

        PlatformSetting::setValue(
            'marketing_sending_enabled',
            ! empty($data['marketing_sending_enabled']) ? '1' : '0'
        );
    }

    public function updateSales(array $data): void
    {
        if (array_key_exists('sales_handoff_plan_key', $data)) {
            $key = trim((string) $data['sales_handoff_plan_key']);
            if (in_array($key, $this->availablePlanKeys(), true)) {
                PlatformSetting::setValue('sales_handoff_plan_key', $key);
            }
        }

        if (array_key_exists('sales_handoff_trial_days', $data)) {
            PlatformSetting::setValue('sales_handoff_trial_days', (string) max(1, (int) $data['sales_handoff_trial_days']));
        }

        if (array_key_exists('sales_demo_max_photo_products', $data)) {
            PlatformSetting::setValue('sales_demo_max_photo_products', (string) max(1, (int) $data['sales_demo_max_photo_products']));
        }
    }
}
