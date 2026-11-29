<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Analytics\FunnelEvents;
use Colorful\Saas\Modules\Billing\CheckoutIntent;
use Colorful\Saas\Modules\Billing\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Contratar y gestionar la suscripción con el billing del núcleo: catálogo en
 * /panel → Planes, Stripe Checkout, portal de Stripe y webhook del núcleo.
 */
class BillingController extends Controller
{
    public function index()
    {
        return redirect()->to(route('admin.settings') . '#plan', 301);
    }

    /** Planes que se contratan solos (TVPik por pantallas espera al cobro por cantidad del núcleo, H13). */
    public const CHECKOUT_PLANS = ['pro_monthly', 'pro_yearly', 'plus_monthly', 'plus_yearly'];

    public function checkout(Request $request, CheckoutService $billing)
    {
        $data = $request->validate([
            'plan' => 'required|string|in:' . implode(',', self::CHECKOUT_PLANS),
            'promo' => 'nullable|string|max:64',
        ]);
        $user = $request->user();
        $back = route('admin.settings') . '#plan';

        $current = $user->primarySubscription();
        if ($current && in_array($current->stripe_status, ['active', 'trialing', 'past_due'], true)) {
            // Ya paga: el cambio de plan se hace en el portal de Stripe.
            return redirect()->to($back)->with('flash_warning', 'Ya tienes una suscripción. Para cambiar de plan usa «Gestionar suscripción».');
        }

        [$planKey, $period] = explode('_', $data['plan'], 2);

        try {
            $session = $billing->start($user, new CheckoutIntent(
                planKey: $planKey,
                interval: $period === 'yearly' ? 'year' : 'month',
                promoCode: $data['promo'] ?? null,
                successUrl: route('admin.settings') . '?checkout=ok#plan',
                cancelUrl: route('admin.settings') . '?checkout=cancel#plan',
                currency: null,
                ip: $request->ip(),
            ));
        } catch (ValidationException $e) {
            return redirect()->to($back)->with('flash_warning', collect($e->errors())->flatten()->first() ?: 'No se puede contratar este plan ahora mismo.');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->to($back)->with('flash_warning', 'No se pudo abrir el pago. Inténtalo de nuevo en unos minutos.');
        }

        if (! is_string($session->url) || $session->url === '') {
            return redirect()->to($back)->with('flash_warning', 'No se pudo abrir el pago. Inténtalo de nuevo en unos minutos.');
        }

        FunnelEvents::record('checkout_started', $user, ['plan' => $data['plan']]);

        return redirect()->away($session->url);
    }

    public function portal(Request $request, CheckoutService $billing)
    {
        $user = $request->user();
        $back = route('admin.settings') . '#plan';

        if (! $billing->hasCustomer($user)) {
            return redirect()->to($back)->with('flash_warning', 'Elige un plan Pro o Plus para gestionar la facturación en Stripe.');
        }

        try {
            $session = $billing->portal($user, $back);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->to($back)->with('flash_warning', 'No se pudo abrir el portal de facturación. Inténtalo de nuevo en unos minutos.');
        }

        return redirect()->away($session->url);
    }
}
