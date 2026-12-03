<?php

namespace App\Support;

use App\PlatformSetting;

/**
 * Firma compartida con SHOOW para conectar la carta en un clic (sin pegar claves).
 *
 * - Datos de la carta (prefill): "base64url(json).base64url(hmac)" con caducidad.
 * - Canje del código de servidor a servidor: HMAC de "timestamp.cuerpo" en cabeceras.
 *
 * Es el mismo formato que App\Support\WebnuPartner en SHOOW.
 */
class ShoowPartner
{
    public static function secret(): ?string
    {
        $secret = trim((string) (PlatformSetting::getValue('shoow_partner_secret') ?? config('services.shoow.partner_secret', '')));

        return $secret !== '' ? $secret : null;
    }

    public static function configured(): bool
    {
        return self::secret() !== null;
    }

    public static function url(string $path = ''): string
    {
        return rtrim((string) config('services.shoow.url', 'https://shoow.app'), '/').$path;
    }

    /** @param  array<string, mixed>  $payload */
    public static function sign(array $payload, int $ttlSeconds = 900): string
    {
        $data = self::b64(json_encode([...$payload, 'exp' => time() + $ttlSeconds], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $data.'.'.self::b64(hash_hmac('sha256', $data, (string) self::secret(), true));
    }

    public static function requestSignature(string $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, (string) self::secret());
    }

    private static function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
