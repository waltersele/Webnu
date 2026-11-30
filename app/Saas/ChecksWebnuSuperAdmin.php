<?php

namespace App\Saas;

use App\User;

/**
 * Superadmin del núcleo SaaS (`saas.super_admin`) con la regla propia de Webnu:
 * rol `super-admin` de spatie o email en `platform.super_admin_emails` (User::isSuperAdmin()).
 * Clase invocable (no closure) para que `config:cache` funcione.
 */
final class ChecksWebnuSuperAdmin
{
    public function __invoke(mixed $user = null): bool
    {
        return $user instanceof User && $user->isSuperAdmin();
    }
}
