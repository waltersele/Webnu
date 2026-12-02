<?php

namespace App\Services\CartaExpress;

/**
 * Solo http(s) hacia IPs públicas: las URLs vienen de webs de terceros o de la IA, y
 * el servidor no debe poder pedir direcciones internas (SSRF). Clase aparte para poder
 * sustituirla en los tests sin depender de DNS reales.
 */
class PublicUrlGuard
{
    public function allows(string $url): bool
    {
        $parts = parse_url($url);
        if (! isset($parts['scheme'], $parts['host']) || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $ips = $this->resolve($parts['host']);
        if ($ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> */
    protected function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        return gethostbynamel($host) ?: [];
    }
}
