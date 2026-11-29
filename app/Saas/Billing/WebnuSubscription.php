<?php

namespace App\Saas\Billing;

use Colorful\Saas\Contracts\StripeGateway;
use Colorful\Saas\Modules\Billing\CheckoutService;
use Colorful\Saas\Modules\Billing\Models\Subscription;
use Colorful\Saas\Modules\Billing\SubscriptionData;
use Illuminate\Support\Carbon;

/**
 * Suscripción de Webnu sobre el billing del núcleo (saas_subscriptions).
 *
 * Ofrece lo que usaban las pantallas de Webnu con Cashier (estado, nombre de la
 * suscripción, fin, gracia, cancelar y reanudar), para no tocar cada pantalla.
 * El dato y las operaciones son del núcleo.
 */
final class WebnuSubscription
{
    public function __construct(private readonly Subscription $subscription) {}

    public function core(): Subscription
    {
        return $this->subscription;
    }

    public function __get(string $name): mixed
    {
        return match ($name) {
            'stripe_status' => $this->status(),
            'stripe_id' => $this->subscription->stripe_subscription_id,
            'ends_at' => $this->endsAt(),
            'trial_ends_at' => $this->subscription->trial_ends_at,
            'quantity' => $this->subscription->quantity,
            'created_at' => $this->subscription->created_at,
            default => $this->subscription->getAttribute($name),
        };
    }

    /** Estado con los nombres de Stripe que ya usaba Webnu. */
    public function status(): string
    {
        return match ($this->subscription->status) {
            SubscriptionData::ACTIVE, SubscriptionData::TRIALING, SubscriptionData::PAST_DUE, SubscriptionData::CANCELED => $this->subscription->status,
            default => 'incomplete',
        };
    }

    /** Nombre de suscripción de Webnu (planqr_pro_mensual…) a partir del plan y el intervalo del núcleo. */
    public function planName(): string
    {
        $catalogKey = $this->catalogKey();

        return (string) (config('billing.subscription_names.' . $catalogKey) ?: $catalogKey);
    }

    /** pro_monthly, plus_yearly… (clave del catálogo de Webnu). */
    public function catalogKey(): string
    {
        return $this->subscription->plan_key . '_' . ($this->subscription->interval === 'year' ? 'yearly' : 'monthly');
    }

    public function grantsAccess(): bool
    {
        return $this->subscription->grantsPaidAccess();
    }

    public function onGracePeriod(): bool
    {
        $end = $this->subscription->current_period_end;

        return $this->subscription->cancel_at_period_end === true
            && $end instanceof Carbon && $end->isFuture();
    }

    public function cancel(): void
    {
        app(CheckoutService::class)->cancel($this->billable());
    }

    public function resume(): void
    {
        app(CheckoutService::class)->resume($this->billable());
    }

    /** Cancelación inmediata en Stripe (borrado de cuenta). El webhook cierra la fila. */
    public function cancelNow(): void
    {
        $id = $this->subscription->stripe_subscription_id;
        if (is_string($id) && $id !== '') {
            app(StripeGateway::class)->cancelSubscription($id, false);
        }
    }

    private function endsAt(): ?Carbon
    {
        if ($this->subscription->status === SubscriptionData::CANCELED) {
            return $this->subscription->canceled_at;
        }

        return $this->subscription->cancel_at_period_end === true ? $this->subscription->current_period_end : null;
    }

    private function billable(): \App\User
    {
        /** @var \App\User $user */
        $user = $this->subscription->billable;

        return $user;
    }
}
