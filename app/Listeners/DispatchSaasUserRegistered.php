<?php

namespace App\Listeners;

use Colorful\Saas\Events\UserRegistered;
use Illuminate\Auth\Events\Registered;

/**
 * Webnu usa su propio registro (email y Google). El núcleo engancha a su evento
 * UserRegistered la atribución de campañas (analytics) y las secuencias de marketing:
 * se reemite aquí para que funcionen igual que en un SaaS con el registro del núcleo.
 */
class DispatchSaasUserRegistered
{
    public function handle(Registered $event): void
    {
        try {
            event(new UserRegistered($event->user));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
