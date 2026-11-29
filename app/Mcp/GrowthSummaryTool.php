<?php

namespace App\Mcp;

use App\Services\Platform\PlatformAnalyticsService;
use App\Services\Platform\PlatformMetricsService;
use Colorful\Saas\Contracts\McpTool;
use Colorful\Saas\Modules\Mcp\McpPrincipal;
use InvalidArgumentException;

/**
 * Resumen de crecimiento de Webnu para Claude (skill crecimiento-saas): clientes,
 * suscripciones, MRR, embudo, altas por origen y uso de cartas. Solo cifras agregadas.
 */
class GrowthSummaryTool implements McpTool
{
    public function name(): string
    {
        return 'webnu_growth_summary';
    }

    public function description(): string
    {
        return 'Webnu: cifras agregadas de crecimiento (clientes, prueba, pago, impagos, MRR, embudo, origen de altas, onboarding, vistas de carta) para un periodo de 7 a 90 días.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['days' => ['type' => 'integer', 'minimum' => 7, 'maximum' => 90, 'description' => 'Días del periodo (por defecto 30).']],
            'additionalProperties' => false,
        ];
    }

    public function scope(): string
    {
        return 'mcp:read';
    }

    public function adminOnly(): bool
    {
        return true;
    }

    public function readOnly(): bool
    {
        return true;
    }

    public function call(array $arguments, McpPrincipal $principal): array
    {
        if (! $principal->seesAllAccounts()) {
            throw new InvalidArgumentException('Solo para superadmin.');
        }

        $days = (int) ($arguments['days'] ?? 30);
        $a = app(PlatformAnalyticsService::class)->dashboard($days);

        return [
            'period' => ['days' => $a['days'], 'from' => $a['from']->toDateString(), 'to' => $a['to']->toDateString()],
            'billing' => app(PlatformMetricsService::class)->summary(),
            'kpis' => $a['kpis'],
            'funnel' => $a['funnel'],
            'signup_sources' => collect($a['signup_sources'])->map(fn ($r) => ['source' => $r->dimension, 'signups' => (int) $r->total])->values()->all(),
            'top_landing_ctas' => collect($a['top_ctas'])->map(fn ($r) => ['cta' => $r->dimension, 'clicks' => (int) $r->total])->values()->all(),
            'notes' => 'Prueba y suscripciones activas son stock actual; el resto es del periodo. Sin datos personales.',
        ];
    }
}
