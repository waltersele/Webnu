<?php

namespace App\Listeners;

use App\Mail\Subscription\PaymentFailedMail;
use App\Mail\Subscription\PaymentSucceededMail;
use App\Mail\Subscription\SubscriptionCanceledMail;
use App\Services\Analytics\FunnelEvents;
use App\Services\Platform\UserSuspensionService;
use App\User;
use Colorful\Saas\Events\PaymentFailed;
use Colorful\Saas\Events\PaymentSucceeded;
use Colorful\Saas\Events\SubscriptionCanceled;
use Colorful\Saas\Events\SubscriptionStarted;
use Colorful\Saas\Modules\Billing\Models\Subscription;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Reacciones de Webnu a los eventos de cobro del núcleo (su webhook de Stripe es el
 * que procesa y guarda la suscripción): correos al cliente, suspensión o reactivación
 * y eventos del embudo. Un fallo aquí nunca rompe el webhook.
 */
class StripeWebhookSubscriptionListener
{
    public function __construct(
        protected UserSuspensionService $suspension
    ) {
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            SubscriptionStarted::class => 'onStarted',
            PaymentSucceeded::class => 'onPaymentSucceeded',
            PaymentFailed::class => 'onPaymentFailed',
            SubscriptionCanceled::class => 'onCanceled',
        ];
    }

    public function onStarted(SubscriptionStarted $event): void
    {
        $this->safely('started', function () use ($event): void {
            $user = $this->user($event->subscription);
            if (! $user) {
                return;
            }

            FunnelEvents::record('subscribed', $user, array_filter([
                'plan' => $event->subscription->plan_key,
                'interval' => $event->subscription->interval,
            ]), 'sub' . $event->subscription->getKey());

            if ($this->suspension->shouldAutoUnsuspend($user)) {
                $this->suspension->unsuspend($user);
            }
        });
    }

    public function onPaymentSucceeded(PaymentSucceeded $event): void
    {
        $this->safely('payment_succeeded', function () use ($event): void {
            $user = $this->user($event->subscription);
            if (! $user) {
                return;
            }

            if ($this->suspension->shouldAutoUnsuspend($user) && $user->hasActiveSubscription()) {
                $this->suspension->unsuspend($user);
            }

            // El primer cobro va con la bienvenida a la suscripción; el recibo, a partir del segundo.
            $created = $event->subscription->created_at;
            if ($created !== null && $created->gt(now()->subMinutes(30))) {
                return;
            }

            Mail::send(new PaymentSucceededMail($user, [
                'invoice_url' => null,
                'amount_formatted' => $this->money($event->amountCents, $event->currency),
            ]));
        });
    }

    public function onPaymentFailed(PaymentFailed $event): void
    {
        $this->safely('payment_failed', function () use ($event): void {
            $user = $this->user($event->subscription);
            if ($user) {
                Mail::send(new PaymentFailedMail($user, ['invoice_url' => null, 'amount_formatted' => null]));
            }
        });
    }

    public function onCanceled(SubscriptionCanceled $event): void
    {
        $this->safely('canceled', function () use ($event): void {
            $subscription = $event->subscription;
            $user = $this->user($subscription);
            if (! $user) {
                return;
            }

            FunnelEvents::record('canceled', $user, ['plan' => $subscription->plan_key], 'sub' . $subscription->getKey());

            $user->refresh();
            if (! $user->hasActiveSubscription() && ! $user->isSuspended()) {
                $this->suspension->suspend($user, 'subscription_ended');
            }

            $endsAt = $subscription->current_period_end ?? $subscription->canceled_at;
            Mail::send(new SubscriptionCanceledMail($user, ['ends_at' => $endsAt?->toIso8601String()]));
        });
    }

    protected function user(Subscription $subscription): ?User
    {
        $billable = $subscription->billable;

        return $billable instanceof User ? $billable : null;
    }

    protected function money(int $cents, string $currency): string
    {
        $symbol = strtoupper($currency) === 'EUR' ? '€' : strtoupper($currency);

        return number_format($cents / 100, 2, ',', '.') . ' ' . $symbol;
    }

    protected function safely(string $type, callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            Log::warning('Webnu billing listener failed', ['type' => $type, 'message' => $e->getMessage()]);
        }
    }
}
