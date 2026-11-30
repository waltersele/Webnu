<?php

namespace App\Filament\Pages;

use App\Services\Platform\PlatformAnalyticsService;
use App\User;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/** Analítica propia de Webnu (landing, altas, vistas de carta, comercial). Antes /admin/platform/analytics. */
class Analytics extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Webnu';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Analítica';

    protected static ?string $title = 'Analítica';

    protected static ?string $slug = 'analitica';

    protected string $view = 'filament.pages.analytics';

    #[Url]
    public int $days = 30;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function setDays(int $days): void
    {
        $this->days = in_array($days, [7, 30, 90], true) ? $days : 30;
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return app(PlatformAnalyticsService::class)->dashboard($this->days);
    }
}
