<?php

namespace App;

use Illuminate\Support\Facades\Schema;
use Laravel\Cashier\Subscription as CashierSubscription;

class Subscription extends CashierSubscription
{
    protected $casts = [
        'trial_ends_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /** @var array<string, bool> */
    private static array $legacyColumns = [];

    /**
     * Cashier 15/16 escriben type y stripe_price; Webnu conserva name y stripe_plan
     * (esquema de Cashier 10). Se mantienen las dos parejas iguales.
     */
    protected static function booted(): void
    {
        static::saving(function (self $subscription): void {
            if (self::hasColumn('name') && empty($subscription->getAttribute('name')) && $subscription->getAttribute('type')) {
                $subscription->setAttribute('name', $subscription->getAttribute('type'));
            }
            if (self::hasColumn('type') && empty($subscription->getAttribute('type')) && $subscription->getAttribute('name')) {
                $subscription->setAttribute('type', $subscription->getAttribute('name'));
            }
            if (self::hasColumn('stripe_plan') && $subscription->getAttribute('stripe_price') !== null) {
                $subscription->setAttribute('stripe_plan', $subscription->getAttribute('stripe_price'));
            }
        });
    }

    /** Nombre del tipo de suscripción (planqr_pro_mensual…), en esquema nuevo o antiguo. */
    public function planName(): ?string
    {
        return $this->getAttribute('type') ?: $this->getAttribute('name');
    }

    private static function hasColumn(string $column): bool
    {
        return self::$legacyColumns[$column] ??= Schema::hasColumn((new self())->getTable(), $column);
    }
}
