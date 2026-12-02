<?php

namespace App\Filament\Widgets;

use App\Services\Platform\PlatformMetricsService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Resumen de clientes y facturación de Webnu (antes /admin/platform).
 */
class PlatformStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Clientes y facturación';

    protected function getStats(): array
    {
        $m = app(PlatformMetricsService::class)->summary();
        $mrr = number_format((float) ($m['estimated_mrr_eur'] ?? 0), 2, ',', '.') . ' €';

        return [
            Stat::make('Clientes totales', (string) ($m['total_users'] ?? 0)),
            Stat::make('Suscripciones activas', (string) ($m['active_subscriptions'] ?? 0))->color('success'),
            Stat::make('Impagos (past_due)', (string) ($m['past_due'] ?? 0))->color(($m['past_due'] ?? 0) > 0 ? 'danger' : 'gray'),
            Stat::make('MRR estimado', $mrr),
            Stat::make('En prueba', (string) ($m['trialing'] ?? 0)),
            Stat::make('Sin suscripción', (string) ($m['without_subscription'] ?? 0)),
            Stat::make('Negocios en plataforma', (string) ($m['total_companies'] ?? 0)),
        ];
    }
}
