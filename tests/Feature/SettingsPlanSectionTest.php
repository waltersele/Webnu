<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ajustes → Plan: lo que se promete tiene que existir (sin TVPik a la venta),
 * Pro enseña lo que de verdad incluye y la zona de borrar cuenta no se usa al entrar como el usuario.
 */
class SettingsPlanSectionTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\CreatesCoreSubscriptions;

    private function owner(array $attrs = []): User
    {
        $user = User::factory()->create(array_merge(['onboarding_completed_at' => now(), 'plan' => 'free', 'stripe_id' => null], $attrs));
        Company::create(['name' => 'Bar', 'slug' => 'bar-' . $user->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id]);

        return $user;
    }

    private function planHtml(User $user): string
    {
        return $this->actingAs($user)->get(route('admin.settings', ['tab' => 'plan']))->assertOk()->getContent();
    }

    public function test_free_no_vende_pantallas_tv_ni_precios_de_pantallas(): void
    {
        $html = $this->planHtml($this->owner());

        $this->assertStringNotContainsString('pantalla TV incluida', $html);
        $this->assertStringNotContainsString('Carta + 1 pantalla', $html);
        $this->assertStringNotContainsString('carta + 1 pantalla', $html);
        $this->assertStringNotContainsString('2 pantallas', $html);
        $this->assertStringNotContainsString('Ver en Pro', $html);
        $this->assertStringContainsString('TVPik, tu carta en la TV del local (próximamente)', $html);
    }

    public function test_pro_ensena_asistente_plantillas_pdf_sugerencias_e_idiomas(): void
    {
        $html = $this->planHtml($this->owner());

        $this->assertStringContainsString('Asistente IA: edita tu carta desde ChatGPT, Claude o Gemini', $html);
        $this->assertStringContainsString('Todas las plantillas', $html);
        $this->assertStringContainsString('Carta en PDF para imprimir', $html);
        $this->assertStringContainsString('Sugerencias del chef destacadas', $html);
        $this->assertStringContainsString('Carta en 3 idiomas (el tuyo + 2)', $html);
        $this->assertStringContainsString('4 plantillas de diseño', $html);
        $this->assertStringContainsString('Todo lo de Pro, y además:', $html);
        $this->assertStringContainsString('Carta traducida a los 8 idiomas', $html);
    }

    public function test_pago_anual_dice_cuanto_ahorra(): void
    {
        $html = $this->planHtml($this->owner());

        $this->assertStringContainsString('O paga al año', $html);
        $this->assertStringContainsString('2 meses gratis', $html);
        $this->assertStringNotContainsString('· mensual', $html);
    }

    public function test_bloqueadas_dicen_con_que_plan_se_desbloquean(): void
    {
        $html = $this->planHtml($this->owner());

        $this->assertStringContainsString('Lo que desbloqueas con Pro', $html);
        $this->assertStringContainsString('data-upgrade-trigger="assistant"', $html);
        $this->assertStringContainsString('Desbloquear con Pro', $html);
        $this->assertStringNotContainsString('data-upgrade-trigger="tvpik"', $html);
    }

    public function test_en_prueba_pro_no_se_repite_y_se_ofrece_seguir(): void
    {
        $html = $this->planHtml($this->owner(['plan' => 'pro', 'trial_ends_at' => now()->addDays(10)]));

        $this->assertStringContainsString('Seguir con Pro', $html);
        $this->assertStringContainsString('Tu prueba', $html);
        $this->assertStringContainsString('Después pasas al plan Free si no contratas', $html);
        // La lista de Pro sale una sola vez (en su tarjeta), no también en «Tu plan actual».
        $this->assertSame(1, substr_count($html, 'Sugerencias del chef destacadas'));
        // Todo está desbloqueado en la prueba: no hay bloque de funciones perdidas.
        $this->assertStringNotContainsString('Lo que desbloqueas con', $html);
    }

    public function test_pagando_plus_no_ofrece_mejoras(): void
    {
        $user = $this->owner(['plan' => 'plus']);
        $this->coreSubscription($user, 'plus', 'active');

        $html = $this->planHtml($user);

        $this->assertStringNotContainsString('value="plus_monthly"', $html);
        $this->assertStringNotContainsString('Lo que desbloqueas con', $html);
    }

    public function test_formulario_de_borrar_cuenta_no_se_autorrellena(): void
    {
        $html = $this->actingAs($this->owner())->get(route('admin.settings', ['tab' => 'profile']))->assertOk()->getContent();

        $this->assertStringContainsString('type="text" inputmode="email"', $html);
        $this->assertStringNotContainsString('autocomplete="current-password"', $html);
        $this->assertStringContainsString('autocomplete="new-password"', $html);
    }

    public function test_al_entrar_como_el_usuario_no_aparece_ni_funciona_borrar_cuenta(): void
    {
        $admin = User::factory()->create(['onboarding_completed_at' => now()]);
        $user = $this->owner(['password' => bcrypt('secreto123')]);

        $html = $this->actingAs($user)->withSession(['impersonator_id' => $admin->id])
            ->get(route('admin.settings', ['tab' => 'profile']))->assertOk()->getContent();
        $this->assertStringNotContainsString('Eliminar mi cuenta', $html);
        $this->assertStringContainsString('Estás viendo la cuenta como administrador', $html);

        $this->actingAs($user)->withSession(['impersonator_id' => $admin->id])
            ->delete(route('admin.settings.account'), ['confirm_email' => $user->email, 'password' => 'secreto123'])
            ->assertForbidden();

        $this->assertNotNull(User::find($user->id));
    }

    public function test_el_propio_usuario_si_puede_borrar_su_cuenta(): void
    {
        $user = $this->owner(['password' => bcrypt('secreto123')]);

        $this->actingAs($user)
            ->delete(route('admin.settings.account'), ['confirm_email' => $user->email, 'password' => 'secreto123'])
            ->assertRedirect('/');
    }

    public function test_bienvenida_free_no_promete_carta_multilingue(): void
    {
        $user = User::factory()->create(['plan' => 'free', 'stripe_id' => null, 'onboarding_completed_at' => null, 'trial_ends_at' => null]);
        Company::create(['name' => 'Bar', 'slug' => 'bar-' . $user->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id]);

        $html = $this->actingAs($user)->get(route('admin.onboarding', ['step' => 1]))->getContent();

        $this->assertStringContainsString('Sin tarjeta', $html);
        $this->assertStringNotContainsString('Carta multilingüe para clientes internacionales', $html);
    }
}
