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

    public function test_la_version_espanola_sigue_en_espanol(): void
    {
        $this->get('/asistente-ia')->assertOk()
            ->assertSee('<html class="scroll-smooth" lang="es">', false)
            ->assertSee('IA para tu restaurante')
            ->assertSee('<link rel="canonical" href="' . url('/asistente-ia') . '"/>', false);
    }

    public function test_la_portada_enlaza_al_asistente(): void
    {
        $this->get('/?lang=es')->assertOk()->assertSee(route('ai-assistant.show'));
        $this->get('/?lang=en')->assertOk()->assertSee(route('ai-assistant.show.en'));
    }

    public function test_el_sitemap_incluye_la_pagina(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('/asistente-ia')->assertSee('/en/ai-assistant');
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
}
