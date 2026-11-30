<?php

namespace App\Saas\Billing;

use Colorful\Saas\Modules\Billing\Models\Plan;
use Illuminate\Support\Facades\Schema;

/**
 * Los planes de Webnu (nombre, precios, límites y funciones) son datos del núcleo:
 * saas_plans y saas_plan_prices, editables en /panel → Planes y sincronizados con Stripe.
 *
 * config/plans.php queda como valor por defecto y para lo que el núcleo no modela
 * (periodo de los escaneos, textos). Al arrancar, apply() superpone el catálogo del
 * núcleo a config('plans.tiers') y config('billing.display'), de modo que todo Webnu
 * lee lo que se decide en el panel.
 */
final class WebnuPlanCatalog
{
    /** Funciones (sí/no) del plan. */
    public const FEATURES = [
        'menu_scan', 'product_photos', 'videos', 'chef_suggestions', 'translation', 'pdf_menu',
        'show_webnu_badge', 'tvpik', 'tvpik_premium_templates', 'whatsapp_support', 'priority_support',
    ];

    /** Límites del plan (null en Webnu = −1 ilimitado en el núcleo). */
    public const LIMITS = [
        'max_companies', 'max_menus', 'max_products_per_company', 'menu_scans',
        'translation_max_locales', 'tvpik_screens_included',
    ];

    /** Planes que se cobran (los demás, como franquicias, son «a medida»). */
    public const SELLABLE = ['free', 'pro', 'plus'];

    /**
     * @param  array<string, mixed>  $tier
     * @return array{features: array<string, bool>, limits: array<string, int>}
     */
    public static function toCore(array $tier): array
    {
        $features = [];
        foreach (self::FEATURES as $key) {
            $features[$key] = (bool) ($tier[$key] ?? false);
        }

        $limits = [];
        foreach (self::LIMITS as $key) {
            $value = $tier[$key] ?? null;
            $limits[$key] = $value === null ? -1 : max(0, (int) $value);
        }

        return ['features' => $features, 'limits' => $limits];
    }

    public static function apply(): void
    {
        if (config('saas.modules.billing') !== true) {
            return;
        }

        try {
            if (! Schema::hasTable('saas_plans')) {
                return;
            }

            $plans = Plan::query()->with('prices')->get();
        } catch (\Throwable $e) {
            return;
        }

        foreach ($plans as $plan) {
            $key = (string) $plan->key;
            if (config('plans.tiers.' . $key) === null) {
                continue;
            }

            $tier = (array) config('plans.tiers.' . $key);
            $tier['label'] = (string) $plan->name;

            foreach ((array) $plan->features as $feature => $enabled) {
                if (in_array($feature, self::FEATURES, true)) {
                    $tier[$feature] = (bool) $enabled;
                }
            }

            foreach ((array) $plan->limits as $limit => $value) {
                if (in_array($limit, self::LIMITS, true)) {
                    $tier[$limit] = (int) $value === -1 ? null : (int) $value;
                }
            }

            foreach ($plan->prices as $price) {
                $catalogKey = $key . '_' . ($price->interval === 'year' ? 'yearly' : 'monthly');
                $amount = self::money((int) $price->amount_cents);

                if ($price->interval === 'month') {
                    $tier['price_cents'] = (int) $price->amount_cents;
                    $tier['price_label'] = $amount . ' €/mes';
                }

                config([
                    'billing.display.' . $catalogKey => $amount . ' €/' . ($price->interval === 'year' ? 'año' : 'mes') . ' · sin IVA',
                    'billing.price_catalog.' . $catalogKey . '.amount_cents' => (int) $price->amount_cents,
                ]);
            }

            config(['plans.tiers.' . $key => $tier]);
        }
    }

    /** 990 → «9,90»; 9900 → «99». */
    public static function money(int $cents): string
    {
        return $cents % 100 === 0
            ? number_format($cents / 100, 0, ',', '.')
            : number_format($cents / 100, 2, ',', '.');
    }
}
