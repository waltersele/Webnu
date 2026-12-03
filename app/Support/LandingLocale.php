<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Idiomas de la web pública.
 *
 * El español vive en «/» (webnu.es es un dominio español) y cada otro idioma
 * en su propia carpeta: /en, /fr, /de, /it, /ca. Así Google indexa cada
 * versión por separado y la detección automática solo redirige desde «/».
 */
final class LandingLocale
{
    /** @return list<string> */
    public static function supported(): array
    {
        return array_keys(config('landing.locales', []));
    }

    public static function default(): string
    {
        return (string) config('landing.default', 'es');
    }

    public static function isSupported(?string $locale): bool
    {
        return is_string($locale) && in_array($locale, self::supported(), true);
    }

    /** Idiomas con carpeta propia (todos menos el de por defecto). */
    public static function prefixed(): array
    {
        return array_values(array_diff(self::supported(), [self::default()]));
    }

    public static function homeUrl(string $locale): string
    {
        if ($locale === self::default() || ! self::isSupported($locale)) {
            return url('/');
        }

        return url('/' . $locale);
    }

    /** Enlace del selector: el español pasa por ?lang=es para guardar la elección. */
    public static function switchUrl(string $locale): string
    {
        return $locale === self::default() ? url('/?lang=' . $locale) : self::homeUrl($locale);
    }

    /**
     * Idioma preferido del visitante: elección guardada (cookie) y, si no hay,
     * idioma del navegador. Sin cabecera (Googlebot) → español.
     */
    public static function preferred(Request $request): string
    {
        $cookie = $request->cookie(self::cookieName());
        if (self::isSupported($cookie)) {
            return $cookie;
        }

        $accept = $request->header('Accept-Language');
        if (! is_string($accept) || trim($accept) === '') {
            return self::default();
        }

        // getLanguages() ya viene ordenado por q; «de_AT» → «de».
        foreach ($request->getLanguages() as $language) {
            $primary = strtolower(strtok((string) $language, '_-'));
            if (self::isSupported($primary)) {
                return $primary;
            }
        }

        // Idioma no soportado (p. ej. neerlandés): mejor inglés que español.
        return (string) config('landing.fallback_locale', 'en');
    }

    public static function cookieName(): string
    {
        return (string) config('landing.cookie_name', 'webnu_landing_lang');
    }
}
