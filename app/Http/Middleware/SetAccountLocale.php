<?php

namespace App\Http\Middleware;

use App\Support\LandingLocale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;

/**
 * Idioma de las pantallas de acceso (login, registro, contraseña):
 * ?lang=xx explícito → idioma guardado del usuario → idioma de la web
 * (elección guardada o navegador). El panel sigue en español por ahora.
 */
class SetAccountLocale
{
    public function handle(Request $request, Closure $next)
    {
        $query = $request->query('lang');
        if (LandingLocale::isSupported($query)) {
            $locale = $query;
            Cookie::queue(cookie(LandingLocale::cookieName(), $locale, 60 * 24 * 365, null, null, false, false));
        } elseif (($user = $request->user()) && LandingLocale::isSupported($user->locale)) {
            $locale = $user->locale;
        } else {
            $locale = LandingLocale::preferred($request);
        }

        App::setLocale($locale);

        return $next($request);
    }
}
