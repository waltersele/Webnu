<?php

namespace App\Services\CartaExpress;

use App\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Captcha de «Tu carta en 1 minuto» con Cloudflare Turnstile (gratis y casi siempre invisible).
 * Se comprueba una vez y vale 30 minutos en la sesión: buscar, montar y subir fotos. Sin claves
 * en Ajustes no se pide (la herramienta sigue protegida por los límites y el tope diario).
 */
class HumanCheck
{
    private const SESSION_KEY = 'carta_express.human_until';

    private const MINUTES = 30;

    public function enabled(): bool
    {
        return $this->siteKey() !== null && $this->secret() !== null;
    }

    public function siteKey(): ?string
    {
        return $this->setting('turnstile_site_key', 'TURNSTILE_SITE_KEY');
    }

    /** ¿Ya ha pasado el captcha (o no hace falta)? Si trae un token, lo comprueba. */
    public function passes(Request $request): bool
    {
        if (! $this->enabled()) {
            return true;
        }
        if ((int) $request->session()->get(self::SESSION_KEY, 0) > now()->timestamp) {
            return true;
        }
        $token = (string) $request->input('captcha', '');
        if ($token === '' || strlen($token) > 2048 || ! $this->verify($token, $request->ip())) {
            return false;
        }
        $request->session()->put(self::SESSION_KEY, now()->addMinutes(self::MINUTES)->timestamp);

        return true;
    }

    private function verify(string $token, ?string $ip): bool
    {
        try {
            $response = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $this->secret(),
                'response' => $token,
                'remoteip' => $ip,
            ]);

            return $response->successful() && $response->json('success') === true;
        } catch (\Throwable $e) {
            // Si Cloudflare no responde, mejor dejar pasar que bloquear a un restaurante real:
            // quedan los límites por IP y el tope diario de gasto.
            Log::warning('carta-express: Turnstile no respondió', ['error' => $e->getMessage()]);

            return true;
        }
    }

    private function secret(): ?string
    {
        return $this->setting('turnstile_secret', 'TURNSTILE_SECRET');
    }

    private function setting(string $key, string $env): ?string
    {
        $value = trim((string) (PlatformSetting::getValue($key) ?? env($env, '')));

        return $value !== '' ? $value : null;
    }
}
