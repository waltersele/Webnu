<?php

namespace App\Services\Marketing;

use App\User;
use Colorful\Saas\Modules\Marketing\MarketingPreferences;

/**
 * Consentimiento de comunicaciones comerciales (módulo marketing del núcleo).
 * El núcleo solo envía secuencias y campañas a quien lo ha dado de forma expresa.
 * Nunca rompe el flujo: un fallo se reporta y se ignora.
 */
final class MarketingConsent
{
    public static function enabled(): bool
    {
        return config('saas.modules.marketing') === true;
    }

    public static function allows(User $user): bool
    {
        if (! self::enabled()) {
            return false;
        }

        try {
            return app(MarketingPreferences::class)->allows($user);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    public static function set(User $user, bool $marketing): void
    {
        if (! self::enabled()) {
            return;
        }

        try {
            $preferences = app(MarketingPreferences::class);
            $marketing ? $preferences->grant($user) : $preferences->revoke($user);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
