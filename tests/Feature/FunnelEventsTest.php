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
    use \Tests\Concerns\CreatesCoreSubscriptions;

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

    public function test_alta_y_baja_del_cobro_del_nucleo_emiten_subscribed_y_canceled(): void
    {
        $user = User::factory()->create();
        $subscription = $this->coreSubscription($user, 'pro', 'active');

        event(new \Colorful\Saas\Events\SubscriptionStarted($subscription));
        // Stripe reintenta webhooks: el repetido no duplica el evento.
        event(new \Colorful\Saas\Events\SubscriptionStarted($subscription));
        $subscription->forceFill(['status' => 'canceled', 'canceled_at' => now()])->save();
        event(new \Colorful\Saas\Events\SubscriptionCanceled($subscription));

        $this->assertSame(['subscribed', 'canceled'], $this->events($user));
        $props = json_decode(DB::table('saas_track_events')->where('name', 'subscribed')->value('properties'), true);
        $this->assertSame('pro', $props['plan']);
    }

    public function test_checkout_sin_precio_no_emite_checkout_started(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => now(), 'plan' => 'free']);
        \Colorful\Saas\Modules\Billing\Models\PlanPrice::query()->update(['stripe_price_id' => null]);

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
