<?php

namespace Tests\Feature;

use App\Company;
use App\Saas\Billing\WebnuPlanCatalog;
use App\Services\UserPlanService;
use App\User;
use Colorful\Saas\Billing\FakeStripeGateway;
use Colorful\Saas\Contracts\StripeGateway;
use Colorful\Saas\Events\PaymentSucceeded;
use Colorful\Saas\Events\SubscriptionCanceled;
use Colorful\Saas\Modules\Billing\Models\Plan;
use Colorful\Saas\Modules\Billing\Models\PlanPrice;
use Colorful\Saas\Modules\Billing\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesCoreSubscriptions;
use Tests\TestCase;

/**
 * Webnu cobra con el billing del núcleo: catálogo editable en /panel → Planes,
 * Stripe Checkout y portal del núcleo, plan del usuario según saas_subscriptions.
 */
class BillingCoreTest extends TestCase
{
    use RefreshDatabase;
    use CreatesCoreSubscriptions;

    private FakeStripeGateway $stripe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stripe = new FakeStripeGateway;
        $this->app->instance(StripeGateway::class, $this->stripe);
        PlanPrice::query()->each(fn (PlanPrice $p) => $p->forceFill(['stripe_price_id' => 'price_' . $p->plan->key . '_' . $p->interval])->save());
    }

    private function owner(array $attrs = []): User
    {
        $user = User::factory()->create(array_merge(['onboarding_completed_at' => now(), 'plan' => 'free', 'trial_ends_at' => null], $attrs));
        Company::create(['name' => 'Bar', 'slug' => 'bar-' . $user->id, 'template' => 'pasion', 'menu_type' => 1, 'enabled' => true, 'user_id' => $user->id]);

        return $user;
    }

    public function test_el_catalogo_de_webnu_esta_en_el_nucleo(): void
    {
        $this->assertSame(['free', 'pro', 'plus'], Plan::query()->orderBy('sort')->pluck('key')->all());
        $pro = Plan::query()->where('key', 'pro')->with('prices')->firstOrFail();
        $this->assertSame([990, 9900], $pro->prices->sortBy('amount_cents')->pluck('amount_cents')->values()->all());
        $this->assertSame(5, $pro->limits['max_companies']);
        $this->assertSame(-1, Plan::query()->where('key', 'plus')->value('limits')['max_companies']);
    }

    public function test_cambiar_precio_y_limites_en_el_panel_cambia_webnu(): void
    {
        $pro = Plan::query()->where('key', 'pro')->firstOrFail();
        $limits = $pro->limits;
        $limits['max_companies'] = 7;
        $pro->limits = $limits;
        $pro->save();
        PlanPrice::query()->where('plan_id', $pro->id)->where('interval', 'month')->update(['amount_cents' => 1290]);

        WebnuPlanCatalog::apply();

        $user = $this->owner();
        $this->coreSubscription($user, 'pro');
        $this->assertSame(7, app(UserPlanService::class)->maxCompanies($user->fresh()));
        $this->assertSame('12,90 €/mes', config('plans.tiers.pro.price_label'));
        $this->assertSame('12,90 €/mes · sin IVA', config('billing.display.pro_monthly'));
    }

    public function test_contratar_abre_stripe_checkout_del_nucleo(): void
    {
        $user = $this->owner();

        $response = $this->actingAs($user)->post(route('admin.billing.checkout'), ['plan' => 'plus_yearly']);

        $response->assertRedirect();
        $this->assertStringStartsWith('https://checkout.stripe.test/c/', $response->headers->get('Location'));
        $call = $this->stripe->recorded('createCheckoutSession');
        $this->assertNotNull($call);
        $this->assertStringContainsString('price_plus_year', json_encode($call));
        $this->assertSame('plus', Subscription::query()->whereMorphedTo('billable', $user)->value('plan_key'));
    }

    public function test_el_plan_sale_de_la_suscripcion_del_nucleo(): void
    {
        $plans = app(UserPlanService::class);
        $user = $this->owner();
        $this->assertSame('free', $plans->planKey($user));

        $subscription = $this->coreSubscription($user, 'plus', 'active');
        $this->assertSame('plus', $plans->planKey($user->fresh()));
        $this->assertSame('planqr_plus_mensual', $user->fresh()->primarySubscription()->planName());

        // Impago sin gracia: sin acceso de pago.
        $subscription->forceFill(['status' => 'past_due', 'grace_ends_at' => now()->subDay()])->save();
        $this->assertFalse($user->fresh()->hasActiveSubscription());
        $this->assertSame('free', $plans->planKey($user->fresh()));
    }

    public function test_gestionar_suscripcion_abre_el_portal_del_nucleo(): void
    {
        $user = $this->owner();
        $this->coreSubscription($user, 'pro');

        $response = $this->actingAs($user)->post(route('admin.billing.portal'));

        $this->assertStringStartsWith('https://billing.stripe.test/p/', (string) $response->headers->get('Location'));
    }

    public function test_sin_cliente_en_stripe_no_abre_el_portal(): void
    {
        $this->actingAs($this->owner())->post(route('admin.billing.portal'))
            ->assertRedirect(route('admin.settings') . '#plan')
            ->assertSessionHas('flash_warning');
    }

    public function test_baja_suspende_y_avisa_y_un_pago_reactiva(): void
    {
        Mail::fake();
        $user = $this->owner();
        $subscription = $this->coreSubscription($user, 'pro', 'canceled', ['canceled_at' => now()]);

        event(new SubscriptionCanceled($subscription));
        $this->assertTrue($user->fresh()->isSuspended());
        Mail::assertSent(\App\Mail\Subscription\SubscriptionCanceledMail::class);

        $active = $this->coreSubscription($user, 'pro', 'active', ['stripe_subscription_id' => 'sub_nueva']);
        event(new PaymentSucceeded($active, 'in_1', 990, 'eur'));
        $this->assertFalse($user->fresh()->isSuspended());
    }

    public function test_cashier_ya_no_recibe_webhooks(): void
    {
        $this->assertContains($this->postJson('/stripe/webhook', ['type' => 'customer.subscription.created'])->status(), [404, 405]);
        $this->assertTrue(collect(app('router')->getRoutes())->contains(fn ($r) => $r->uri() === 'api/v1/billing/webhook'));
    }
}
