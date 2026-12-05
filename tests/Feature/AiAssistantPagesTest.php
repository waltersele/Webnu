<?php

namespace Tests\Feature;

use App\Company;
use App\Http\Controllers\AiAssistantController;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiAssistantPagesTest extends TestCase
{
    use RefreshDatabase;

    private function owner(bool $paid): User
    {
        $u = User::factory()->create(['trial_ends_at' => $paid ? now()->addDays(5) : null, 'onboarding_completed_at' => now()]);
        Company::create(['name' => 'Bar IA', 'slug' => 'bar-ia-' . $u->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $u->id]);

        return $u;
    }

    public function test_pagina_publica_con_pasos_y_url_del_mcp(): void
    {
        $this->get('/asistente-ia')
            ->assertOk()
            ->assertSee(AiAssistantController::mcpUrl())
            ->assertSee('Claude')->assertSee('ChatGPT')->assertSee('Gemini')
            ->assertSee('Estados Unidos')
            ->assertSee('Pro o Plus', false);
    }

    public function test_version_en_ingles_con_hreflang_y_datos_estructurados(): void
    {
        $res = $this->get('/en/ai-assistant')->assertOk();
        $res->assertSee('<html class="scroll-smooth" lang="en">', false)
            ->assertSee('AI for your restaurant menu', false)
            ->assertSee('<link rel="canonical" href="' . url('/en/ai-assistant') . '"/>', false)
            ->assertSee('hreflang="es" href="' . url('/asistente-ia') . '"', false)
            ->assertSee('hreflang="en" href="' . url('/en/ai-assistant') . '"', false)
            ->assertSee('hreflang="x-default" href="' . url('/asistente-ia') . '"', false)
            ->assertSee(AiAssistantController::mcpUrl());

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $res->getContent(), $m);
        $types = collect(json_decode($m[1], true)['@graph'])->pluck('@type')->all();
        $this->assertSame(['WebPage', 'BreadcrumbList', 'HowTo', 'FAQPage'], $types);
    }

    public function test_los_seis_idiomas_con_su_canonical_y_todos_los_hreflang(): void
    {
        $titles = ['es' => 'IA para tu restaurante', 'en' => 'AI for your restaurant menu', 'fr' => 'IA pour votre restaurant', 'de' => 'KI für dein Restaurant', 'it' => 'IA per il tuo ristorante', 'ca' => 'IA per al teu restaurant'];

        foreach (AiAssistantController::LOCALE_PATHS as $locale => $path) {
            $res = $this->get($path)->assertOk();
            $res->assertSee('<html class="scroll-smooth" lang="' . $locale . '">', false)
                ->assertSee($titles[$locale], false)
                ->assertSee('<link rel="canonical" href="' . url($path) . '"/>', false)
                ->assertSee('hreflang="x-default" href="' . url('/asistente-ia') . '"', false);
            foreach (AiAssistantController::LOCALE_PATHS as $other => $otherPath) {
                $res->assertSee('hreflang="' . $other . '" href="' . url($otherPath) . '"', false);
            }
        }
    }

    public function test_ninguna_traduccion_le_falta_una_clave(): void
    {
        $flatten = function (array $a, string $prefix = '') use (&$flatten): array {
            $keys = [];
            foreach ($a as $k => $v) {
                $keys[] = $prefix . $k;
                if (is_array($v) && ! array_is_list($v)) {
                    $keys = array_merge($keys, $flatten($v, $prefix . $k . '.'));
                }
            }

            return $keys;
        };
        $base = $flatten(require lang_path('es/ai_assistant.php'));
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $keys = $flatten(require lang_path($locale . '/ai_assistant.php'));
            $this->assertSame([], array_values(array_diff($base, $keys)), "Faltan claves en $locale");
        }
    }

    public function test_la_version_espanola_sigue_en_espanol(): void
    {
        $this->get('/asistente-ia')->assertOk()
            ->assertSee('<html class="scroll-smooth" lang="es">', false)
            ->assertSee('IA para tu restaurante')
            ->assertSee('<link rel="canonical" href="' . url('/asistente-ia') . '"/>', false);
    }

    public function test_la_portada_enlaza_al_asistente(): void
    {
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $this->withHeader('Accept-Language', 'es-ES')->get(\App\Support\LandingLocale::homeUrl($locale))->assertOk()->assertSee(url(AiAssistantController::LOCALE_PATHS[$locale]));
        }
    }

    public function test_la_portada_deja_probar_el_asistente_justo_despues_del_hero(): void
    {
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $html = $this->withHeader('Accept-Language', 'es-ES')
                ->get(\App\Support\LandingLocale::homeUrl($locale))
                ->assertOk()
                ->assertSee('href="#asistente-ia"', false)
                ->assertSeeText(__('landing.ai.hero_notice', [], $locale))
                ->assertSee(__('landing.ai.title', [], $locale))
                ->assertSee('data-wn-ai-accept', false)
                ->getContent();

            foreach (__('ai_assistant.demo.steps', [], $locale) as $step) {
                $this->assertStringContainsString(e($step['ask']), $html, "Falta una petición en $locale");
            }

            // Orden: hero → asistente → demos de carta.
            $hero = strpos($html, 'id="inicio"');
            $ai = strpos($html, 'id="asistente-ia"');
            $demos = strpos($html, 'id="demos-carta"');
            $this->assertTrue($hero < $ai && $ai < $demos, "El asistente no va tras el hero en $locale");
            $this->assertSame(1, substr_count($html, 'id="asistente-ia"'), "Sección duplicada en $locale");
        }
    }

    public function test_los_textos_nuevos_de_la_portada_estan_en_los_seis_idiomas(): void
    {
        $base = array_keys((require lang_path('es/landing.php'))['ai']);
        foreach (array_keys(AiAssistantController::LOCALE_PATHS) as $locale) {
            $keys = array_keys((require lang_path($locale . '/landing.php'))['ai']);
            $this->assertSame([], array_values(array_diff($base, $keys)), "Faltan textos en $locale");
        }
    }

    public function test_el_sitemap_incluye_la_pagina(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('/asistente-ia')->assertSee('/en/ai-assistant')->assertSee('/de/ki-assistent')->assertSee('/ca/assistent-ia');
    }

    public function test_panel_con_plan_de_pago(): void
    {
        $this->actingAs($this->owner(true))->get(route('admin.ai-assistant'))
            ->assertOk()->assertSee('Listo para conectar')->assertSee(AiAssistantController::mcpUrl())
            ->assertSee('Añadir conector personalizado', false);
    }

    public function test_panel_en_gratis_invita_a_mejorar(): void
    {
        $this->actingAs($this->owner(false))->get(route('admin.ai-assistant'))
            ->assertOk()->assertSee('Disponible en Pro y Plus')->assertSee(route('admin.billing'));
    }

    public function test_aviso_en_el_inicio_y_se_puede_cerrar(): void
    {
        $user = $this->owner(true);
        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk()->assertSee('data-wn-ai-banner', false);

        $res = $this->actingAs($user)->from(route('admin.dashboard'))->post(route('admin.ai-assistant.dismiss'));
        $res->assertRedirect(route('admin.dashboard'))->assertCookie(AiAssistantController::BANNER_COOKIE);

        $this->actingAs($user)->withCookie(AiAssistantController::BANNER_COOKIE, '1')
            ->get(route('admin.dashboard'))->assertOk()->assertDontSee('data-wn-ai-banner', false);
    }

    public function test_la_pagina_publica_explica_que_se_acepta_diciendo_si_en_el_chat(): void
    {
        foreach (AiAssistantController::LOCALE_PATHS as $locale => $path) {
            $this->get(url($path))->assertOk()
                ->assertSeeText(__('ai_assistant.how.items.2.t', [], $locale))
                ->assertSeeText(__('ai_assistant.trust.items.0.t', [], $locale))
                ->assertSeeText(__('ai_assistant.faq.items.0.a', [], $locale));
        }

        $this->get('/asistente-ia')->assertOk()
            ->assertSeeText('Tú lo apruebas')->assertSeeText('activas aceptar desde el chat')
            ->assertDontSeeText('Solo borradores')
            ->assertDontSeeText('pulsas Aceptar');
    }
}
