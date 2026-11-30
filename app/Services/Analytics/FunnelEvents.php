<?php

namespace App\Services\Analytics;

use App\User;
use Colorful\Saas\Modules\Analytics\Track;
use Ramsey\Uuid\Uuid;

/**
 * Eventos del embudo común de los SaaS (módulo analytics del núcleo):
 * signed_up, trial_started, activated (carta publicada), checkout_started, subscribed, canceled.
 *
 * - Nunca rompe el flujo del usuario: cualquier fallo se reporta y se ignora.
 * - Los eventos que solo ocurren una vez por cuenta usan un event_id determinista
 *   (UUID v5), y el núcleo descarta los repetidos.
 */
final class FunnelEvents
{
    private const NAMESPACE = 'b1f6a7f0-5d0e-4c2a-9a55-77e0c0de0001';

    private const ONCE_PER_ACCOUNT = ['signed_up', 'trial_started', 'activated'];

    /** @param  array<string, mixed>  $properties */
    public static function record(string $name, ?User $user, array $properties = [], ?string $dedupeKey = null): void
    {
        if (config('saas.modules.analytics') !== true) {
            return;
        }

        try {
            $eventId = null;
            if ($user !== null && (in_array($name, self::ONCE_PER_ACCOUNT, true) || $dedupeKey !== null)) {
                $eventId = Uuid::uuid5(self::NAMESPACE, 'webnu:' . $name . ':' . $user->getKey() . ($dedupeKey !== null ? ':' . $dedupeKey : ''))->toString();
            }

            Track::event($name, $properties, $user, $eventId);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
