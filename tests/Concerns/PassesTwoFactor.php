<?php

namespace Tests\Concerns;

use App\User;
use Colorful\Saas\Modules\Admin\Support\TwoFactorSession;
use PragmaRX\Google2FA\Google2FA;

/**
 * Un superadmin tiene que tener el 2FA configurado y haber dado el código en la sesión
 * para usar /panel, /admin y /comercial. Los tests que no prueban el 2FA lo dan por hecho.
 */
trait PassesTwoFactor
{
    protected function passTwoFactor(User $user): User
    {
        $user->forceFill([
            'two_factor_secret' => (new Google2FA)->generateSecretKey(),
            'two_factor_recovery_codes' => ['TEST-CODE'],
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->withSession([TwoFactorSession::SESSION_KEY => (string) $user->getAuthIdentifier()]);

        return $user;
    }
}
