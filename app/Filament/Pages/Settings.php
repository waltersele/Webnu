<?php

namespace App\Filament\Pages;

use App\PlatformSetting;
use App\Services\Platform\MeasurementSettingsService;
use App\Services\Platform\PlatformSettingsFormHandler;
use App\Services\Platform\PlatformSettingsService;
use App\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

/**
 * Configuración de plataforma de Webnu (antes /admin/platform/settings). Guarda con
 * PlatformSettingsFormHandler, el mismo servicio que el formulario antiguo.
 * Los secretos nunca se muestran: un campo vacío conserva el valor guardado.
 */
class Settings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = 'Webnu';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Configuración';

    protected static ?string $title = 'Configuración de Webnu';

    protected static ?string $slug = 'configuracion';

    protected string $view = 'filament.pages.settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function mount(): void
    {
        $s = app(PlatformSettingsService::class);
        $mail = $s->mailSettingsForForm();
        // El selector solo admite smtp/log/sendmail (igual que la validación); otro valor heredado se deja vacío.
        if (! in_array($mail['mail_mailer'] ?? null, ['smtp', 'log', 'sendmail'], true)) {
            $mail['mail_mailer'] = null;
        }
        $this->form->fill(array_merge(
            $mail,
            $s->contactSettingsForForm(),
            $s->integrationsSettingsForForm(),
            app(MeasurementSettingsService::class)->settingsForForm(),
            ['gemini_model' => $s->geminiModel()],
        ));
    }

    private static function secretHint(?bool $configured, ?string $hint = null): string
    {
        return $configured ? 'Guardado' . ($hint ? ' (' . $hint . ')' : '') . '. Déjalo vacío para conservarlo.' : 'Sin configurar.';
    }

    public function form(Schema $schema): Schema
    {
        $s = app(PlatformSettingsService::class);
        $i = $s->integrationsSettingsForForm();
        $m = $s->mailSettingsForForm();

        $brand = [];
        foreach (PlatformSettingsFormHandler::brandAssetKeys() as $key => $meta) {
            $brand[] = FileUpload::make("brand_upload.$key")->label($meta['label'])
                ->helperText($meta['recommended_size'] . (PlatformSetting::getValue('brand_' . $key . '_path') ? ' · Personalizado.' : ' · Por defecto.'))
                ->storeFiles(false)->maxSize(1024)
                ->acceptedFileTypes(explode(',', $meta['accept']));
            $brand[] = Checkbox::make("brand_reset.$key")->label('Restablecer «' . $meta['label'] . '» al valor por defecto');
        }

        return $schema->statePath('data')->components([
            Tabs::make('Configuración')->tabs([
                Tab::make('Contacto y correo')->schema([
                    Section::make('Emails de contacto')->columns(3)->schema([
                        TextInput::make('contact_leads_email')->label('Leads')->email()->required(),
                        TextInput::make('contact_suggestions_email')->label('Sugerencias')->email()->required(),
                        TextInput::make('contact_public_email')->label('Público (web)')->email()->required(),
                    ]),
                    Section::make('Envío de correo (SMTP)')->columns(2)->schema([
                        Select::make('mail_mailer')->label('Transporte')->options(['smtp' => 'SMTP', 'log' => 'Log (no envía)', 'sendmail' => 'sendmail']),
                        TextInput::make('mail_host')->label('Servidor'),
                        TextInput::make('mail_port')->label('Puerto')->numeric(),
                        Select::make('mail_encryption')->label('Cifrado')->options(['tls' => 'TLS', 'ssl' => 'SSL'])->placeholder('Ninguno'),
                        TextInput::make('mail_username')->label('Usuario'),
                        TextInput::make('mail_password')->label('Contraseña')->password()->revealable(false)
                            ->helperText(self::secretHint($m['mail_password_configured'] ?? false, $m['mail_password_hint'] ?? null)),
                        Checkbox::make('clear_mail_password')->label('Borrar la contraseña guardada'),
                        TextInput::make('mail_from_address')->label('Remitente (email)')->email(),
                        TextInput::make('mail_from_name')->label('Remitente (nombre)'),
                    ]),
                ]),
                Tab::make('IA (Gemini)')->schema([
                    TextInput::make('gemini_api_key')->label('API key')->password()->revealable(false)
                        ->helperText($s->hasGeminiApiKey()
                            ? 'API configurada' . ($s->geminiApiKeyHint() ? ' (' . $s->geminiApiKeyHint() . ')' : '') . '. Déjalo vacío para conservarla.'
                            : 'Sin API key guardada: el escaneo IA de cartas no funcionará.'),
                    Select::make('gemini_model')->label('Modelo')->options(config('menu_scan.recommended_models', [])),
                    Checkbox::make('clear_gemini_key')->label('Borrar la API key guardada'),
                ]),
                Tab::make('Stripe')->columns(2)->schema([
                    TextInput::make('stripe_key')->label('Clave pública (pk_…)'),
                    TextInput::make('stripe_secret')->label('Clave secreta (sk_…)')->password()->revealable(false)
                        ->helperText(self::secretHint($i['stripe_secret_configured'] ?? false, $i['stripe_secret_hint'] ?? null)),
                    TextInput::make('stripe_webhook_secret')->label('Secreto del webhook (whsec_…)')->password()->revealable(false)
                        ->helperText(self::secretHint($i['stripe_webhook_configured'] ?? false, $i['stripe_webhook_hint'] ?? null)),
                    Checkbox::make('clear_stripe_secret')->label('Borrar la clave secreta'),
                    Checkbox::make('clear_stripe_webhook_secret')->label('Borrar el secreto del webhook'),
                ]),
                Tab::make('Google')->columns(2)->schema([
                    TextInput::make('google_client_id')->label('Client ID'),
                    TextInput::make('google_client_secret')->label('Client secret')->password()->revealable(false)
                        ->helperText(self::secretHint($i['google_client_secret_configured'] ?? false, $i['google_client_secret_hint'] ?? null)),
                    TextInput::make('google_redirect_uri')->label('Redirect URI')->url()
                        ->helperText('Por defecto: ' . ($i['google_redirect_uri_default'] ?? '—')),
                    Checkbox::make('clear_google_client_secret')->label('Borrar el client secret'),
                ]),
                Tab::make('Integraciones')->columns(2)->schema([
                    TextInput::make('tvpik_api_url')->label('TVPik · URL de la API')->url(),
                    TextInput::make('tvpik_web_url')->label('TVPik · URL web')->url(),
                    TextInput::make('tvpik_app_key')->label('TVPik · App key')->password()->revealable(false)
                        ->helperText(self::secretHint($i['tvpik_app_key_configured'] ?? false, $i['tvpik_app_key_hint'] ?? null)),
                    Checkbox::make('clear_tvpik_app_key')->label('Borrar la app key de TVPik'),
                    Toggle::make('tvpik_stub_screens')->label('TVPik en modo simulado (stub)'),
                    TextInput::make('digital_signage_app_key')->label('Cartelería · App key')->password()->revealable(false)
                        ->helperText(self::secretHint($i['digital_signage_app_key_configured'] ?? false, $i['digital_signage_app_key_hint'] ?? null)),
                    Checkbox::make('clear_digital_signage_app_key')->label('Borrar la app key de cartelería'),
                    Toggle::make('digital_signage_only_enabled')->label('Cartelería: solo negocios publicados'),
                    TextInput::make('pre_alta_ingest_key')->label('Pre-alta · clave de ingesta')->password()->revealable(false)
                        ->helperText(self::secretHint($i['pre_alta_ingest_configured'] ?? false, $i['pre_alta_ingest_hint'] ?? null)),
                    Checkbox::make('clear_pre_alta_ingest_key')->label('Borrar la clave de pre-alta'),
                    TextInput::make('content_connector_secret')->label('Content connector · secreto')->password()->revealable(false)
                        ->helperText(self::secretHint($i['content_connector_configured'] ?? false, $i['content_connector_hint'] ?? null)),
                    Checkbox::make('clear_content_connector_secret')->label('Borrar el secreto del connector'),
                ]),
                Tab::make('Marketing (Resend)')->columns(2)->schema([
                    Toggle::make('marketing_sending_enabled')->label('Enviar correos de marketing por Resend')
                        ->helperText('Apagado: las secuencias y campañas solo se registran, no sale ningún correo. Solo se escribe a quien ha aceptado recibir comunicaciones.')
                        ->columnSpanFull(),
                    TextInput::make('marketing_from')->label('Remitente')->placeholder(\App\PlatformSetting::MARKETING_FROM_DEFAULT)
                        ->helperText('Dominio verificado en Resend.'),
                    TextInput::make('resend_api_key')->label('Resend · API key (re_…)')->password()->revealable(false)
                        ->helperText(self::secretHint($i['resend_api_key_configured'] ?? false, $i['resend_api_key_hint'] ?? null)),
                    Checkbox::make('clear_resend_api_key')->label('Borrar la API key de Resend'),
                    TextInput::make('resend_webhook_secret')->label('Resend · secreto del webhook (whsec_…)')->password()->revealable(false)
                        ->helperText(self::secretHint($i['resend_webhook_secret_configured'] ?? false, $i['resend_webhook_secret_hint'] ?? null)
                            . ' · URL del webhook en Resend: ' . ($i['resend_webhook_url'] ?? '—')),
                    Checkbox::make('clear_resend_webhook_secret')->label('Borrar el secreto del webhook'),
                ]),
                Tab::make('Medición y cookies')->columns(2)->schema([
                    Toggle::make('measurement_enabled')->label('Medición activa'),
                    Toggle::make('cookie_banner_enabled')->label('Banner de cookies'),
                    Toggle::make('load_google_before_consent')->label('Cargar Google antes del consentimiento'),
                    TextInput::make('google_site_verification')->label('Google site verification')->maxLength(128),
                    TextInput::make('gtag_measurement_id')->label('GA4 (G-…)')->maxLength(32),
                    TextInput::make('gtm_container_id')->label('GTM (GTM-…)')->maxLength(32),
                    TextInput::make('clarity_project_id')->label('Microsoft Clarity')->maxLength(64),
                    TextInput::make('meta_pixel_id')->label('Meta Pixel')->maxLength(64),
                    TextInput::make('linkedin_partner_id')->label('LinkedIn Insight')->maxLength(64),
                    TextInput::make('plausible_domain')->label('Plausible · dominio')->maxLength(255),
                    TextInput::make('plausible_upstream_url')->label('Plausible · URL upstream')->url(),
                ]),
                Tab::make('Marca')->columns(2)->schema($brand),
            ])->persistTabInQueryString(),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $input = array_merge($state, ['measurement_section' => true]);

        validator($input, PlatformSettingsFormHandler::rules())->validate();
        $handler = app(PlatformSettingsFormHandler::class);
        $handler->save($input);

        foreach (PlatformSettingsFormHandler::brandAssetKeys() as $key => $meta) {
            if (! empty($state['brand_reset'][$key])) {
                $handler->deleteBrandAsset($key);

                continue;
            }
            $file = $state['brand_upload'][$key] ?? null;
            if (is_array($file)) {
                $file = array_values($file)[0] ?? null;
            }
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $handler->storeBrandAsset($key, $file);
            }
        }

        Notification::make()->title('Configuración de plataforma guardada.')->success()->send();
        $this->mount();
    }

    protected function getHeaderActions(): array
    {
        $handler = fn () => app(PlatformSettingsFormHandler::class);
        $notify = fn (array $r) => Notification::make()->title($r['message'])->{$r['ok'] ? 'success' : 'danger'}()->send();

        return [
            Action::make('testMail')->label('Probar correo')->icon('heroicon-o-envelope')->color('gray')
                ->schema([TextInput::make('test_email')->label('Enviar prueba a')->email()->required()->default(auth()->user()?->email)])
                ->action(fn (array $data) => $notify($handler()->testMail($data['test_email'],
                    array_intersect_key($this->data ?? [], array_flip(PlatformSettingsFormHandler::MAIL_KEYS))))),
            Action::make('testGemini')->label('Probar Gemini')->icon('heroicon-o-sparkles')->color('gray')
                ->action(fn () => $notify($handler()->testGemini($this->data['gemini_api_key'] ?? null, $this->data['gemini_model'] ?? null))),
            Action::make('testStripe')->label('Probar Stripe')->icon('heroicon-o-credit-card')->color('gray')
                ->action(fn () => $notify($handler()->testStripe($this->data['stripe_key'] ?? null, $this->data['stripe_secret'] ?? null))),
        ];
    }
}
