<?php

namespace App\Mcp;

use App\Services\UserPlanService;
use App\User;
use Colorful\Saas\Modules\Mcp\McpPrincipal;

/**
 * Quién puede usar el asistente de IA (MCP): planes Pro, Plus y Franquicias. La prueba gratuita cuenta como Pro.
 */
final class AssistantAccess
{
    public const PAID_PLANS = ['pro', 'plus', 'franchise'];

    public static function userHasPaidPlan(User $user): bool
    {
        return in_array(app(UserPlanService::class)->planKey($user), self::PAID_PLANS, true);
    }

    /** Vale si el usuario de la credencial, o alguna cuenta que gestiona, tiene Pro o Plus. */
    public static function principalHasPaidPlan(McpPrincipal $principal): bool
    {
        if ($principal->superAdmin || $principal->seesAllAccounts()) {
            return true;
        }

        $users = collect();
        if ($principal->user instanceof User) {
            $users->push($principal->user);
        }
        $ids = array_filter(array_map('intval', $principal->accounts ?? []));
        if ($ids !== []) {
            $users = $users->merge(User::query()->whereIn('id', $ids)->get());
        }

        return $users->contains(fn (User $user) => self::userHasPaidPlan($user));
    }
}
