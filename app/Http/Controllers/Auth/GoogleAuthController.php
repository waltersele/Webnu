<?php

namespace App\Http\Controllers\Auth;

use App\Company;
use App\Http\Controllers\Controller;
use App\PlatformSetting;
use App\Providers\RouteServiceProvider;
use App\Services\Platform\PlatformGoogleConfigurator;
use App\Services\AccountSlugService;
use App\Services\CompanySlugService;
use App\Services\MenuLocaleService;
use Illuminate\Http\Request;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;

class GoogleAuthController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    public function redirect(): RedirectResponse
    {
        $this->ensureGoogleOAuthConfigured();

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $this->ensureGoogleOAuthConfigured();

        $googleUser = Socialite::driver('google')->user();

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if (! $user) {
            $displayName = $googleUser->getName() ?: Str::before($googleUser->getEmail(), '@');
            $pendingSlug = 'cuenta-pendiente-' . strtolower(Str::random(10));
            while (! app(AccountSlugService::class)->isAvailable($pendingSlug)) {
                $pendingSlug = 'cuenta-pendiente-' . strtolower(Str::random(10));
            }

            $user = User::create([
                'name' => $displayName,
                'slug' => $pendingSlug,
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => Hash::make(Str::random(48)),
                'plan' => 'free',
                'onboarding_step' => 1,
                'trial_ends_at' => now()->addDays((int) config('plans.trial_days', 14)),
                'trial_plan_key' => config('plans.trial_tier', 'pro'),
                'locale' => app()->getLocale(),
                'email_verified_at' => now(),
            ]);

            $company = Company::create([
                'name' => __('account.register.default_business'),
                'slug' => app(CompanySlugService::class)->generatePlaceholderSlug(),
                'template' => 'lumiere',
                'menu_type' => 1,
                'enabled' => false,
                'reservation' => false,
                'user_id' => $user->id,
                'default_locale' => app(MenuLocaleService::class)->detectSupportedLocaleFromRequest($request),
            ]);
            Cookie::queue(Cookie::forever('selected_company', $company->id));

            try {
                app(\App\Services\Platform\PlatformAnalyticsRecorder::class)->recordSignup('google');
            } catch (\Throwable $e) {
                // no bloquear registro
            }

            event(new \Illuminate\Auth\Events\Registered($user));
        } else {
            if (! $user->google_id) {
                $user->google_id = $googleUser->getId();
                $user->save();
            }
        }

        // 2FA activado: Google tampoco basta; el login muestra el modal del código (núcleo).
        if ($redirect = app(\Colorful\Saas\Modules\Admin\Support\TwoFactorLogin::class)->intercept($request, $user, true)) {
            return $redirect;
        }

        Auth::login($user, true);

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    protected function ensureGoogleOAuthConfigured(): void
    {
        app(PlatformGoogleConfigurator::class)->apply();

        if (! PlatformSetting::hasGoogleOAuth()) {
            abort(503, 'Inicio de sesión con Google no configurado. Configúralo en Admin → Plataforma → Configuración.');
        }
    }
}
