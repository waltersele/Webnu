<?php

namespace App\Listeners;

use App\Support\SelectedCompanyCookie;
use App\User;
use Illuminate\Auth\Events\Login;

/**
 * Elige el negocio activo (cookie selected_company) en cualquier login: contraseña,
 * Google o el paso del código 2FA del núcleo.
 */
class SelectCompanyOnLogin
{
    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            SelectedCompanyCookie::rememberFor($event->user);
        }
    }
}
