<?php

namespace App\Providers;

use App\Company;
use App\Observers\CompanyObserver;
use App\Observers\ProductObserver;
use App\Observers\SectionObserver;
use App\Product;
use App\Section;
use App\Services\Platform\PlatformGoogleConfigurator;
use App\Services\Platform\PlatformIntegrationsConfigurator;
use App\Services\Platform\PlatformMailConfigurator;
use App\Services\Platform\PlatformStripeConfigurator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(\App\Services\Ai\AiUsage::class);
        //Cashier::ignoreMigrations();
        //Cashier::useCurrency('eur', '€');

        // El cobro es del núcleo (webhook POST /api/v1/billing/webhook). Sin ruta de Cashier,
        // Stripe no puede tener dos receptores procesando los mismos eventos.
        \Laravel\Cashier\Cashier::ignoreRoutes();

        // Complementos propios de Webnu en Ajustes del núcleo (TVPik, cartelería, Stripe…).
        $this->app->afterResolving(\Colorful\Saas\Modules\Addons\AddonRegistry::class, function ($registry): void {
            foreach (\App\Saas\Settings\WebnuSettingKeys::manifests() as $manifest) {
                if (! $registry->has($manifest->id)) {
                    $registry->register($manifest);
                }
            }
        });

    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // «Tu carta en 1 minuto»: límites por IP con mensaje en español (la búsqueda va cacheada).
        $tooMany = fn () => response()->json(['message' => 'Has hecho muchas búsquedas seguidas. Espera un minuto y vuelve a intentarlo.'], 429);
        RateLimiter::for('carta-express-search', fn (Request $request) => [
            Limit::perMinute(20)->by('ce-s:' . $request->ip())->response($tooMany),
            Limit::perDay(150)->by('ce-sd:' . $request->ip())->response($tooMany),
        ]);
        RateLimiter::for('carta-express-build', fn (Request $request) => [
            Limit::perMinute(10)->by('ce-b:' . $request->ip())->response($tooMany),
            Limit::perDay(60)->by('ce-bd:' . $request->ip())->response($tooMany),
        ]);

        // El modelo de usuario es App\User (no App\Models\User, el valor por defecto de Cashier).
        // Sin esto, Cashier::findBillable() (webhooks de Stripe) y otras utilidades fallan.
        if (method_exists(Cashier::class, 'useCustomerModel')) {
            Cashier::useCustomerModel(\App\User::class);
        }

        if (method_exists(Cashier::class, 'useSubscriptionModel')) {
            Cashier::useSubscriptionModel(\App\Subscription::class);
        }
        if (method_exists(Cashier::class, 'useSubscriptionItemModel')) {
            Cashier::useSubscriptionItemModel(\App\SubscriptionItem::class);
        }

        $this->app->make(PlatformMailConfigurator::class)->apply();
        $this->app->make(PlatformStripeConfigurator::class)->apply();
        $this->app->make(PlatformGoogleConfigurator::class)->apply();
        $this->app->make(PlatformIntegrationsConfigurator::class)->apply();

        // Planes, precios y límites: catálogo del núcleo (/panel → Planes) sobre config/plans.php.
        \App\Saas\Billing\WebnuPlanCatalog::apply();

        // Marketing: con la API key de Resend guardada en /panel/ajustes, el núcleo envía por Resend
        // (sin .env). Se lee del almacén del núcleo. SAAS_MARKETING_TRANSPORT manda si se fija.
        $this->app->booted(function (): void {
            if (env('SAAS_MARKETING_TRANSPORT') !== null || config('saas.modules.settings') !== true) {
                return;
            }

            try {
                $key = app(\Colorful\Saas\Contracts\PlatformSettings::class)->get('resend.secret');
            } catch (\Throwable $e) {
                return;
            }

            if (is_string($key) && trim($key) !== '') {
                config(['saas.marketing.transport' => 'resend']);
            }
        });

        Company::observe(CompanyObserver::class);
        Section::observe(SectionObserver::class);
        Product::observe(ProductObserver::class);
    }
}
