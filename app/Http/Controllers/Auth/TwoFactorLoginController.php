<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Services\Auth\TwoFactorLoginGate;
use App\Support\SelectedCompanyCookie;
use Colorful\Saas\Modules\Admin\Support\TwoFactorSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Segundo paso del login de Webnu: el modal del código 2FA (ver TwoFactorLoginGate).
 */
class TwoFactorLoginController extends Controller
{
    public function __construct(private TwoFactorLoginGate $gate)
    {
        $this->middleware('guest');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:64'], ['code.required' => 'Escribe el código.']);

        $pending = $this->gate->pending($request);
        if ($pending === null) {
            $this->gate->clear($request);

            return redirect()->route('login')->withErrors(['email' => 'La verificación ha caducado. Vuelve a entrar.']);
        }

        $user = $pending['user'];
        // Límites propios (no el throttle de la ruta, que en Laravel se comparte por IP con otras
        // rutas y devolvería una página 429 en crudo): 5 fallos por usuario y 20 por IP al minuto.
        $limiter = 'webnu-2fa-login:' . $user->getKey();
        $ipLimiter = 'webnu-2fa-login-ip:' . $request->ip();
        foreach ([[$limiter, 5], [$ipLimiter, 20]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return redirect()->route('login')->withErrors([
                    'two_factor_code' => 'Demasiados intentos. Espera ' . RateLimiter::availableIn($key) . ' segundos.',
                ]);
            }
        }

        if (! $this->gate->verify($user, (string) $request->input('code'))) {
            RateLimiter::hit($limiter, 60);
            RateLimiter::hit($ipLimiter, 60);

            return redirect()->route('login')->withErrors(['two_factor_code' => 'El código no es válido.']);
        }

        RateLimiter::clear($limiter);
        $this->gate->clear($request);

        Auth::login($user, $pending['remember']);
        $request->session()->regenerate();
        TwoFactorSession::markPassed($request, $user);
        SelectedCompanyCookie::rememberFor($user);

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->gate->clear($request);

        return redirect()->route('login');
    }
}
