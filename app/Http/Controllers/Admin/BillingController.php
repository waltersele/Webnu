<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Platform\BillingPriceResolver;
use App\Services\Platform\UserBillingPresenter;
use Illuminate\Http\Request;
use Stripe\BillingPortal\Session as BillingPortalSession;
use Stripe\Stripe;

class BillingController extends Controller
{
    public function index()
    {
        return redirect()->to(route('admin.settings') . '#plan', 301);
    }

    /** Planes que se contratan solos (TVPik por pantallas va aparte). */
    public const CHECKOUT_PLANS = ['pro_monthly', 'pro_yearly', 'plus_monthly', 'plus_yearly'];

    /**
     * Contratar un plan: sesión de Stripe Checkout (Cashier). Sustituye al checkout
     * antiguo de /welcome (desactivado con 410), que dejaba a los clientes sin forma de pagar.
     */
    public function checkout(Request $request, BillingPriceResolver $prices)
    {
        $data = $request->validate([
            'plan' => 'required|string|in:' . implode(',', self::CHECKOUT_PLANS),
        ]);
        $user = $request->user();
        $back = route('admin.settings') . '#plan';

        $current = $user->primarySubscription();
        if ($current && in_array($current->stripe_status, ['active', 'trialing', 'past_due'], true)) {
            // Ya paga: el cambio de plan se hace en el portal de Stripe.
            return redirect()->to($back)->with('flash_warning', 'Ya tienes una suscripción. Para cambiar de plan usa «Gestionar suscripción».');
        }

        $priceId = $prices->priceId($data['plan']);
        $name = config('billing.subscription_names.' . $data['plan']);
        if (! $priceId || ! $name || ! config('services.stripe.secret')) {
            report(new \RuntimeException('Checkout sin precio o sin Stripe configurado para ' . $data['plan']));

            return redirect()->to($back)->with('flash_warning', 'No se puede contratar este plan ahora mismo. Escríbenos y lo activamos.');
        }

        try {
            $session = $user->newSubscription($name, $priceId)
                ->allowPromotionCodes()
                ->checkout([
                    'success_url' => route('admin.settings') . '?checkout=ok#plan',
                    'cancel_url' => route('admin.settings') . '?checkout=cancel#plan',
                    'locale' => 'es',
                ]);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->to($back)->with('flash_warning', 'No se pudo abrir el pago. Inténtalo de nuevo en unos minutos.');
        }

        \App\Services\Analytics\FunnelEvents::record('checkout_started', $user, ['plan' => $data['plan']]);

        return redirect($session->url);
    }

    public function portal(Request $request)
    {
        $user = $request->user();

        if (! $user->stripe_id) {
            return redirect()
                ->to(route('admin.settings') . '#plan')
                ->with('flash_warning', 'Elige un plan Pro o Plus para gestionar la facturación en Stripe.');
        }

        Stripe::setApiKey(config('services.stripe.secret'));

        $session = BillingPortalSession::create([
            'customer' => $user->stripe_id,
            'return_url' => route('admin.settings') . '#plan',
        ]);

        return redirect($session->url);
    }
}
