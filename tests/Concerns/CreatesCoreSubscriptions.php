<?php

namespace Tests\Concerns;

use App\User;
use Colorful\Saas\Modules\Billing\Models\Subscription;

/** Suscripciones del billing del núcleo para los tests de Webnu. */
trait CreatesCoreSubscriptions
{
    protected function coreSubscription(User $user, string $plan = 'pro', string $status = 'active', array $extra = []): Subscription
    {
        return Subscription::query()->create(array_merge([
            'billable_type' => $user->getMorphClass(),
            'billable_id' => $user->getKey(),
            'stripe_customer_id' => 'cus_' . $user->getKey(),
            'stripe_subscription_id' => 'sub_' . $user->getKey() . '_' . $plan,
            'plan_key' => $plan,
            'interval' => 'month',
            'status' => $status,
            'quantity' => 1,
            'current_period_end' => now()->addMonth(),
        ], $extra));
    }
}
