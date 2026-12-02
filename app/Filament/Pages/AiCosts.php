<?php

namespace App\Filament\Pages;

use App\Services\Ai\AiUsageReport;
use App\User;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/** Contabilidad del gasto en IA (Gemini) y rendimiento de «Tu carta en 1 minuto». */
class AiCosts extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Webnu';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Gasto de IA';

    protected static ?string $title = 'Gasto de IA';

    protected static ?string $slug = 'gasto-ia';

    protected string $view = 'filament.pages.ai-costs';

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
        return app(AiUsageReport::class)->build($this->days);
    }
}
