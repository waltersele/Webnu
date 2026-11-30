<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\PlatformStatsWidget;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Inicio del panel único: métricas de Webnu. Lo común del núcleo (usuarios, auditoría,
 * estado, complementos) está en el mismo panel, en sus grupos.
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Webnu';

    public static function getNavigationLabel(): string
    {
        return 'Inicio';
    }

    public function getWidgets(): array
    {
        return [PlatformStatsWidget::class];
    }
}
