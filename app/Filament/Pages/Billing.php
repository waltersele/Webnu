<?php

namespace App\Filament\Pages;

use App\Services\Platform\PlatformStripeConfigurator;
use App\Services\Platform\StripePriceService;
use App\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Catálogo de precios de Stripe de Webnu (Cashier). Antes /admin/platform/billing.
 * Cuando Webnu pase al billing del núcleo, esta página la sustituye el catálogo de planes del core.
 */
class Billing extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|\UnitEnum|null $navigationGroup = 'Webnu';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Precios Stripe';

    protected static ?string $title = 'Precios Stripe';

    protected static ?string $slug = 'precios-stripe';

    protected string $view = 'filament.pages.billing';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    /** @return array<string, array<string, mixed>> */
    public function catalog(): array
    {
        return app(StripePriceService::class)->catalogStatus();
    }

    public function stripeConfigured(): bool
    {
        return app(StripePriceService::class)->stripeConfigured();
    }

    private static function validKey(array $arguments): string
    {
        $key = (string) ($arguments['key'] ?? '');
        abort_unless(array_key_exists($key, config('billing.price_catalog', [])), 422);

        return $key;
    }

    private function run(callable $fn, string $ok): void
    {
        try {
            $result = $fn();
            Notification::make()->title(is_string($result) ? $result : $ok)->success()->send();
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('No se pudo completar')->body($e->getMessage())->danger()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createAll')
                ->label('Crear todos los que falten')
                ->icon('heroicon-o-plus-circle')
                ->requiresConfirmation()
                ->modalDescription('Crea en Stripe los precios del catálogo que aún no tienen ID.')
                ->action(fn () => $this->run(function () {
                    $created = $failed = 0;
                    foreach (app(StripePriceService::class)->createAllMissing() as $row) {
                        if (! empty($row['ok']) && empty($row['skipped'])) {
                            $created++;
                        } elseif (empty($row['ok'])) {
                            $failed++;
                        }
                    }

                    return "Precios creados: {$created}." . ($failed ? " Errores: {$failed}. Revisa el log." : '');
                }, '')),
            Action::make('clearCatalog')
                ->label('Borrar catálogo local')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Olvida los IDs de precio y producto guardados (no borra nada en Stripe). Úsalo solo al cambiar de cuenta de Stripe.')
                ->action(fn () => $this->run(function () {
                    app(StripePriceService::class)->clearStripeCatalog();
                    app(PlatformStripeConfigurator::class)->apply();
                }, 'Catálogo local borrado. Configura las claves nuevas y crea los precios.')),
        ];
    }

    public function createPriceAction(): Action
    {
        return Action::make('createPrice')
            ->label('Crear en Stripe')
            ->size('sm')
            ->requiresConfirmation()
            ->action(fn (array $arguments) => $this->run(
                fn () => 'Precio creado en Stripe: ' . app(StripePriceService::class)->createPrice(self::validKey($arguments))['price_id'],
                ''
            ));
    }

    public function recreatePriceAction(): Action
    {
        return Action::make('recreatePrice')
            ->label('Recrear')
            ->size('sm')
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription('Crea un precio nuevo con el importe actual. Las suscripciones existentes siguen con el precio anterior.')
            ->action(fn (array $arguments) => $this->run(
                fn () => 'Nuevo precio en Stripe: ' . app(StripePriceService::class)->recreatePrice(self::validKey($arguments))['price_id'],
                ''
            ));
    }

    public function editAmountAction(): Action
    {
        return Action::make('editAmount')
            ->label('Importe')
            ->size('sm')
            ->color('gray')
            ->fillForm(fn (array $arguments): array => ['amount_eur' => $this->catalog()[self::validKey($arguments)]['amount_eur'] ?? null])
            ->schema([
                TextInput::make('amount_eur')->label('Importe (€, sin IVA)')->numeric()->minValue(0.01)->maxValue(99999)->required(),
            ])
            ->action(fn (array $arguments, array $data) => $this->run(
                fn () => app(StripePriceService::class)->saveAmountCents(self::validKey($arguments), (int) round((float) $data['amount_eur'] * 100)),
                'Importe guardado. Si ya hay Price ID, usa «Recrear» para aplicarlo a nuevas suscripciones.'
            ));
    }

    public function editPriceIdAction(): Action
    {
        return Action::make('editPriceId')
            ->label('Price ID')
            ->size('sm')
            ->color('gray')
            ->fillForm(fn (array $arguments): array => ['price_id' => $this->catalog()[self::validKey($arguments)]['price_id'] ?? null])
            ->schema([
                TextInput::make('price_id')->label('ID de precio de Stripe (price_…)')->required()->maxLength(255),
            ])
            ->action(fn (array $arguments, array $data) => $this->run(
                fn () => app(StripePriceService::class)->savePriceId(self::validKey($arguments), $data['price_id']),
                'ID de precio guardado.'
            ));
    }
}
