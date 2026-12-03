<?php

namespace App\Mcp;

use App\Services\Mcp\ProposalService;
use Colorful\Saas\Contracts\McpTool;

/** Base de las herramientas que crean borradores: nunca cambian la carta por sí mismas. */
abstract class ProposeTool implements McpTool
{
    use RequiresPaidPlan;

    use ResolvesCompany;

    public function scope(): string
    {
        return 'mcp:propose';
    }

    public function adminOnly(): bool
    {
        return false;
    }

    public function readOnly(): bool
    {
        // No modifica datos publicados: solo guarda un borrador pendiente de aceptación.
        return false;
    }

    protected function proposals(): ProposalService
    {
        return app(ProposalService::class);
    }

    protected static function reasonSchema(): array
    {
        return ['type' => 'string', 'description' => 'Por qué se propone (lo verá quien revise).'];
    }
}
