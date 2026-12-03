<?php

namespace Tests\Feature;

use App\Http\Controllers\AiAssistantController;
use App\Services\CartaExpress\HumanCheck;
use App\Support\LandingLocale;
use Colorful\Saas\Modules\Analytics\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Lista de espera de TVPik: «Avísame cuando esté» guarda el email como lead `waitlist`.
 */
class TvpikWaitlistTest extends TestCase
{
    use RefreshDatabase;

    private function captcha(bool $passes): void
    {
        $this->app->instance(HumanCheck::class, new class($passes) extends HumanCheck
        {
            public function __construct(private bool $ok) {}

            public function enabled(): bool
            {
                return true;
            }

            public function siteKey(): ?string
            {
                return 'site-key-de-prueba';
            }

            public function passes(Request $request): bool
            {
                return $this->ok;
            }
        });
    }

    public function test_guarda_el_email_como_lead_de_lista_de_espera(): void
    {
        $this->captcha(true);

        $this->postJson(route('tvpik.waitlist'), ['email' => '  Bar@Ejemplo.com ', 'locale' => 'de'])
            ->assertOk()
            ->assertJson(['message' => __('landing.tvpik.waitlist_ok', [], 'de')]);

        $lead = Lead::query()->sole();
        $this->assertSame('waitlist', $lead->form);
        $this->assertSame('bar@ejemplo.com', $lead->email);
        $this->assertSame('TVPik', $lead->message);
        $this->assertStringEndsWith('/de#tvpik', (string) $lead->landing);
    }

    public function test_el_mismo_email_no_se_duplica(): void
    {
        $this->postJson(route('tvpik.waitlist'), ['email' => 'bar@ejemplo.com'])->assertOk();
        $this->postJson(route('tvpik.waitlist'), ['email' => 'BAR@ejemplo.com'])->assertOk();

        $this->assertSame(1, Lead::query()->count());
    }

    public function test_rechaza_un_email_invalido_con_mensaje_traducido(): void
    {
        $this->postJson(route('tvpik.waitlist'), ['email' => 'no-es-un-email', 'locale' => 'fr'])
            ->assertStatus(422)
            ->assertJson(['message' => __('landing.tvpik.waitlist_invalid', [], 'fr')]);

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_sin_captcha_valido_no_guarda(): void
    {
        $this->captcha(false);

        $this->postJson(route('tvpik.waitlist'), ['email' => 'bar@ejemplo.com'])
            ->assertStatus(422)
            ->assertJson(['message' => __('landing.tvpik.waitlist_captcha', [], 'es')]);

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_campo_trampa_relleno_no_guarda_nada(): void
    {
        $this->postJson(route('tvpik.waitlist'), ['email' => 'bot@spam.com', 'company_website' => 'http://spam.example'])
            ->assertOk();

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_sin_javascript_vuelve_a_la_seccion_con_el_aviso(): void
    {
        $this->post(route('tvpik.waitlist'), ['email' => 'bar@ejemplo.com', 'locale' => 'it'])
            ->assertRedirect(LandingLocale::homeUrl('it') . '#tvpik')
            ->assertSessionHas('tvpik-waitlist', ['state' => 'ok', 'message' => __('landing.tvpik.waitlist_ok', [], 'it')]);

        $this->assertSame(1, Lead::query()->count());
    }

    public function test_la_portada_muestra_el_formulario_en_los_seis_idiomas(): void
    {
        $this->captcha(true);

        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $html = $this->get(LandingLocale::homeUrl($locale))->assertOk()->getContent();
            $start = strpos($html, 'id="tvpik"');
            $section = substr($html, $start, strpos($html, '</section>', $start) - $start);

            $this->assertStringContainsString('action="' . route('tvpik.waitlist') . '"', $section, "Sin formulario en $locale");
            $this->assertStringContainsString('name="company_website"', $section, "Sin campo trampa en $locale");
            $this->assertStringContainsString('data-sitekey="site-key-de-prueba"', $section, "Sin captcha en $locale");
            $this->assertStringContainsString('data-wn-analytics-cta="tvpik_waitlist"', $section);
            $this->assertStringContainsString(e(__('landing.tvpik.waitlist_submit', [], $locale)), $section, "Botón sin traducir en $locale");
            $this->assertStringContainsString('href="' . route('legal.privacy') . '"', $section, "Sin enlace a privacidad en $locale");
        }
    }
}
