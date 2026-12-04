<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Contratar un plan: antes «Contratar» llevaba a /welcome, cuyo formulario devolvía 410
 * y remitía otra vez a Ajustes → Plan (un círculo sin salida). Ahora se paga con Stripe Checkout.
 */
class PlanCheckoutTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\CreatesCoreSubscriptions;

    private function owner(array $attrs = []): User
    {
        $user = User::factory()->create(array_merge(['onboarding_completed_at' => now(), 'plan' => 'free', 'stripe_id' => null], $attrs));
        Company::create(['name' => 'Bar', 'slug' => 'bar-' . $user->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id]);

        return $user;
    }

    public function test_ajustes_plan_ofrece_checkout_y_no_el_formulario_antiguo(): void
    {
        $html = $this->actingAs($this->owner())->get(route('admin.settings'))->assertOk()->getContent();

        $this->assertStringContainsString(route('admin.billing.checkout'), $html);
        $this->assertStringContainsString('value="pro_monthly"', $html);
        $this->assertStringContainsString('value="pro_yearly"', $html);
        $this->assertStringNotContainsString('action="' . route('process_subscription') . '"', $html);
    }

    public function test_en_prueba_gratuita_puede_contratar_pro_o_plus_y_no_va_al_portal(): void
    {
        // Recién registrado: prueba de Webnu sin suscripción en Stripe.
        $user = $this->owner(['plan' => 'pro', 'trial_ends_at' => now()->addDays(29)]);

        $html = $this->actingAs($user)->get(route('admin.settings', ['tab' => 'plan']))->assertOk()->getContent();

        $this->assertStringContainsString('value="pro_monthly"', $html);
        $this->assertStringContainsString('value="plus_monthly"', $html);
        $this->assertStringContainsString('Seguir con Pro', $html);
        $this->assertStringNotContainsString('action="' . route('admin.billing.portal') . '"', $html);
    }

    public function test_pagando_pro_solo_ofrece_plus_por_el_portal(): void
    {
        $user = $this->owner();
        $this->coreSubscription($user, 'pro', 'active');

        $html = $this->actingAs($user)->get(route('admin.settings', ['tab' => 'plan']))->assertOk()->getContent();

        $this->assertStringNotContainsString('value="pro_monthly"', $html);
        $this->assertStringContainsString('action="' . route('admin.billing.portal') . '"', $html);
    }

    public function test_al_pagar_plus_durante_la_prueba_manda_la_suscripcion(): void
    {
        $user = $this->owner(['plan' => 'pro', 'trial_ends_at' => now()->addDays(29)]);
        $this->coreSubscription($user, 'plus', 'active');
        $user->refresh();

        $this->assertFalse($user->onGenericTrial());
        $this->assertSame('plus', $user->planService()->planKey($user));
        $this->assertFalse($user->planService()->planPresentation($user)['trial_active']);

        $html = $this->actingAs($user)->get(route('admin.settings', ['tab' => 'plan']))->assertOk()->getContent();
        $this->assertStringNotContainsString('Prueba Pro', $html);
        $this->assertStringNotContainsString('días gratis', $html);
    }

    public function test_plan_no_valido_se_rechaza(): void
    {
        $this->actingAs($this->owner())
            ->post(route('admin.billing.checkout'), ['plan' => 'gratis_para_siempre'])
            ->assertSessionHasErrors('plan');
    }

    public function test_sin_precio_configurado_avisa_y_no_llama_a_stripe(): void
    {
        config(['billing.stripe_prices.pro_monthly' => '', 'services.stripe.secret' => 'sk_test_x']);

        $this->actingAs($this->owner())
            ->post(route('admin.billing.checkout'), ['plan' => 'pro_monthly'])
            ->assertRedirect(route('admin.settings') . '#plan')
            ->assertSessionHas('flash_warning');
    }

    public function test_quien_ya_paga_va_al_portal_y_no_a_un_segundo_cobro(): void
    {
        $user = $this->owner();
        $this->coreSubscription($user, 'pro', 'active');

        $this->actingAs($user)
            ->post(route('admin.billing.checkout'), ['plan' => 'plus_monthly'])
            ->assertRedirect(route('admin.settings') . '#plan')
            ->assertSessionHas('flash_warning');

        $html = $this->actingAs($user)->get(route('admin.settings'))->getContent();
        $this->assertStringNotContainsString(route('admin.billing.checkout'), $html);
    }

    public function test_welcome_lleva_a_donde_si_se_contrata(): void
    {
        $this->get('/welcome')->assertRedirect(route('register'));
        $this->actingAs($this->owner())->get('/welcome')->assertRedirect(route('admin.settings') . '#plan');
    }

    public function test_requiere_sesion(): void
    {
        $this->post(route('admin.billing.checkout'), ['plan' => 'pro_monthly'])->assertRedirect(route('login'));
    }
}
