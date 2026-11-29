<?php

namespace App;

use Illuminate\Support\Facades\Schema;
use Laravel\Cashier\SubscriptionItem as CashierSubscriptionItem;

/** Mantiene stripe_plan (esquema de Cashier 10) igual que stripe_price (Cashier 15/16). */
class SubscriptionItem extends CashierSubscriptionItem
{
    private static ?bool $hasLegacyPlan = null;

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            self::$hasLegacyPlan ??= Schema::hasColumn((new self())->getTable(), 'stripe_plan');
            if (self::$hasLegacyPlan && $item->getAttribute('stripe_price') !== null) {
                $item->setAttribute('stripe_plan', $item->getAttribute('stripe_price'));
            }
        });
    }
}
