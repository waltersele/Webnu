<?php

namespace Tests\Feature;

use App\PlatformSetting;
use Colorful\Saas\Contracts\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Las claves y configuraciones de Webnu viven en el almacén del núcleo
 * (saas_platform_settings). La tabla antigua solo se copia, nunca se borra.
 */
class SettingsCoreStoreTest extends TestCase
{
    use RefreshDatabase;

    private function legacy(string $key, string $value, bool $encrypted = false): void
    {
        DB::table('platform_settings')->insert([
            'key' => $key, 'value' => $encrypted ? Crypt::encryptString($value) : $value,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function runCopy(): void
    {
        (require database_path('migrations/2026_11_29_140000_copy_webnu_settings_to_core_store.php'))->up();
    }

    public function test_copia_al_nucleo_sin_borrar_la_tabla_antigua(): void
    {
        $this->legacy('stripe_secret', 'sk_live_antigua', true);
        $this->legacy('contact_public_email', 'hello@webnu.es');
        $this->legacy('mail_encryption', 'tls');
        $this->legacy('tvpik_stub_screens', '1');
        $this->legacy('stripe_price_pro_monthly', 'price_123');

        $this->runCopy();

        $core = app(PlatformSettings::class);
        $this->assertSame('sk_live_antigua', $core->get('stripe.secret'));
        $this->assertSame('hello@webnu.es', $core->get('contact.public_email'));
        $this->assertSame('smtp', $core->get('mail.scheme'), 'tls pasa a smtp (esquema de Laravel 13)');
        $this->assertTrue($core->getBool('tvpik.stub_screens'));
        $this->assertSame('price_123', PlatformSetting::getValue('stripe_price_pro_monthly'));

        $this->assertSame(5, DB::table('platform_settings')->count(), 'La tabla antigua queda intacta');
        $this->assertStringNotContainsString('sk_live_antigua', (string) DB::table('saas_platform_settings')->where('key', 'stripe.secret')->value('value_encrypted'));
    }

    public function test_no_pisa_lo_que_ya_esta_en_el_nucleo_y_es_idempotente(): void
    {
        app(PlatformSettings::class)->put('contact.leads_email', 'nuevo@webnu.es');
        $this->legacy('contact_leads_email', 'viejo@webnu.es');

        $this->runCopy();
        $this->runCopy();

        $this->assertSame('nuevo@webnu.es', PlatformSetting::getValue('contact_leads_email'));
        $this->assertSame(1, DB::table('saas_platform_settings')->where('key', 'contact.leads_email')->count());
    }

    public function test_login_enlaza_al_registro(): void
    {
        $this->get('/login')->assertOk()->assertSee('Crea tu carta gratis')->assertSee(route('register'), false);
    }

    public function test_rellena_claves_del_nucleo_que_existen_pero_vacias(): void
    {
        $core = app(PlatformSettings::class);
        $core->put('integrations.google_oauth.client_id', null);
        $core->put('integrations.google_oauth.client_secret', null);
        $core->put('contact.leads_email', 'nuevo@webnu.es');
        $this->legacy('google_client_id', 'id-antiguo.apps.googleusercontent.com');
        $this->legacy('google_client_secret', 'secreto-antiguo', true);
        $this->legacy('contact_leads_email', 'viejo@webnu.es');

        $this->runCopy();
        $this->assertFalse(PlatformSetting::hasGoogleOAuth(), 'La copia original se salta las filas vacías');

        $fill = fn () => (require database_path('migrations/2026_11_29_250000_fill_empty_core_settings_from_legacy.php'))->up();
        $fill();
        $fill();

        $this->assertTrue(PlatformSetting::hasGoogleOAuth());
        $this->assertSame('secreto-antiguo', PlatformSetting::googleClientSecret());
        $this->assertSame('nuevo@webnu.es', PlatformSetting::getValue('contact_leads_email'), 'No pisa valores existentes');
        $this->assertSame(1, DB::table('saas_platform_settings')->where('key', 'integrations.google_oauth.client_id')->count());
    }

    public function test_sin_ajustes_usa_el_env_aunque_la_config_este_en_cache(): void
    {
        // Con config:cache, env() devuelve null fuera de config/: el respaldo es la config.
        config([
            'services.google.client_id' => 'id-del-env.apps.googleusercontent.com',
            'services.google.client_secret' => 'secreto-del-env',
            'menu_scan.gemini.api_key' => 'AIzaDelEnv123',
        ]);

        $this->assertTrue(PlatformSetting::hasGoogleOAuth());
        $this->assertSame('id-del-env.apps.googleusercontent.com', PlatformSetting::googleClientId());
        $this->assertSame('AIzaDelEnv123', PlatformSetting::geminiApiKey());

        $this->get('/login')->assertOk()->assertSee('Continuar con Google');
    }

    public function test_ajustes_manda_sobre_el_env(): void
    {
        config(['services.google.client_id' => 'id-del-env']);
        app(PlatformSettings::class)->put('integrations.google_oauth.client_id', 'id-de-ajustes');

        $this->assertSame('id-de-ajustes', PlatformSetting::googleClientId());
    }

    public function test_sin_copiar_aun_se_lee_la_tabla_antigua(): void
    {
        $this->legacy('gemini_api_key', 'AIzaAntigua1234', true);

        $this->assertSame('AIzaAntigua1234', PlatformSetting::geminiApiKey());
    }

    public function test_borrar_una_clave_desde_webnu_no_resucita_la_antigua(): void
    {
        $this->legacy('tvpik_app_key', 'clave-antigua', true);

        PlatformSetting::setValue('tvpik_app_key', null);

        $this->assertNull(PlatformSetting::getValue('tvpik_app_key'));
        $this->assertSame(1, DB::table('platform_settings')->count());
    }

    public function test_la_marca_de_webnu_es_la_marca_del_nucleo(): void
    {
        PlatformSetting::setValue('brand_logo_path', 'img/brand/logo.png?v=abc');

        $core = app(PlatformSettings::class);
        $this->assertSame(asset('img/brand/logo.png?v=abc'), $core->get('branding.logo_url'));
        $this->assertSame(asset('img/brand/logo.png?v=abc'), PlatformSetting::brandUrl('logo'));
        $this->assertSame(public_path('img/brand/logo.png'), PlatformSetting::brandPath('logo'));
    }

    public function test_marca_antigua_relativa_sigue_funcionando(): void
    {
        $this->legacy('brand_favicon_path', 'img/brand/favicon.png?v=1');

        $this->assertSame(asset('img/brand/favicon.png?v=1'), PlatformSetting::brandUrl('favicon'));
        $this->assertSame(public_path('img/brand/favicon.png'), PlatformSetting::brandPath('favicon'));

        $this->runCopy();
        $this->assertSame(asset('img/brand/favicon.png?v=1'), app(PlatformSettings::class)->get('branding.favicon_url'));
    }
}
