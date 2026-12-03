<?php

namespace App\Mcp;

use Colorful\Saas\Modules\Mcp\McpPrincipal;
use InvalidArgumentException;

/**
 * Herramientas de cliente del MCP: solo con plan Pro o Plus (ver AssistantAccess).
 */
trait RequiresPaidPlan
{
    protected function assertPaidPlan(McpPrincipal $principal): void
    {
        if (AssistantAccess::principalHasPaidPlan($principal)) {
            return;
        }

        throw new InvalidArgumentException('El asistente de IA de Webnu está incluido en los planes Pro y Plus. Mejora tu plan en '.route('admin.billing').' y vuelve a intentarlo.');
    }
}
