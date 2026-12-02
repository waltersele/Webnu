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
 * Las tablas de Cashier se conservan (solo lectura); el cobro ya es del núcleo.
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

    public function test_tarjeta_en_formato_nuevo_y_antiguo(): void
    {
        $p = app(\App\Services\Platform\UserBillingPresenter::class);
        $this->assertSame('VISA ···· 4242', $p->cardSummary(User::factory()->create(['pm_type' => 'visa', 'pm_last_four' => '4242'])));
        $this->assertSame('MASTERCARD ···· 1111', $p->cardSummary(User::factory()->create(['card_brand' => 'mastercard', 'card_last_four' => '1111'])));
    }

}
