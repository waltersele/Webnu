<?php

namespace Tests\Feature;

use App\Subscription;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Cashier 15/16 escriben type/stripe_price/pm_*; Webnu tenía name/stripe_plan/card_*.
 * Sin alinear, los webhooks de Stripe no podían guardar suscripciones.
 */
class CashierSchemaAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_existen_las_columnas_que_usa_cashier(): void
    {
        foreach (['type', 'stripe_price', 'name', 'stripe_plan'] as $c) {
            $this->assertTrue(Schema::hasColumn('subscriptions', $c), "subscriptions.$c");
        }
        foreach (['stripe_product', 'stripe_price', 'stripe_plan'] as $c) {
            $this->assertTrue(Schema::hasColumn('subscription_items', $c), "subscription_items.$c");
        }
        foreach (['pm_type', 'pm_last_four', 'card_brand', 'card_last_four'] as $c) {
            $this->assertTrue(Schema::hasColumn('users', $c), "users.$c");
        }
    }

    public function test_suscripcion_creada_como_cashier_rellena_tambien_las_columnas_antiguas(): void
    {
        $user = User::factory()->create(['stripe_id' => 'cus_1']);
        $sub = $user->subscriptions()->create([
            'type' => 'planqr_pro_mensual', 'stripe_id' => 'sub_1', 'stripe_status' => 'active',
            'stripe_price' => 'price_pro', 'quantity' => 1,
        ]);

        $row = DB::table('subscriptions')->find($sub->id);
        $this->assertSame('planqr_pro_mensual', $row->name);
        $this->assertSame('price_pro', $row->stripe_plan);

        $sub->items()->create(['stripe_id' => 'si_1', 'stripe_product' => 'prod_1', 'stripe_price' => 'price_pro', 'quantity' => 1]);
        $this->assertSame('price_pro', DB::table('subscription_items')->where('stripe_id', 'si_1')->value('stripe_plan'));

        $this->assertTrue($user->fresh()->subscribed('planqr_pro_mensual'));
        $this->assertSame('planqr_pro_mensual', $user->fresh()->primarySubscription()->planName());
    }

    public function test_suscripcion_antigua_sigue_reconocida(): void
    {
        $user = User::factory()->create(['stripe_id' => 'cus_2']);
        DB::table('subscriptions')->insert([
            'user_id' => $user->id, 'name' => 'planqr_plus_mensual', 'stripe_id' => 'sub_2',
            'stripe_status' => 'active', 'stripe_plan' => 'price_plus', 'quantity' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Lo que hace la migración con los datos existentes.
        DB::table('subscriptions')->whereNull('type')->update(['type' => DB::raw('name'), 'stripe_price' => DB::raw('stripe_plan')]);

        $sub = $user->fresh()->primarySubscription();
        $this->assertInstanceOf(Subscription::class, $sub);
        $this->assertSame('planqr_plus_mensual', $sub->planName());
        $this->assertTrue($user->fresh()->subscribed('planqr_plus_mensual'));
    }

    public function test_tarjeta_en_formato_nuevo_y_antiguo(): void
    {
        $p = app(\App\Services\Platform\UserBillingPresenter::class);
        $this->assertSame('VISA ···· 4242', $p->cardSummary(User::factory()->create(['pm_type' => 'visa', 'pm_last_four' => '4242'])));
        $this->assertSame('MASTERCARD ···· 1111', $p->cardSummary(User::factory()->create(['card_brand' => 'mastercard', 'card_last_four' => '1111'])));
    }

    public function test_webhook_de_stripe_guarda_la_suscripcion_nueva(): void
    {
        config(['cashier.webhook.secret' => null]);
        $user = User::factory()->create(['stripe_id' => 'cus_hook']);

        $this->postJson('/stripe/webhook', [
            'id' => 'evt_1', 'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'id' => 'sub_hook', 'customer' => 'cus_hook', 'status' => 'active', 'cancel_at_period_end' => false,
                'metadata' => ['type' => 'planqr_pro_mensual', 'name' => 'planqr_pro_mensual'],
                'trial_end' => null, 'quantity' => 1,
                'items' => ['data' => [[
                    'id' => 'si_hook', 'quantity' => 1,
                    'price' => ['id' => 'price_pro', 'product' => 'prod_pro'],
                ]]],
            ]],
        ])->assertOk();

        $row = DB::table('subscriptions')->where('stripe_id', 'sub_hook')->first();
        $this->assertNotNull($row, 'El webhook debe guardar la suscripción');
        $this->assertSame('planqr_pro_mensual', $row->type);
        $this->assertSame('planqr_pro_mensual', $row->name);
        $this->assertSame('price_pro', $row->stripe_price);
        $this->assertSame('price_pro', DB::table('subscription_items')->where('stripe_id', 'si_hook')->value('stripe_plan'));
        $this->assertTrue($user->fresh()->subscribed('planqr_pro_mensual'));
    }
}
