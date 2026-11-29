<?php

namespace Tests\Feature;

use App\Services\Analytics\FunnelEvents;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Embudo común del núcleo (módulo analytics): Webnu emite signed_up, trial_started,
 * activated, checkout_started, subscribed y canceled en saas_track_events.
 */
class FunnelEventsTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> */
    private function events(?User $user = null): array
    {
        return DB::table('saas_track_events')
            ->when($user, fn ($q) => $q->where('billable_id', $user->id))
            ->orderBy('id')->pluck('name')->all();
    }

    private function register(): User
    {
        $this->post('/register', [
            'name' => 'Embudo', 'email' => 'embudo@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'business_name' => 'Bar Embudo',
        ])->assertRedirect(route('admin.onboarding'));

        return User::where('email', 'embudo@example.com')->firstOrFail();
    }

    public function test_registro_emite_signed_up_y_trial_started(): void
    {
        $user = $this->register();

        $this->assertSame(['signed_up', 'trial_started'], $this->events($user));
        $row = DB::table('saas_track_events')->where('name', 'signed_up')->first();
        $this->assertSame($user->getMorphClass(), $row->billable_type);
    }

    public function test_completar_onboarding_emite_activated_una_sola_vez(): void
    {
        $user = $this->register();

        $this->actingAs($user)->post(route('admin.onboarding.skip'))->assertRedirect();
        FunnelEvents::record('activated', $user->fresh(), ['via' => 'repetido']);

        $this->assertSame(1, DB::table('saas_track_events')->where('name', 'activated')->count());
    }

    public function test_webhook_alta_emite_subscribed_y_baja_emite_canceled(): void
    {
        config(['cashier.webhook.secret' => null]);
        $user = User::factory()->create(['stripe_id' => 'cus_funnel']);
        $sub = [
            'id' => 'sub_funnel', 'customer' => 'cus_funnel', 'status' => 'active', 'cancel_at_period_end' => false,
            'metadata' => ['type' => 'planqr_pro_mensual', 'name' => 'planqr_pro_mensual'],
            'trial_end' => null, 'quantity' => 1,
            'items' => ['data' => [['id' => 'si_funnel', 'quantity' => 1, 'price' => ['id' => 'price_pro', 'product' => 'prod_pro']]]],
        ];

        $this->postJson('/stripe/webhook', ['id' => 'evt_a', 'type' => 'customer.subscription.created', 'data' => ['object' => $sub]])->assertOk();
        // Stripe reintenta webhooks: el repetido no duplica el evento.
        $this->postJson('/stripe/webhook', ['id' => 'evt_a', 'type' => 'customer.subscription.created', 'data' => ['object' => $sub]])->assertOk();
        $this->postJson('/stripe/webhook', ['id' => 'evt_b', 'type' => 'customer.subscription.deleted', 'data' => ['object' => array_merge($sub, ['status' => 'canceled'])]])->assertOk();

        $this->assertSame(['subscribed', 'canceled'], $this->events($user));
        $props = json_decode(DB::table('saas_track_events')->where('name', 'subscribed')->value('properties'), true);
        $this->assertSame('price_pro', $props['price']);
    }

    public function test_checkout_sin_precio_no_emite_checkout_started(): void
    {
        config(['services.stripe.secret' => null]);
        $user = User::factory()->create(['onboarding_completed_at' => now(), 'plan' => 'free']);

        $this->actingAs($user)->post(route('admin.billing.checkout'), ['plan' => 'pro_monthly'])->assertRedirect();

        $this->assertSame([], $this->events($user));
    }

    public function test_con_el_modulo_apagado_no_se_guarda_nada(): void
    {
        config(['saas.modules.analytics' => false]);
        $user = User::factory()->create();

        FunnelEvents::record('signed_up', $user);

        $this->assertSame([], $this->events());
    }

    public function test_un_fallo_de_analitica_no_rompe_el_flujo(): void
    {
        $user = User::factory()->create();

        FunnelEvents::record('evento_que_no_existe', $user);

        $this->assertSame([], $this->events());
    }
}
