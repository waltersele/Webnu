<?php

namespace Tests\Feature;

use App\Company;
use App\Services\Lifecycle\LifecycleMailer;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** TVPik está «próximamente»: el panel no lo vende como disponible ni ofrece precios, y no se anuncia por correo. */
class TvpikComingSoonPanelTest extends TestCase
{
    use RefreshDatabase;

    private function freeUser(): array
    {
        $u = User::factory()->create(['plan' => 'free', 'trial_ends_at' => now()->subDay(), 'onboarding_completed_at' => now(), 'slug' => 'cuenta-' . uniqid()]);
        $c = Company::create(['name' => 'Bar Pepe', 'slug' => 'bar-pepe-' . $u->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $u->id]);

        return [$u, $c];
    }

    public function test_la_pagina_de_pantallas_sin_plus_dice_proximamente_y_no_vende(): void
    {
        [$u, $c] = $this->freeUser();

        $this->actingAs($u)->withCookie('selected_company', (string) $c->id)
            ->get(route('admin.tvpik.index'))->assertOk()
            ->assertSee('data-wn-tvpik-soon', false)
            ->assertSeeText('Llegará primero al plan Plus')
            ->assertDontSeeText('25,90')
            ->assertSee('Pronto');
    }

    public function test_el_inicio_y_la_personalizacion_dicen_proximamente(): void
    {
        [$u, $c] = $this->freeUser();

        $this->actingAs($u)->withCookie('selected_company', (string) $c->id)
            ->get(route('admin.dashboard'))->assertOk()
            ->assertSeeText('Próximamente: tu carta en la TV del local')
            ->assertDontSeeText('Muestra tu carta en la TV con TVPik');

        $this->actingAs($u)->withCookie('selected_company', (string) $c->id)
            ->get(route('admin.sections.index'))->assertOk()
            ->assertSeeText('Estamos preparando TVPik');
    }

    public function test_no_se_envia_el_correo_de_tvpik_mientras_sea_proximamente(): void
    {
        [$u, $c] = $this->freeUser();
        $mailer = app(LifecycleMailer::class);
        $resolve = fn (array $flags) => (fn () => $this->resolveNudge($u, $c, $flags))->call($mailer);

        $nudge = $resolve(['tvpik' => true]);
        $this->assertNotSame(LifecycleMailer::KEY_NUDGE_TVPIK, $nudge['key'] ?? null);

        config(['plans.tvpik_available' => true]);
        $this->assertSame(LifecycleMailer::KEY_NUDGE_TVPIK, $resolve(['tvpik' => true])['key'] ?? null);
    }

    public function test_la_pantalla_de_login_no_promete_tvpik_ni_pedidos(): void
    {
        foreach (['es', 'en', 'fr', 'de', 'it', 'ca'] as $l) {
            $cover = trans('account.cover', [], $l);
            $text = $cover['lead'] . ' ' . implode(' ', $cover['features']);
            $this->assertStringNotContainsString('TVPik', $text, $l);
        }
        $this->assertStringNotContainsString('pedidos', trans('account.cover.lead', [], 'es'));
    }
}
