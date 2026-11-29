<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClientResource\Pages\ListClients;
use App\Filament\Resources\ClientResource\Pages\ViewClient;
use App\Filament\Resources\ClientResource\RelationManagers\CompaniesRelationManager;
use App\Services\Platform\UserBillingPresenter;
use App\User;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Clientes de Webnu (antes /admin/platform/users): plan, suscripción, negocios y acciones
 * propias del producto. Lo común (notas internas, exportar CSV, auditoría) sigue en
 * «Usuarios» del núcleo, en este mismo panel.
 */
class ClientResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|\UnitEnum|null $navigationGroup = 'Webnu';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'clientes';

    protected static ?string $modelLabel = 'cliente';

    protected static ?string $pluralModelLabel = 'Clientes';

    protected static ?string $recordTitleAttribute = 'email';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canView(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    /** Nunca se borra desde la tabla: solo con la acción de borrado seguro de la ficha. */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withBillingSummary();
    }

    public static function table(Table $table): Table
    {
        $presenter = app(UserBillingPresenter::class);

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')
                    ->label('Cliente')
                    ->description(fn (User $record): ?string => $record->name)
                    ->searchable(['email', 'name'])
                    ->sortable(),
                TextColumn::make('effective_plan')
                    ->label('Plan')
                    ->state(fn (User $record): string => $presenter->effectivePlanLabel($record))
                    ->badge(),
                TextColumn::make('billing_status')
                    ->label('Facturación')
                    ->state(fn (User $record): string => $presenter->statusLabel($record)),
                TextColumn::make('companies_count')
                    ->label('Negocios')
                    ->sortable(),
                IconColumn::make('suspended')
                    ->label('Suspendida')
                    ->state(fn (User $record): bool => $record->suspended_at !== null)
                    ->boolean()
                    ->trueIcon('heroicon-o-no-symbol')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('danger')
                    ->falseColor('gray'),
                TextColumn::make('created_at')
                    ->label('Alta')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('plan')
                    ->label('Plan guardado')
                    ->options(collect(config('plans.tiers', []))->mapWithKeys(fn ($t, $k) => [$k => $t['label'] ?? $k])->all()),
                TernaryFilter::make('suspended')
                    ->label('Suspendida')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('suspended_at'),
                        false: fn (Builder $query) => $query->whereNull('suspended_at'),
                    ),
                TernaryFilter::make('trial')
                    ->label('En prueba')
                    ->queries(
                        true: fn (Builder $query) => $query->where('trial_ends_at', '>', now()),
                        false: fn (Builder $query) => $query->where(fn ($w) => $w->whereNull('trial_ends_at')->orWhere('trial_ends_at', '<=', now())),
                    ),
            ])
            ->recordActions([
                ViewAction::make()->label('Ficha'),
            ])
            ->paginationPageOptions([25, 50, 100]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $presenter = app(UserBillingPresenter::class);

        return $schema->components([
            Section::make('Cuenta')
                ->columns(3)
                ->schema([
                    TextEntry::make('name')->label('Nombre')->placeholder('—'),
                    TextEntry::make('email')->label('Email')->copyable(),
                    TextEntry::make('created_at')->label('Alta')->dateTime('d/m/Y H:i'),
                    TextEntry::make('account_status')->label('Estado')
                        ->state(fn (User $record): string => $presenter->accountStatusLabel($record))
                        ->helperText(fn (User $record): ?string => $presenter->accountStatusHint($record)),
                    TextEntry::make('roles_list')->label('Roles')
                        ->state(fn (User $record): string => $record->getRoleNames()->implode(', ') ?: '—'),
                    TextEntry::make('onboarding')->label('Onboarding')
                        ->state(fn (User $record): string => $record->onboarding_completed_at ? 'Completado' : 'Paso ' . (int) $record->onboarding_step),
                ]),
            Section::make('Plan y facturación')
                ->columns(3)
                ->schema([
                    TextEntry::make('plan_summary')->label('Plan')
                        ->state(fn (User $record): string => $presenter->planLabel($record)),
                    TextEntry::make('billing_status')->label('Facturación')
                        ->state(fn (User $record): string => $presenter->statusLabel($record)),
                    TextEntry::make('mrr')->label('Aporta al MRR')
                        ->state(fn (User $record): string => number_format($presenter->mrrContributionEur($record), 2, ',', '.') . ' €'),
                    TextEntry::make('trial_ends_at')->label('Fin de la prueba')->dateTime('d/m/Y')->placeholder('—'),
                    TextEntry::make('manual_plan')->label('Plan manual')
                        ->state(fn (User $record): string => $record->manual_plan_key
                            ? $record->manual_plan_key . ($record->manual_plan_until ? ' hasta ' . $record->manual_plan_until->format('d/m/Y') : '')
                            : '—')
                        ->helperText(fn (User $record): ?string => $record->manual_plan_note),
                    TextEntry::make('tvpik_extra_screens')->label('Pantallas TVPik extra')->placeholder('0'),
                    TextEntry::make('card')->label('Tarjeta')
                        ->state(fn (User $record): string => $presenter->cardSummary($record)),
                    TextEntry::make('stripe_id')->label('Cliente Stripe')
                        ->placeholder('—')
                        ->url(fn (User $record): ?string => $presenter->stripeCustomerUrl($record), shouldOpenInNewTab: true),
                ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [CompaniesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClients::route('/'),
            'view' => ViewClient::route('/{record}'),
        ];
    }
}
