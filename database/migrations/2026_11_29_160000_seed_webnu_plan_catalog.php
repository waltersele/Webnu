<?php

use App\PlatformSetting;
use App\Saas\Billing\WebnuPlanCatalog;
use Colorful\Saas\Modules\Billing\Models\Plan;
use Colorful\Saas\Modules\Billing\Models\PlanPrice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de Webnu en el billing del núcleo: Free, Pro y Plus con sus límites,
 * funciones y precios (mensual y anual). Reutiliza los productos y precios de Stripe
 * que Webnu ya tuviera (ajustes o .env), para no crear duplicados en Stripe.
 *
 * Solo añade: si un plan ya existe en el núcleo no se toca (se edita en /panel → Planes).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('saas_plans') || ! Schema::hasTable('saas_plan_prices')) {
            return;
        }

        $currency = (string) config('saas.billing.currency', 'eur');
        $highlight = (string) config('landing.pricing_highlight', 'plus');

        DB::transaction(function () use ($currency, $highlight): void {
            foreach (WebnuPlanCatalog::SELLABLE as $sort => $key) {
                $tier = config('plans.tiers.' . $key);
                if (! is_array($tier) || Plan::query()->where('key', $key)->exists()) {
                    continue;
                }

                $core = WebnuPlanCatalog::toCore($tier);
                $plan = new Plan([
                    'key' => $key,
                    'name' => (string) ($tier['label'] ?? ucfirst($key)),
                    'is_active' => true,
                    'is_highlighted' => $key === $highlight,
                    'sort' => $sort,
                    // Webnu da 30 días de Pro sin tarjeta al registrarse; al pagar no hay otra prueba.
                    'trial_days' => 0,
                    'features' => $core['features'],
                    'limits' => $core['limits'],
                ]);
                $plan->stripe_product_id = self::existing('stripe_product_' . $key, null);
                $plan->save();

                foreach (['month' => 'monthly', 'year' => 'yearly'] as $interval => $suffix) {
                    $catalog = config('billing.price_catalog.' . $key . '_' . $suffix);
                    if (! is_array($catalog)) {
                        continue;
                    }

                    $amount = PlatformSetting::getValue((string) ($catalog['amount_setting_key'] ?? ''));
                    $price = new PlanPrice([
                        'plan_id' => $plan->id,
                        'interval' => $interval,
                        'amount_cents' => $amount !== null && ctype_digit($amount) ? (int) $amount : (int) $catalog['amount_cents'],
                        'currency' => $currency,
                    ]);
                    $price->stripe_price_id = self::existing(
                        (string) ($catalog['setting_key'] ?? ''),
                        config('billing.stripe_prices.' . $key . '_' . $suffix)
                    );
                    $price->save();
                }
            }
        });
    }

    public function down(): void
    {
        // Sin vuelta atrás automática: el catálogo se edita en /panel → Planes.
    }

    private static function existing(string $settingKey, mixed $fallback): ?string
    {
        $value = $settingKey !== '' ? PlatformSetting::getValue($settingKey) : null;
        $value = $value ?: (is_string($fallback) ? $fallback : null);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
};
