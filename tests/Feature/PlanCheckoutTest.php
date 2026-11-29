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
        $user = $this->owner(['stripe_id' => 'cus_x']);
        $user->subscriptions()->create([
            'stripe_id' => 'sub_x',
            'stripe_status' => 'active', 'stripe_price' => 'price_x', 'quantity' => 1, 'type' => config('billing.subscription_names.pro_monthly'),
        ]);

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
